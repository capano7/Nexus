<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();

/* ---------- Ações (POST + CSRF) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';
    $id   = (int) ($_POST['id'] ?? 0);
    try {
        if ($acao === 'ler')              $pdo->prepare('UPDATE notificacoes_nexus SET lida = 1 WHERE id = :id AND usuario_id = :u')->execute([':id' => $id, ':u' => $uid]);
        elseif ($acao === 'ler_todas')    $pdo->prepare('UPDATE notificacoes_nexus SET lida = 1 WHERE usuario_id = :u AND lida = 0')->execute([':u' => $uid]);
        elseif ($acao === 'excluir')      $pdo->prepare('DELETE FROM notificacoes_nexus WHERE id = :id AND usuario_id = :u')->execute([':id' => $id, ':u' => $uid]);
        elseif ($acao === 'limpar_lidas') $pdo->prepare('DELETE FROM notificacoes_nexus WHERE usuario_id = :u AND lida = 1')->execute([':u' => $uid]);
    } catch (PDOException $ex) { error_log($ex->getMessage()); }
    header('Location: notificacoes.php' . (($_GET['filtro'] ?? '') === 'nao_lidas' ? '?filtro=nao_lidas' : ''));
    exit;
}

$filtro = ($_GET['filtro'] ?? 'todas') === 'nao_lidas' ? 'nao_lidas' : 'todas';
$notificacoes = [];
$nao_lidas = 0;
$erro = '';
try {
    $st = $pdo->prepare('SELECT * FROM notificacoes_nexus WHERE usuario_id = :u' . ($filtro === 'nao_lidas' ? ' AND lida = 0' : '') . ' ORDER BY id DESC LIMIT 200');
    $st->execute([':u' => $uid]);
    $notificacoes = $st->fetchAll();
    $st = $pdo->prepare('SELECT COUNT(*) FROM notificacoes_nexus WHERE usuario_id = :u AND lida = 0');
    $st->execute([':u' => $uid]);
    $nao_lidas = (int) $st->fetchColumn();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erro = 'Não foi possível carregar suas notificações agora.';
}

function campo_notif(array $n, array $opcoes, string $padrao = ''): string
{
    foreach ($opcoes as $c) if (isset($n[$c]) && $n[$c] !== '') return (string) $n[$c];
    return $padrao;
}
function info_notif(string $tipo): array
{
    switch ($tipo) {
        case 'mensagem':  return ['💬', 'Nova mensagem', 'chat.php'];
        case 'suporte':   return ['🛠️', 'Suporte técnico', 'chat.php?conversa=suporte'];
        case 'compra_venda': case 'comppe_venda': return ['📅', 'Reserva de serviço', 'minhas-reservas.php'];
        case 'anuncio':   return ['📢', 'Atualização do anúncio', 'gerenciar-anuncios.php'];
        case 'interesse': return ['❤️', 'Interesse no seu serviço', ''];
        case 'conta':     return ['👤', 'Atualização da conta', 'editar.php'];
        default:          return ['🔔', 'Notificação', ''];
    }
}

$titulo_pagina = 'Notificações';
$pagina_ativa  = 'notificacoes';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg">
        <div><h1 class="titulo-pg">Notificações</h1><p class="subtitulo-pg" style="margin:0">Acompanhe as novidades e atualizações da sua conta.</p></div>
        <?php if ($nao_lidas > 0): ?>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="ler_todas"><button class="botao" type="submit" style="width:auto;padding:12px 22px">✓ Marcar todas como lidas</button></form>
        <?php endif; ?>
    </div>
    <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>

    <div class="metricas">
        <div class="metrica"><small>Não lidas</small><strong><?= $nao_lidas ?></strong></div>
        <div class="metrica"><small>Situação</small><strong style="font-size:22px"><?= $nao_lidas > 0 ? 'Há novidades' : 'Tudo em dia' ?></strong></div>
    </div>

    <div class="filtros-notif">
        <a class="chip <?= $filtro === 'todas' ? 'ativo' : '' ?>" href="notificacoes.php?filtro=todas">Todas</a>
        <a class="chip <?= $filtro === 'nao_lidas' ? 'ativo' : '' ?>" href="notificacoes.php?filtro=nao_lidas">Não lidas</a>
        <?php if ($notificacoes): ?>
            <form method="POST" onsubmit="return confirm('Apagar todas as notificações já lidas?')"><?= csrf_campo() ?><input type="hidden" name="acao" value="limpar_lidas"><button class="btn-mini" type="submit">Limpar lidas</button></form>
        <?php endif; ?>
    </div>

    <?php if (!$notificacoes): ?>
        <div class="vazio"><div style="font-size:48px">🔔</div><h2>Nenhuma notificação encontrada</h2><p>Quando houver alguma novidade, ela aparecerá aqui.</p></div>
    <?php else: foreach ($notificacoes as $n):
        [$icone, $titulo, $destino] = info_notif((string) ($n['tipo'] ?? ''));
        $texto = campo_notif($n, ['mensagem', 'texto_alerta', 'texto', 'descricao', 'conteudo'], 'Você possui uma nova atualização.');
        $data  = campo_notif($n, ['data_criacao', 'data', 'data_envio', 'created_at']);
        $lida  = (int) ($n['lida'] ?? 0) === 1;
        if (in_array($n['tipo'] ?? '', ['compra_venda', 'comppe_venda'], true) && (strpos($texto, 'Nova solicitação') === 0 || strpos($texto, 'Solicitação cancelada') === 0)) $destino = 'solicitacoes.php';
    ?>
        <article class="notificacao<?= $lida ? '' : ' nao-lida' ?>">
            <div class="notif-icone"><?= $icone ?></div>
            <div class="notif-corpo">
                <h3><?= e($titulo) ?></h3>
                <p><?= e($texto) ?></p>
                <?php if ($data && strtotime($data)): ?><small><?= e(date('d/m/Y H:i', strtotime($data))) ?></small><?php endif; ?>
            </div>
            <div class="botoes-linha" style="align-items:center">
                <?php if ($destino): ?><a class="btn-mini" href="<?= e($destino) ?>">Abrir</a><?php endif; ?>
                <?php if (!$lida): ?>
                    <form method="POST" style="margin:0"><?= csrf_campo() ?><input type="hidden" name="acao" value="ler"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="btn-mini" type="submit">Marcar como lida</button></form>
                <?php endif; ?>
                <form method="POST" style="margin:0"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?= (int) $n['id'] ?>"><button class="btn-mini perigo" type="submit" title="Excluir">✕</button></form>
            </div>
        </article>
    <?php endforeach; endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
