<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/agenda.php';
$uid = exigir_login();
$pdo = pdo();
$pronto = agenda_disponivel($pdo);

$filtros = ['ativas' => 'Ativas', 'historico' => 'Histórico', 'todas' => 'Todas'];
$filtro  = $_GET['filtro'] ?? 'ativas';
if (!isset($filtros[$filtro])) $filtro = 'ativas';
$msg = ''; $tipo_msg = 'sucesso';
if (($_GET['ok'] ?? '') === 'solicitada') $msg = 'Solicitação enviada! Você será avisado quando o prestador responder.';
if (($_GET['ok'] ?? '') === 'cancelada')  $msg = 'Reserva cancelada. O prestador foi avisado.';
if (($_GET['ok'] ?? '') === 'confirmada') $msg = 'Confirmação registrada. Falta o prestador confirmar também.';
if (($_GET['ok'] ?? '') === 'concluida')  $msg = 'Serviço concluído! Os dois lados confirmaram. Que tal avaliar?';

/* ---------- Confirmar que o serviço foi realizado ---------- */
if ($pronto && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'confirmar') {
    csrf_validar();
    $st = $pdo->prepare('SELECT r.*, a.titulo FROM reservas r LEFT JOIN anuncios a ON a.id = r.anuncio_id WHERE r.id = :id AND r.cliente_id = :u');
    $st->execute([':id' => (int) ($_POST['id'] ?? 0), ':u' => $uid]);
    $r = $st->fetch();
    if (!$r || $r['status'] !== 'aceita') { $msg = 'Só serviços confirmados pelo prestador podem ser concluídos.'; $tipo_msg = 'alerta'; }
    elseif ($r['data_servico'] > date('Y-m-d')) { $msg = 'Só dá para confirmar no dia do serviço ou depois.'; $tipo_msg = 'alerta'; }
    else {
        $res = confirmar_servico($pdo, (int) $r['id'], 'cliente');
        $titulo = $r['titulo'] ?: 'serviço';
        if ($res === 'concluida') notificar((int) $r['prestador_id'], 'compra_venda', 'O serviço "' . $titulo . '" foi concluído: os dois lados confirmaram!');
        elseif ($res === 'aguardando') notificar((int) $r['prestador_id'], 'compra_venda', ($_SESSION['usuario_logado'] ?? 'O cliente') . ' confirmou que o serviço "' . $titulo . '" foi realizado. Falta a sua confirmação.');
        if ($res === 'erro') { $msg = 'Não foi possível registrar agora.'; $tipo_msg = 'alerta'; }
        else { header('Location: minhas-reservas.php?filtro=' . $filtro . '&ok=' . ($res === 'concluida' ? 'concluida' : 'confirmada')); exit; }
    }
}

/* ---------- Cancelar ---------- */
if ($pronto && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['acao'] ?? '') === 'cancelar') {
    csrf_validar();
    try {
        $st = $pdo->prepare('SELECT r.*, a.titulo FROM reservas r LEFT JOIN anuncios a ON a.id = r.anuncio_id WHERE r.id = :id AND r.cliente_id = :u');
        $st->execute([':id' => (int) ($_POST['id'] ?? 0), ':u' => $uid]);
        $r = $st->fetch();
        if (!$r || !in_array($r['status'], ['pendente', 'aceita'], true)) {
            $msg = 'Não é possível cancelar essa reserva.'; $tipo_msg = 'alerta';
        } elseif ($r['data_servico'] < date('Y-m-d')) {
            $msg = 'Essa data já passou.'; $tipo_msg = 'alerta';
        } else {
            $pdo->prepare("UPDATE reservas SET status = 'cancelada' WHERE id = :id AND cliente_id = :u AND status IN ('pendente','aceita')")
                ->execute([':id' => $r['id'], ':u' => $uid]);
            notificar((int) $r['prestador_id'], 'compra_venda', 'Solicitação cancelada por ' . ($_SESSION['usuario_logado'] ?? 'o cliente') . ': "' . ($r['titulo'] ?: 'serviço')
                . '" em ' . data_br($r['data_servico']) . ' às ' . substr($r['hora_inicio'], 0, 5) . '.');
            header('Location: minhas-reservas.php?filtro=' . $filtro . '&ok=cancelada');
            exit;
        }
    } catch (PDOException $ex) { error_log($ex->getMessage()); $msg = 'Não foi possível cancelar agora.'; $tipo_msg = 'alerta'; }
}

$reservas = [];
if ($pronto) {
    $where = ['ativas' => "r.status IN ('pendente','aceita')", 'historico' => "r.status IN ('recusada','cancelada','concluida')", 'todas' => '1=1'][$filtro];
    $ordem = $filtro === 'ativas' ? 'r.data_servico ASC, r.hora_inicio ASC' : 'r.data_servico DESC, r.hora_inicio DESC';
    $st = $pdo->prepare("SELECT r.*, a.titulo, a.preco, u.usuario AS prestador, c.prestador_em, c.cliente_em FROM reservas r LEFT JOIN confirmacoes_servico c ON c.reserva_id = r.id
                         LEFT JOIN anuncios a ON a.id = r.anuncio_id LEFT JOIN usuarios u ON u.id = r.prestador_id
                         WHERE r.cliente_id = :u AND $where ORDER BY $ordem LIMIT 100");
    $st->execute([':u' => $uid]);
    $reservas = $st->fetchAll();
}

$titulo_pagina = 'Minhas reservas';
$pagina_ativa  = 'reservas';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg">
        <div><h1 class="titulo-pg">Minhas reservas</h1>
            <p class="subtitulo-pg" style="margin:0">Acompanhe os horários que você solicitou aos prestadores.</p></div>
        <a class="botao" href="massante.php">Encontrar serviços</a>
    </div>

    <?php if (!$pronto): ?>
        <div class="alerta">O sistema de reservas ainda não está ativo: falta criar as tabelas no banco (arquivo banco_reservas.sql).</div>
    <?php else: ?>
        <?php if ($msg): ?><div class="<?= $tipo_msg === 'sucesso' ? 'sucesso' : 'alerta' ?>"><?= e($msg) ?></div><?php endif; ?>
        <div class="chips" style="padding-left:0">
            <?php foreach ($filtros as $k => $t): ?><a class="chip <?= $filtro === $k ? 'ativo' : '' ?>" href="?filtro=<?= $k ?>"><?= e($t) ?></a><?php endforeach; ?>
        </div>

        <?php if (!$reservas): ?>
            <div class="vazio"><div style="font-size:48px">🗓️</div><h2>Nenhuma reserva por aqui</h2>
                <p>Abra o anúncio de um serviço e escolha um dos horários disponíveis do prestador.</p>
                <a class="botao" style="width:auto" href="massante.php">Explorar serviços</a></div>
        <?php else: foreach ($reservas as $r): $futura = $r['data_servico'] >= date('Y-m-d'); ?>
            <article class="reserva <?= e($r['status']) ?>">
                <?= bloco_data($r['data_servico']) ?>
                <div>
                    <h3><?= $r['titulo'] ? '<a href="detalhe-anuncio.php?id=' . (int) $r['anuncio_id'] . '">' . e($r['titulo']) . '</a>' : 'Anúncio removido' ?></h3>
                    <div class="linha">⏰ <b><?= e(substr($r['hora_inicio'], 0, 5)) ?> às <?= e(substr($r['hora_fim'], 0, 5)) ?></b> · <?= e(rotulo_dia($r['data_servico'])) ?></div>
                    <div class="linha">🧰 Prestador: <a class="link-simples" href="prestador.php?id=<?= (int) $r['prestador_id'] ?>"><?= e($r['prestador'] ?: 'Usuário') ?></a>
                        <?= $r['preco'] !== null ? ' · 💰 R$ ' . number_format((float) $r['preco'], 2, ',', '.') : '' ?></div>
                    <?php if (!empty($r['observacao'])): ?><div class="obs"><b>Sua observação:</b><br><?= e($r['observacao']) ?></div><?php endif; ?>
                    <?php if (!empty($r['resposta'])): ?><div class="obs"><b>Resposta do prestador:</b><br><?= e($r['resposta']) ?></div><?php endif; ?>
                </div>
                <div class="acoes">
                    <div><?= badge_status($r['status']) ?></div>
                    <?php if ($r['status'] === 'aceita' && $r['data_servico'] <= date('Y-m-d')): ?>
                        <?php if (!empty($r['cliente_em'])): ?><small style="color:var(--ok)">✓ Você confirmou. Aguardando o prestador.</small>
                        <?php else: ?><form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="confirmar"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="botao" type="submit" style="padding:11px">✓ Confirmar que o serviço foi realizado</button></form>
                            <?php if (!empty($r['prestador_em'])): ?><small style="color:var(--suave)">O prestador já confirmou. Falta a sua confirmação.</small><?php endif; ?><?php endif; ?>
                    <?php endif; ?>
                    <?php if (in_array($r['status'], ['pendente', 'aceita'], true) && $futura): ?>
                        <form method="POST" onsubmit="return confirm('Cancelar esta reserva?')"><?= csrf_campo() ?><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button class="btn-mini perigo" type="submit" style="padding:11px">Cancelar reserva</button></form>
                    <?php endif; ?>
                    <?php if ($r['status'] === 'concluida' && $r['titulo']): ?>
                        <a class="botao" style="padding:11px" href="detalhe-anuncio.php?id=<?= (int) $r['anuncio_id'] ?>#avaliacoes">★ Avaliar serviço</a>
                    <?php endif; ?>
                    <button type="button" class="btn-mini" data-chat="<?= (int) $r['prestador_id'] ?>">💬 Conversar com o prestador</button>
                    <?php if ($r['status'] !== 'pendente'): ?><a class="btn-mini" style="text-align:center" href="denunciar.php?tipo=reserva&id=<?= (int) $r['id'] ?>">⚠️ Relatar problema</a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; endif; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
