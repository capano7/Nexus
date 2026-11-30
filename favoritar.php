<?php
// Liga/desliga o favorito de um anúncio. Responde em JSON.
require_once __DIR__ . '/includes/seguranca.php';
header('Content-Type: application/json; charset=utf-8');

function saida(array $dados): void
{
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($_SESSION['id_usuario'])) saida(['sucesso' => false, 'erro' => 'Faça login para favoritar.']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') saida(['sucesso' => false, 'erro' => 'Requisição inválida.']);

$token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    saida(['sucesso' => false, 'erro' => 'Sessão expirada. Recarregue a página.']);
}

$dados      = json_decode(file_get_contents('php://input'), true) ?: [];
$anuncio_id = (int) ($dados['anuncio_id'] ?? 0);
$uid        = (int) $_SESSION['id_usuario'];
if ($anuncio_id <= 0) saida(['sucesso' => false, 'erro' => 'Anúncio inválido.']);

try {
    $pdo = pdo();
    $st = $pdo->prepare('SELECT 1 FROM anuncios WHERE id = :id');
    $st->execute([':id' => $anuncio_id]);
    if (!$st->fetch()) saida(['sucesso' => false, 'erro' => 'Anúncio não encontrado.']);

    $st = $pdo->prepare('SELECT id FROM favoritos WHERE usuario_id = :u AND anuncio_id = :a');
    $st->execute([':u' => $uid, ':a' => $anuncio_id]);
    $existente = $st->fetchColumn();

    if ($existente) {
        $pdo->prepare('DELETE FROM favoritos WHERE id = :id')->execute([':id' => $existente]);
        saida(['sucesso' => true, 'favorito' => false]);
    }
    $pdo->prepare('INSERT INTO favoritos (usuario_id, anuncio_id) VALUES (:u, :a)')->execute([':u' => $uid, ':a' => $anuncio_id]);
    saida(['sucesso' => true, 'favorito' => true]);
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    saida(['sucesso' => false, 'erro' => 'Não foi possível salvar. Confirme se a tabela "favoritos" foi criada no banco.']);
}
