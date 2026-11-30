<?php
// Backend do chat (JSON). Ações: buscar, enviar, apagar_mensagem, apagar_chat, finalizar, reabrir.
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
header('Content-Type: application/json; charset=utf-8');

function resp(array $d, int $http = 200): void
{
    http_response_code($http);
    echo json_encode($d, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['id_usuario'])) resp(['sucesso' => false, 'erro' => 'Usuário não está logado.'], 401);
$uid = (int) $_SESSION['id_usuario'];

$dados = $_POST;
$json  = json_decode(file_get_contents('php://input'), true);
if (is_array($json)) $dados = array_merge($dados, $json);
$acao        = (string) ($dados['acao'] ?? $_GET['acao'] ?? '');
$conversa_id = (int) ($dados['conversa_id'] ?? $_GET['conversa_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $dados['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) resp(['sucesso' => false, 'erro' => 'Sessão expirada. Recarregue a página.'], 403);
}

try {
    $pdo = pdo();
    $tem_status = coluna_existe($pdo, 'chat_conversas', 'status');
    $tem_nivel  = coluna_existe($pdo, 'usuarios', 'nivel_acesso');
    $col_status = $tem_status ? 'status' : "'aberta' AS status";

    $st = $pdo->prepare('SELECT usuario' . ($tem_nivel ? ', nivel_acesso' : '') . ' FROM usuarios WHERE id = :id');
    $st->execute([':id' => $uid]);
    $eu = $st->fetch();
    if (!$eu) resp(['sucesso' => false, 'erro' => 'Usuário não encontrado.'], 401);
    $eh_admin = $tem_nivel && ($eu['nivel_acesso'] ?? '') === 'admin';

    $buscar_conversa = function (int $cid) use ($pdo, $uid, $col_status): ?array {
        $st = $pdo->prepare("SELECT id, tipo, remetente_id, destinatario_id, $col_status FROM chat_conversas
                             WHERE id = :c AND (remetente_id = :u OR destinatario_id = :u) LIMIT 1");
        $st->execute([':c' => $cid, ':u' => $uid]);
        $c = $st->fetch();
        if ($c) $c['status'] = $c['status'] ?: 'aberta';
        return $c ?: null;
    };

    /* ---- criar sala de suporte no primeiro envio ---- */
    if ($acao === 'enviar' && $conversa_id === 0) {
        if ($eh_admin) resp(['sucesso' => false, 'erro' => 'Selecione uma conversa.']);
        $st = $pdo->prepare("SELECT id FROM chat_conversas WHERE tipo = 'suporte' AND remetente_id = :u ORDER BY id DESC LIMIT 1");
        $st->execute([':u' => $uid]);
        $conversa_id = (int) $st->fetchColumn();
        if (!$conversa_id) {
            $admin = $tem_nivel ? (int) $pdo->query("SELECT id FROM usuarios WHERE nivel_acesso = 'admin' ORDER BY id LIMIT 1")->fetchColumn() : 0;
            if (!$admin) resp(['sucesso' => false, 'erro' => 'O suporte não está disponível no momento.']);
            $pdo->prepare("INSERT INTO chat_conversas (tipo, remetente_id, destinatario_id) VALUES ('suporte', :u, :a)")->execute([':u' => $uid, ':a' => $admin]);
            $conversa_id = (int) $pdo->lastInsertId();
        }
    }

    $conversa = $conversa_id > 0 ? $buscar_conversa($conversa_id) : null;
    if (!$conversa) resp(['sucesso' => false, 'erro' => 'Você não participa desta conversa.'], 403);

    switch ($acao) {
        case 'buscar':
            $st = $pdo->prepare('SELECT id, emissor_id, mensagem, data_envio FROM chat_mensagens WHERE conversa_id = :c ORDER BY id ASC LIMIT 500');
            $st->execute([':c' => $conversa_id]);
            $msgs = array_map(fn($m) => ['id' => (int) $m['id'], 'emissor_id' => (int) $m['emissor_id'], 'mensagem' => $m['mensagem'],
                                         'hora' => date('H:i', strtotime($m['data_envio']))], $st->fetchAll());
            if (coluna_existe($pdo, 'chat_mensagens', 'lida')) {
                $pdo->prepare('UPDATE chat_mensagens SET lida = 1 WHERE conversa_id = :c AND emissor_id <> :u AND lida = 0')->execute([':c' => $conversa_id, ':u' => $uid]);
            }
            resp(['sucesso' => true, 'mensagens' => $msgs, 'status' => $conversa['status']]);

        case 'enviar':
            $texto = trim((string) ($dados['mensagem'] ?? ''));
            if ($texto === '') resp(['sucesso' => false, 'erro' => 'Digite uma mensagem.']);
            if (mb_strlen($texto) > 2000) resp(['sucesso' => false, 'erro' => 'A mensagem pode ter no máximo 2000 caracteres.']);
            if ($conversa['status'] === 'finalizada') resp(['sucesso' => false, 'erro' => 'Esta conversa foi finalizada.']);

            $pdo->prepare('INSERT INTO chat_mensagens (conversa_id, emissor_id, mensagem, data_envio) VALUES (:c, :u, :m, NOW())')
                ->execute([':c' => $conversa_id, ':u' => $uid, ':m' => $texto]);

            $dest = (int) $conversa['remetente_id'] === $uid ? (int) $conversa['destinatario_id'] : (int) $conversa['remetente_id'];
            if ($dest > 0) notificar($dest, $conversa['tipo'] === 'suporte' ? 'suporte' : 'mensagem', ($eu['usuario'] ?? 'Um usuário') . ' enviou uma nova mensagem para você.');
            resp(['sucesso' => true, 'conversa_id' => $conversa_id]);

        case 'apagar_mensagem':
            $pdo->prepare('DELETE FROM chat_mensagens WHERE id = :m AND conversa_id = :c AND emissor_id = :u')
                ->execute([':m' => (int) ($dados['mensagem_id'] ?? 0), ':c' => $conversa_id, ':u' => $uid]);
            resp(['sucesso' => true]);

        case 'apagar_chat':
            $pdo->prepare('DELETE FROM chat_mensagens WHERE conversa_id = :c')->execute([':c' => $conversa_id]);
            $pdo->prepare('DELETE FROM chat_conversas WHERE id = :c')->execute([':c' => $conversa_id]);
            resp(['sucesso' => true]);

        case 'finalizar':
        case 'reabrir':
            if (!$eh_admin || $conversa['tipo'] !== 'suporte' || !$tem_status) resp(['sucesso' => false, 'erro' => 'Somente o administrador pode alterar o suporte.'], 403);
            $pdo->prepare('UPDATE chat_conversas SET status = :s WHERE id = :c')->execute([':s' => $acao === 'finalizar' ? 'finalizada' : 'aberta', ':c' => $conversa_id]);
            resp(['sucesso' => true]);

        default:
            resp(['sucesso' => false, 'erro' => 'Ação inválida.']);
    }
} catch (PDOException $ex) {
    error_log('chat: ' . $ex->getMessage());
    resp(['sucesso' => false, 'erro' => 'Erro no servidor. Tente novamente.'], 500);
}
