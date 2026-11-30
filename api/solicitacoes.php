<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/agenda.php';
$uid = exigir_login();
$pdo = pdo();

$st = $pdo->prepare('SELECT perfil FROM usuarios WHERE id = :id');
$st->execute([':id' => $uid]);
$anunciante = $st->fetchColumn() === 'anunciante';
$pronto = agenda_disponivel($pdo);

$filtros = ['pendente' => 'Aguardando resposta', 'aceita' => 'Confirmadas', 'historico' => 'Histórico', 'todas' => 'Todas'];
$filtro  = $_GET['filtro'] ?? 'pendente';
if (!isset($filtros[$filtro])) $filtro = 'pendente';
$msg = ''; $tipo_msg = 'sucesso';
$feitos = ['aceita' => 'Solicitação aceita! O cliente foi avisado.', 'recusada' => 'Solicitação recusada. O cliente foi avisado.',
           'cancelada' => 'Serviço cancelado. O cliente foi avisado.', 'concluida' => 'Serviço concluído! Os dois lados confirmaram.', 'confirmada' => 'Confirmação registrada. Falta o cliente confirmar também.'];
if (isset($feitos[$_GET['ok'] ?? ''])) $msg = $feitos[$_GET['ok']];

/* ---------- Ações do prestador ---------- */
if ($pronto && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);
    $resp = mb_substr(trim($_POST['resposta'] ?? ''), 0, 300);
    $mapa = ['aceitar' => ['pendente', 'aceita'], 'recusar' => ['pendente', 'recusada'], 'cancelar' => ['aceita', 'cancelada']];
    try {
        $st = $pdo->prepare('SELECT r.*, a.titulo FROM reservas r LEFT JOIN anuncios a ON a.id = r.anuncio_id WHERE r.id = :id AND r.prestador_id = :u');
        $st->execute([':id' => $id, ':u' => $uid]);
        $r = $st->fetch();
        if ($r && $acao === 'confirmar') {
            if ($r['status'] !== 'aceita') { $msg = 'Só serviços confirmados podem ser concluídos.'; $tipo_msg = 'alerta'; }
            elseif ($r['data_servico'] > date('Y-m-d')) { $msg = 'Só dá para confirmar no dia do serviço ou depois.'; $tipo_msg = 'alerta'; }
            else {
                $res = confirmar_servico($pdo, (int) $r['id'], 'prestador');
                $titulo = $r['titulo'] ?: 'serviço';
                if ($res === 'concluida') notificar((int) $r['cliente_id'], 'compra_venda', 'O serviço "' . $titulo . '" foi concluído: os dois lados confirmaram! Que tal avaliar?');
                elseif ($res === 'aguardando') notificar((int) $r['cliente_id'], 'compra_venda', 'O prestador confirmou que o serviço "' . $titulo . '" foi realizado. Falta a sua confirmação.');
                if ($res === 'erro') { $msg = 'Não foi possível registrar agora.'; $tipo_msg = 'alerta'; }
                else { header('Location: solicitacoes.php?filtro=' . $filtro . '&ok=' . ($res === 'concluida' ? 'concluida' : 'confirmada')); exit; }
            }
        } elseif (!$r || !isset($mapa[$acao])) {
            $msg = 'Solicitação não encontrada.'; $tipo_msg = 'alerta';
        } else {
            [$de, $para] = $mapa[$acao];
            $passou = $r['data_servico'] < date('Y-m-d');
            if ($r['status'] !== $de) { $msg = 'Essa solicitação já foi atualizada.'; $tipo_msg = 'alerta'; }
            elseif ($acao === 'aceitar' && $passou) { $msg = 'Essa data já passou, não dá mais para aceitar.'; $tipo_msg = 'alerta'; }
            else {
                $pdo->prepare('UPDATE reservas SET status = :s, resposta = :r WHERE id = :id AND prestador_id = :u AND status = :de')
                    ->execute([':s' => $para, ':r' => $resp !== '' ? $resp : null, ':id' => $id, ':u' => $uid, ':de' => $de]);
                $titulo = $r['titulo'] ?: 'serviço';
                $quando = data_br($r['data_servico']) . ' às ' . substr($r['hora_inicio'], 0, 5);
                $textos = ['aceita' => 'Sua solicitação para "' . $titulo . '" em ' . $quando . ' foi aceita.',
                           'recusada' => 'Sua solicitação para "' . $titulo . '" em ' . $quando . ' foi recusada.',
                           'cancelada' => 'O prestador cancelou o serviço "' . $titulo . '" de ' . $quando . '.',
                           'concluida' => 'O serviço "' . $titulo . '" foi marcado como concluído. Que tal avaliar?'];
                notificar((int) $r['cliente_id'], 'compra_venda', $textos[$para] . ($resp !== '' && $para !== 'concluida' ? ' Mensagem: ' . $resp : ''));
                header('Location: solicitacoes.php?filtro=' . $filtro . '&ok=' . $para);
                exit;
            }
        }
    } catch (PDOException $ex) { error_log($ex->getMessage()); $msg = 'Não foi possível atualizar agora.'; $tipo_msg = 'alerta'; }
}

/* ---------- Dados ---------- */
$reservas = []; $contagem = []; $proximos = [];
if ($pronto) {
    $st = $pdo->prepare('SELECT status, COUNT(*) FROM reservas WHERE prestador_id = :u GROUP BY status');
    $st->execute([':u' => $uid]);
    $contagem = $st->fetchAll(PDO::FETCH_KEY_PAIR);

    $where = ['pendente' => "r.status = 'pendente'", 'aceita' => "r.status = 'aceita'",
              'historico' => "r.status IN ('recusada','cancelada','concluida')", 'todas' => '1=1'][$filtro];
    $ordem = in_array($filtro, ['pendente', 'aceita'], true) ? 'r.data_servico ASC, r.hora_inicio ASC' : 'r.data_servico DESC, r.hora_inicio DESC';
    $st = $pdo->prepare("SELECT r.*, a.titulo, a.preco, u.usuario AS cliente, c.prestador_em, c.cliente_em FROM reservas r LEFT JOIN confirmacoes_servico c ON c.reserva_id = r.id
                         LEFT JOIN anuncios a ON a.id = r.anuncio_id LEFT JOIN usuarios u ON u.id = r.cliente_id
                         WHERE r.prestador_id = :u AND $where ORDER BY $ordem LIMIT 100");
    $st->execute([':u' => $uid]);
    $reservas = $st->fetchAll();

    $st = $pdo->prepare("SELECT r.data_servico, r.hora_inicio, r.hora_fim, a.titulo, u.usuario AS cliente FROM reservas r
                         LEFT JOIN anuncios a ON a.id = r.anuncio_id LEFT JOIN usuarios u ON u.id = r.cliente_id
                         WHERE r.prestador_id = :u AND r.status = 'aceita' AND r.data_servico >= CURDATE()
                         ORDER BY r.data_servico, r.hora_inicio LIMIT 12");
    $st->execute([':u' => $uid]);
    foreach ($st->fetchAll() as $p) $proximos[$p['data_servico']][] = $p;
}

$titulo_pagina = 'Solicitações';
$pagina_ativa  = 'agenda';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg">
        <div><h1 class="titulo-pg">Solicitações de serviço</h1>
            <p class="subtitulo-pg" style="margin:0">Veja quem pediu o seu serviço, em quais dias, e aceite ou recuse.</p></div>
        <a class="botao" href="horarios.php">🕒 Meus horários</a>
    </div>

    <?php if (!$pronto): ?>
        <div class="alerta">O sistema de reservas ainda não está ativo: falta criar as tabelas no banco (arquivo banco_reservas.sql).</div>
    <?php else: ?>
        <?php if ($msg): ?><div class="<?= $tipo_msg === 'sucesso' ? 'sucesso' : 'alerta' ?>"><?= e($msg) ?></div><?php endif; ?>
        <?php if (!$anunciante && !array_sum($contagem)): ?>
            <div class="alerta">Esta página é para prestadores de serviço. Você pode acompanhar os seus pedidos em "Minhas reservas".</div>
        <?php endif; ?>

        <div class="metricas">
            <div class="metrica"><small>Aguardando resposta</small><strong><?= (int) ($contagem['pendente'] ?? 0) ?></strong></div>
            <div class="metrica"><small>Confirmadas</small><strong><?= (int) ($contagem['aceita'] ?? 0) ?></strong></div>
            <div class="metrica"><small>Concluídas</small><strong><?= (int) ($contagem['concluida'] ?? 0) ?></strong></div>
            <div class="metrica"><small>Total de pedidos</small><strong><?= array_sum($contagem) ?></strong></div>
        </div>

        <?php if ($proximos): ?>
        <div class="bloco" style="margin:0 0 24px">
            <h2>📅 Próximos compromissos</h2>
            <?php foreach ($proximos as $ymd => $lista): ?>
                <div class="agenda-dia"><h4><?= e(rotulo_dia($ymd)) ?></h4>
                <?php foreach ($lista as $p): ?>
                    <div class="compromisso"><b><?= e(substr($p['hora_inicio'], 0, 5)) ?> – <?= e(substr($p['hora_fim'], 0, 5)) ?></b>
                        <span><?= e($p['titulo'] ?: 'Serviço') ?> · <?= e($p['cliente'] ?: 'Cliente') ?></span></div>
                <?php endforeach; ?></div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="chips" style="padding-left:0">
            <?php foreach ($filtros as $k => $t): ?><a class="chip <?= $filtro === $k ? 'ativo' : '' ?>" href="?filtro=<?= $k ?>"><?= e($t) ?></a><?php endforeach; ?>
        </div>

        <?php if (!$reservas): ?>
            <div class="vazio"><div style="font-size:48px">📭</div><h2>Nada por aqui</h2>
                <p><?= $filtro === 'pendente' ? 'Quando um cliente solicitar um horário, o pedido aparece aqui.' : 'Nenhuma solicitação nesta lista.' ?></p></div>
        <?php else: foreach ($reservas as $r):
            $passou = $r['data_servico'] < date('Y-m-d'); $hoje_ou_antes = $r['data_servico'] <= date('Y-m-d'); ?>
            <article class="reserva <?= e($r['status']) ?>">
                <?= bloco_data($r['data_servico']) ?>
                <div>
                    <h3><?= $r['titulo'] ? '<a href="detalhe-anuncio.php?id=' . (int) $r['anuncio_id'] . '">' . e($r['titulo']) . '</a>' : 'Anúncio removido' ?></h3>
                    <div class="linha">⏰ <b><?= e(substr($r['hora_inicio'], 0, 5)) ?> às <?= e(substr($r['hora_fim'], 0, 5)) ?></b> · <?= e(rotulo_dia($r['data_servico'])) ?></div>
                    <div class="linha">👤 Cliente: <a class="link-simples" href="prestador.php?id=<?= (int) $r['cliente_id'] ?>"><?= e($r['cliente'] ?: 'Usuário') ?></a>
                        <?= $r['preco'] !== null ? ' · 💰 R$ ' . number_format((float) $r['preco'], 2, ',', '.') : '' ?></div>
                    <div class="linha">Pedido feito em <?= e(date('d/m/Y H:i', strtotime($r['criado_em']))) ?></div>
                    <?php if (!empty($r['observacao'])): ?><div class="obs"><b>Observação do cliente:</b><br><?= e($r['observacao']) ?></div><?php endif; ?>
                    <?php if (!empty($r['resposta'])): ?><div class="obs"><b>Sua mensagem:</b><br><?= e($r['resposta']) ?></div><?php endif; ?>
                </div>
                <div class="acoes">
                    <div><?= badge_status($r['status']) ?></div>
                    <?php if ($r['status'] === 'pendente'): ?>
                        <?php if ($passou): ?><small style="color:var(--suave)">Essa data já passou.</small><?php endif; ?>
                        <form method="POST"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <input type="text" name="resposta" maxlength="300" placeholder="Mensagem ao cliente (opcional)">
                            <?php if (!$passou): ?><button class="botao" type="submit" name="acao" value="aceitar" style="padding:11px">✓ Aceitar</button><?php endif; ?>
                            <button class="btn-mini perigo" type="submit" name="acao" value="recusar" style="padding:11px">✕ Recusar</button></form>
                    <?php elseif ($r['status'] === 'aceita'): ?>
                        <form method="POST"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <?php if ($hoje_ou_antes): ?>
                                <?php if (!empty($r['prestador_em'])): ?><small style="color:var(--ok)">✓ Você confirmou<?= empty($r['cliente_em']) ? '. Aguardando o cliente.' : '.' ?></small>
                                <?php else: ?><button class="botao" type="submit" name="acao" value="confirmar" style="padding:11px">✓ Confirmar que o serviço foi realizado</button>
                                    <?php if (!empty($r['cliente_em'])): ?><small style="color:var(--suave)">O cliente já confirmou. Falta a sua confirmação.</small><?php endif; ?><?php endif; ?>
                            <?php endif; ?>
                            <input type="text" name="resposta" maxlength="300" placeholder="Motivo do cancelamento (opcional)">
                            <button class="btn-mini perigo" type="submit" name="acao" value="cancelar" style="padding:11px" onclick="return confirm('Cancelar este serviço? O cliente será avisado.')">Cancelar serviço</button></form>
                    <?php endif; ?>
                    <button type="button" class="btn-mini" data-chat="<?= (int) $r['cliente_id'] ?>">💬 Conversar com o cliente</button>
                    <?php if ($r['status'] !== 'pendente'): ?><a class="btn-mini" style="text-align:center" href="denunciar.php?tipo=reserva&id=<?= (int) $r['id'] ?>">⚠️ Relatar problema</a><?php endif; ?>
                </div>
            </article>
        <?php endforeach; endif; ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
