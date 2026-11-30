<?php
declare(strict_types=1);

require_once __DIR__ . '/conexao.php';

/* ---------- Sessão ---------- */
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

/* ---------- Escapar saída (use no lugar de htmlspecialchars) ---------- */
function e($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

/* ---------- Login obrigatório: devolve o id do usuário logado ---------- */
function exigir_login(): int
{
    if (empty($_SESSION['id_usuario'])) {
        header('Location: index.php');
        exit;
    }
    $uid = (int) $_SESSION['id_usuario'];
    regras_da_conta($uid);   // conta suspensa/excluída sai; termos novos precisam ser aceitos
    return $uid;
}

/* ---------- CSRF: protege formulários e ações (excluir, marcar como lida...) ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_campo(): string   // coloque dentro de todo <form method="POST">
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_validar(): void   // chame no começo do processamento de todo POST
{
    $enviado = (string) ($_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $enviado)) {
        http_response_code(403);
        exit('Requisição inválida. Volte à página anterior e tente de novo.');
    }
}

/* ---------- Validação de CPF (dígitos verificadores) ---------- */
function validar_cpf(string $cpf): bool
{
    $cpf = preg_replace('/\D/', '', $cpf);
    if (strlen($cpf) !== 11 || preg_match('/^(\d)\1{10}$/', $cpf)) {
        return false;
    }
    for ($t = 9; $t < 11; $t++) {
        $soma = 0;
        for ($i = 0; $i < $t; $i++) {
            $soma += (int) $cpf[$i] * (($t + 1) - $i);
        }
        $digito = ((10 * $soma) % 11) % 10;
        if ((int) $cpf[$t] !== $digito) {
            return false;
        }
    }
    return true;
}

/* ---------- Upload seguro de imagem ----------
 * Confere o conteúdo real do arquivo (não só a extensão), limita o tamanho
 * e gera um nome aleatório. Devolve o nome salvo ou lança RuntimeException
 * com uma mensagem pronta para mostrar ao usuário.
 */
function salvar_upload_imagem(array $arquivo, string $pasta, int $max_bytes = 5242880): string
{
    if (($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Erro ao enviar a imagem. Tente novamente.');
    }
    if ($arquivo['size'] > $max_bytes) {
        throw new RuntimeException('A imagem pode ter no máximo ' . ($max_bytes / 1048576) . ' MB.');
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
    $extensoes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    if (!isset($extensoes[$mime]) || @getimagesize($arquivo['tmp_name']) === false) {
        throw new RuntimeException('Formato inválido. Use JPG, PNG ou WEBP.');
    }

    $pasta = rtrim($pasta, '/\\') . '/';
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
        throw new RuntimeException('Não foi possível preparar a pasta de imagens.');
    }

    $nome = bin2hex(random_bytes(12)) . '.' . $extensoes[$mime];
    if (!move_uploaded_file($arquivo['tmp_name'], $pasta . $nome)) {
        throw new RuntimeException('Não foi possível salvar a imagem.');
    }
    return $nome;
}

require_once __DIR__ . '/conta.php';
