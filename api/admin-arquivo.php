<?php
// Entrega a foto de verificação SOMENTE para administradores (os arquivos ficam na pasta privada).
require_once __DIR__ . '/includes/seguranca.php';
$uid = exigir_login();
if (!eh_admin($uid)) { http_response_code(403); exit('Acesso restrito.'); }

$st = pdo()->prepare("SELECT arquivo_documento, arquivo_selfie FROM verificacoes_documento WHERE id = :id AND status = 'pendente'");
$st->execute([':id' => (int) ($_GET['id'] ?? 0)]);
$v = $st->fetch();
$nome = $v ? (($_GET['t'] ?? '') === 'selfie' ? $v['arquivo_selfie'] : $v['arquivo_documento']) : null;
$caminho = $nome ? __DIR__ . '/privado/verificacoes/' . basename($nome) : '';
if (!$nome || !is_file($caminho)) { http_response_code(404); exit('Arquivo não encontrado.'); }

header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($caminho));
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
readfile($caminho);
