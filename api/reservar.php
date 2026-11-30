<?php
// Recebe o pedido de reserva feito na página do anúncio.
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/agenda.php';
$uid = exigir_login();
exigir_email_verificado();   // evita contas falsas reservando horários
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: massante.php'); exit; }
csrf_validar();

$id_anuncio = (int) ($_POST['anuncio_id'] ?? 0);
$volta = 'detalhe-anuncio.php?id=' . $id_anuncio;
$data  = (string) ($_POST['data'] ?? '');
$hora  = (string) ($_POST['hora'] ?? '');
$obs   = mb_substr(trim((string) ($_POST['observacao'] ?? '')), 0, 500);
$pdo   = pdo();

$st = $pdo->prepare('SELECT id, titulo, usuario_id FROM anuncios WHERE id = :id');
$st->execute([':id' => $id_anuncio]);
$a = $st->fetch();
if (!$a) { header('Location: massante.php'); exit; }
if ((int) $a['usuario_id'] === $uid) { header('Location: ' . $volta . '&reserva=erro-proprio'); exit; }
if (conta_info((int) $a['usuario_id'])['status_conta'] !== 'ativa') { header('Location: ' . $volta . '&reserva=erro-indisponivel'); exit; }
if (!agenda_disponivel($pdo)) { header('Location: ' . $volta . '&reserva=erro-indisponivel'); exit; }

$d = DateTime::createFromFormat('Y-m-d', $data);
if (!$d || $d->format('Y-m-d') !== $data || !preg_match('/^\d{2}:\d{2}$/', $hora)) { header('Location: ' . $volta . '&reserva=erro-dados'); exit; }

try {
    $st = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE cliente_id = :u AND status = 'pendente'");
    $st->execute([':u' => $uid]);
    if ((int) $st->fetchColumn() >= 10) { header('Location: ' . $volta . '&reserva=erro-limite'); exit; }

    $prest = (int) $a['usuario_id'];
    $pdo->beginTransaction();
    $pdo->prepare('SELECT id FROM reservas WHERE prestador_id = :p AND data_servico = :d FOR UPDATE')->execute([':p' => $prest, ':d' => $data]);

    $slot = null;
    foreach (slots_livres($pdo, $prest, 61)[$data] ?? [] as $s) if ($s['inicio'] === $hora) $slot = $s;
    if (!$slot) { $pdo->rollBack(); header('Location: ' . $volta . '&reserva=erro-horario'); exit; }

    $chk = $pdo->prepare("SELECT COUNT(*) FROM reservas WHERE prestador_id = :p AND data_servico = :d AND status IN ('pendente','aceita')
                          AND hora_inicio < :f AND hora_fim > :i FOR UPDATE");
    $chk->execute([':p' => $prest, ':d' => $data, ':i' => $slot['inicio'] . ':00', ':f' => $slot['fim'] . ':00']);
    if ((int) $chk->fetchColumn() > 0) { $pdo->rollBack(); header('Location: ' . $volta . '&reserva=erro-horario'); exit; }

    $pdo->prepare('INSERT INTO reservas (anuncio_id, prestador_id, cliente_id, data_servico, hora_inicio, hora_fim, observacao)
                   VALUES (:a, :p, :c, :d, :i, :f, :o)')
        ->execute([':a' => $id_anuncio, ':p' => $prest, ':c' => $uid, ':d' => $data, ':i' => $slot['inicio'] . ':00', ':f' => $slot['fim'] . ':00', ':o' => $obs !== '' ? $obs : null]);
    $pdo->commit();

    $quem = $_SESSION['usuario_logado'] ?? 'Um cliente';
    notificar($prest, 'compra_venda', 'Nova solicitação de ' . $quem . ': "' . $a['titulo'] . '" em ' . data_br($data) . ' às ' . $slot['inicio'] . '.');
    header('Location: minhas-reservas.php?ok=solicitada');
    exit;
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('reservar: ' . $ex->getMessage());
    header('Location: ' . $volta . '&reserva=erro-sistema');
    exit;
}
