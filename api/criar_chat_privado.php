<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json; charset=UTF-8');

function resposta($dados) {
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit();
}

if (!isset($_SESSION['id_usuario'])) {
    resposta([
        'sucesso' => false,
        'erro' => 'Não autorizado.'
    ]);
}

$pdo = new PDO(
    "mysql:host=localhost;dbname=criar_conta;charset=utf8mb4",
    "root",
    "",
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

$id_logado = (int)$_SESSION['id_usuario'];
$dados = json_decode(file_get_contents('php://input'), true) ?: [];

$destinatario_id = (int)($dados['destinatario_id'] ?? 0);

if ($destinatario_id <= 0 || $destinatario_id === $id_logado) {
    resposta([
        'sucesso' => false,
        'erro' => 'Destinatário inválido.'
    ]);
}

$stmt_usuario = $pdo->prepare("
    SELECT id
    FROM usuarios
    WHERE id = :id
    LIMIT 1
");
$stmt_usuario->execute(['id' => $destinatario_id]);

if (!$stmt_usuario->fetch()) {
    resposta([
        'sucesso' => false,
        'erro' => 'Usuário não encontrado.'
    ]);
}

/*
 * Procura o chat pelo PAR de usuários.
 * A ordem remetente/destinatário não importa.
 */
$stmt = $pdo->prepare("
    SELECT id
    FROM chat_conversas
    WHERE tipo = 'privado'
      AND (
            (remetente_id = :uid AND destinatario_id = :dest)
         OR (remetente_id = :dest AND destinatario_id = :uid)
      )
    ORDER BY id DESC
    LIMIT 1
");
$stmt->execute([
    'uid' => $id_logado,
    'dest' => $destinatario_id
]);

$conversa = $stmt->fetch();

if ($conversa) {
    resposta([
        'sucesso' => true,
        'conversa_id' => (int)$conversa['id']
    ]);
}

$stmt = $pdo->prepare("
    INSERT INTO chat_conversas
        (tipo, remetente_id, destinatario_id, status)
    VALUES
        ('privado', :uid, :dest, 'aberta')
");

$stmt->execute([
    'uid' => $id_logado,
    'dest' => $destinatario_id
]);

resposta([
    'sucesso' => true,
    'conversa_id' => (int)$pdo->lastInsertId()
]);
?>