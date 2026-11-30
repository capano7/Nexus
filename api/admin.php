<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
require_once __DIR__ . '/includes/agenda.php';
$uid = exigir_login();
$pdo = pdo();

if (!eh_admin($uid)) {
    http_response_code(403);
    $titulo_pagina = 'Acesso restrito'; require __DIR__ . '/includes/cabecalho.php';
    echo '<main class="container"><div class="vazio"><h2>Acesso restrito</h2><p>Esta área é só para administradores.</p><a class="botao" style="width:auto" href="massante.php">Voltar</a></div></main>';
    require __DIR__ . '/includes/rodape.php'; exit;
}

$aba = $_GET['aba'] ?? 'verificacoes';
if (!in_array($aba, ['verificacoes', 'denuncias', 'usuarios'], true)) $aba = 'verificacoes';
$msg = ''; $tipo_msg = 'sucesso';
$tem_verif = tabela_existe($pdo, 'verificacoes_documento'); $tem_den = tabela_existe($pdo, 'denuncias'); $tem_seg = seguranca_ativa();

function apagar_arquivos_verificacao(array $v): void
{
    foreach (['arquivo_documento', 'arquivo_selfie'] as $c) {
        if (!empty($v[$c])) { $f = __DIR__ . '/privado/verificacoes/' . basename($v[$c]); if (is_file($f)) @unlink($f); }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tem_seg) {
    csrf_validar();
    $acao = $_POST['acao'] ?? ''; $id = (int) ($_POST['id'] ?? 0);
    try {
        if (in_array($acao, ['verif_aprovar', 'verif_recusar'], true) && $tem_verif) {
            $st = $pdo->prepare("SELECT * FROM verificacoes_documento WHERE id = :id AND status = 'pendente'"); $st->execute([':id' => $id]); $v = $st->fetch();
            if ($v) {
                $ok = $acao === 'verif_aprovar'; $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 200);
                $pdo->prepare('UPDATE verificacoes_documento SET status = :s, motivo = :m, analisado_em = NOW(), analisado_por = :a, arquivo_documento = NULL, arquivo_selfie = NULL WHERE id = :id')
                    ->execute([':s' => $ok ? 'aprovada' : 'recusada', ':m' => $ok ? null : ($motivo ?: null), ':a' => $uid, ':id' => $id]);
                apagar_arquivos_verificacao($v);   // privacidade: os documentos são apagados após a análise
                if ($ok) salvar_seguranca((int) $v['usuario_id'], ['doc_verificado' => 1]);
                notificar((int) $v['usuario_id'], 'sistema', $ok ? 'Sua identidade foi verificada! O selo já aparece no seu perfil.' : 'Sua verificação de identidade foi recusada' . ($motivo ? ': ' . $motivo : '.') . ' Você pode enviar novamente.');
                $msg = $ok ? 'Verificação aprovada. Os arquivos foram apagados.' : 'Verificação recusada. Os arquivos foram apagados.';
            }
        } elseif (in_array($acao, ['den_resolver', 'den_arquivar'], true) && $tem_den) {
            $st = $pdo->prepare('SELECT * FROM denuncias WHERE id = :id AND status = \'aberta\''); $st->execute([':id' => $id]); $d = $st->fetch();
            if ($d) {
                $dono = null;
                if ($d['tipo'] === 'usuario') $dono = (int) $d['alvo_id'];
                elseif ($d['tipo'] === 'anuncio') { $q = $pdo->prepare('SELECT usuario_id FROM anuncios WHERE id = :i'); $q->execute([':i' => $d['alvo_id']]); $dono = (int) $q->fetchColumn() ?: null; }
                $res = mb_substr(trim($_POST['resolucao'] ?? ''), 0, 300);
                if ($acao === 'den_resolver' && !empty($_POST['suspender']) && $dono && $dono !== $uid && !eh_admin($dono)) {
                    salvar_seguranca($dono, ['status_conta' => 'suspensa', 'motivo_status' => 'Denúncia #' . $id . ($res ? ': ' . $res : '')]);
                    $res = trim($res . ' [conta suspensa]');
                }
                $pdo->prepare('UPDATE denuncias SET status = :s, resolucao = :r, resolvido_em = NOW(), resolvido_por = :a WHERE id = :id')
                    ->execute([':s' => $acao === 'den_resolver' ? 'resolvida' : 'arquivada', ':r' => $res ?: null, ':a' => $uid, ':id' => $id]);
                notificar((int) $d['denunciante_id'], 'sistema', 'Sua denúncia #' . $id . ' foi analisada pela equipe. Obrigado por ajudar a manter o Nexus seguro.');
                $msg = 'Denúncia atualizada.';
            }
        } elseif (in_array($acao, ['usr_suspender', 'usr_reativar'], true)) {
            if ($id === $uid || eh_admin($id)) { $msg = 'Não é possível alterar administradores.'; $tipo_msg = 'alerta'; }
            else {
                $susp = $acao === 'usr_suspender'; $motivo = mb_substr(trim($_POST['motivo'] ?? ''), 0, 200);
                salvar_seguranca($id, ['status_conta' => $susp ? 'suspensa' : 'ativa', 'motivo_status' => $susp ? ($motivo ?: 'Decisão da moderação') : null]);
                $msg = $susp ? 'Conta suspensa.' : 'Conta reativada.';
            }
        }
    } catch (PDOException $ex) { error_log($ex->getMessage()); $msg = 'Não foi possível concluir a ação.'; $tipo_msg = 'alerta'; }
}

$cont = ['verif' => 0, 'den' => 0];
if ($tem_verif) $cont['verif'] = (int) $pdo->query("SELECT COUNT(*) FROM verificacoes_documento WHERE status = 'pendente'")->fetchColumn();
if ($tem_den)   $cont['den']   = (int) $pdo->query("SELECT COUNT(*) FROM denuncias WHERE status = 'aberta'")->fetchColumn();

$verifs = $dens = $usuarios = [];
if ($aba === 'verificacoes' && $tem_verif) {
    $verifs = $pdo->query("SELECT v.*, u.usuario, u.email, u.cpf, u.data_nascimento FROM verificacoes_documento v JOIN usuarios u ON u.id = v.usuario_id
                           WHERE v.status = 'pendente' ORDER BY v.id")->fetchAll();
} elseif ($aba === 'denuncias' && $tem_den) {
    $dens = $pdo->query("SELECT d.*, u.usuario AS denunciante FROM denuncias d LEFT JOIN usuarios u ON u.id = d.denunciante_id
                         ORDER BY d.status = 'aberta' DESC, d.id DESC LIMIT 60")->fetchAll();
} elseif ($aba === 'usuarios') {
    $q = trim($_GET['q'] ?? '');
    $st = $pdo->prepare('SELECT id, usuario, email, perfil FROM usuarios WHERE (:q1 = \'\' OR usuario LIKE :q2 OR email LIKE :q3) ORDER BY id DESC LIMIT 40');
    $st->execute([':q1' => $q, ':q2' => "%$q%", ':q3' => "%$q%"]);
    $usuarios = $st->fetchAll();
}
$motivos = ['golpe' => 'Golpe ou fraude', 'perfil_falso' => 'Perfil falso', 'pagamento_fora' => 'Pagamento fora/antecipado', 'servico_nao_realizado' => 'Serviço não realizado',
            'ofensivo' => 'Conteúdo ofensivo', 'ilegal' => 'Serviço ilegal', 'outro' => 'Outro'];

$titulo_pagina = 'Moderação';
$pagina_ativa  = 'admin';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg"><div><h1 class="titulo-pg">Painel de moderação</h1><p class="subtitulo-pg" style="margin:0">Verificação de identidade, denúncias e contas.</p></div></div>
    <?php if (!$tem_seg): ?><div class="alerta">Falta criar as tabelas de segurança (banco_seguranca.sql).</div><?php endif; ?>
    <?php if ($msg): ?><div class="<?= $tipo_msg ?>"><?= e($msg) ?></div><?php endif; ?>

    <div class="admin-abas">
        <a class="chip <?= $aba === 'verificacoes' ? 'ativo' : '' ?>" href="?aba=verificacoes">Verificações (<?= $cont['verif'] ?>)</a>
        <a class="chip <?= $aba === 'denuncias' ? 'ativo' : '' ?>" href="?aba=denuncias">Denúncias (<?= $cont['den'] ?>)</a>
        <a class="chip <?= $aba === 'usuarios' ? 'ativo' : '' ?>" href="?aba=usuarios">Usuários</a>
    </div>

<?php if ($aba === 'verificacoes'): ?>
    <?php if (!$verifs): ?><div class="vazio">Nenhuma verificação pendente. 🎉</div><?php endif; ?>
    <?php foreach ($verifs as $v): ?>
        <div class="item-admin">
            <div class="topo"><b><?= e($v['usuario']) ?></b><span style="color:var(--suave);font-size:13px">Pedido em <?= e(date('d/m/Y H:i', strtotime($v['criado_em']))) ?></span></div>
            <div style="font-size:14px;color:var(--suave)">E-mail: <?= e($v['email']) ?> · CPF cadastrado: <?= e($v['cpf']) ?> · Nascimento: <?= e((string) $v['data_nascimento']) ?></div>
            <div class="docs-grid">
                <a href="admin-arquivo.php?id=<?= (int) $v['id'] ?>&t=doc" target="_blank"><img src="admin-arquivo.php?id=<?= (int) $v['id'] ?>&t=doc" alt="Documento"></a>
                <a href="admin-arquivo.php?id=<?= (int) $v['id'] ?>&t=selfie" target="_blank"><img src="admin-arquivo.php?id=<?= (int) $v['id'] ?>&t=selfie" alt="Selfie"></a>
            </div>
            <p style="font-size:13px;color:var(--suave);margin:0 0 10px">Confira se o rosto da selfie é o do documento e se nome/CPF/data de nascimento batem com o cadastro. Os arquivos são apagados ao decidir.</p>
            <form method="POST" class="botoes-linha"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                <input type="text" name="motivo" maxlength="200" placeholder="Motivo (se for recusar)" style="flex:1;min-width:200px;margin:0">
                <button class="botao" style="width:auto;padding:11px 20px" name="acao" value="verif_aprovar" type="submit">✓ Aprovar</button>
                <button class="btn-mini perigo" style="padding:11px 20px" name="acao" value="verif_recusar" type="submit">✕ Recusar</button></form>
        </div>
    <?php endforeach; ?>

<?php elseif ($aba === 'denuncias'): ?>
    <?php if (!$dens): ?><div class="vazio">Nenhuma denúncia registrada.</div><?php endif; ?>
    <?php foreach ($dens as $d):
        $url = ['anuncio' => 'detalhe-anuncio.php?id=', 'usuario' => 'prestador.php?id=', 'reserva' => ''][$d['tipo']] ?? ''; ?>
        <div class="item-admin">
            <div class="topo"><b>#<?= (int) $d['id'] ?> · <?= e($motivos[$d['motivo']] ?? $d['motivo']) ?></b>
                <span class="status-reserva <?= $d['status'] === 'aberta' ? 'pendente' : 'cancelada' ?>"><?= e(ucfirst($d['status'])) ?></span></div>
            <div style="font-size:14px;color:var(--suave)">Contra: <?= e($d['tipo']) ?> nº <?= $url ? '<a class="link-simples" target="_blank" href="' . e($url . (int) $d['alvo_id']) . '">' . (int) $d['alvo_id'] . '</a>' : (int) $d['alvo_id'] ?>
                · Por: <?= e($d['denunciante'] ?? '—') ?> · <?= e(date('d/m/Y H:i', strtotime($d['criado_em']))) ?></div>
            <?php if ($d['detalhes']): ?><div class="obs" style="margin:10px 0;padding:10px 12px;background:var(--painel-leve);border-radius:10px"><?= e($d['detalhes']) ?></div><?php endif; ?>
            <?php if ($d['status'] === 'aberta'): ?>
                <form method="POST" class="botoes-linha"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
                    <input type="text" name="resolucao" maxlength="300" placeholder="Anotação da decisão" style="flex:1;min-width:200px;margin:0">
                    <?php if ($d['tipo'] !== 'reserva'): ?><label style="margin:0;display:flex;gap:6px;align-items:center"><input type="checkbox" name="suspender" value="1" style="width:auto;margin:0"> suspender conta do responsável</label><?php endif; ?>
                    <button class="botao" style="width:auto;padding:11px 20px" name="acao" value="den_resolver" type="submit">Resolver</button>
                    <button class="btn-mini" style="padding:11px 20px" name="acao" value="den_arquivar" type="submit">Arquivar</button></form>
            <?php elseif ($d['resolucao']): ?><div style="font-size:14px;color:var(--suave)">Decisão: <?= e($d['resolucao']) ?></div><?php endif; ?>
        </div>
    <?php endforeach; ?>

<?php else: ?>
    <form method="GET" class="filtros-lista"><input type="hidden" name="aba" value="usuarios"><input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Buscar por nome de usuário ou e-mail"><button class="botao" style="width:auto;padding:0 22px" type="submit">Buscar</button></form>
    <?php foreach ($usuarios as $u): $i = conta_info((int) $u['id']); $adm = eh_admin((int) $u['id']); $susp = $i['status_conta'] !== 'ativa'; ?>
        <div class="item-admin">
            <div class="topo"><div><b><?= e($u['usuario']) ?></b> <span style="color:var(--suave)">#<?= (int) $u['id'] ?> · <?= e($u['perfil']) ?><?= $adm ? ' · administrador' : '' ?></span><br><small style="color:var(--suave)"><?= e($u['email']) ?></small></div>
                <span class="status-reserva <?= $susp ? 'recusada' : 'aceita' ?>"><?= e(ucfirst($i['status_conta'])) ?></span></div>
            <?= selos_html(selos_usuario((int) $u['id'])) ?>
            <?php if (!$adm && (int) $u['id'] !== $uid): ?>
                <form method="POST" class="botoes-linha" style="margin-top:10px"><?= csrf_campo() ?><input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                    <?php if (!$susp): ?><input type="text" name="motivo" maxlength="200" placeholder="Motivo da suspensão" style="flex:1;min-width:200px;margin:0">
                        <button class="btn-mini perigo" style="padding:11px 20px" name="acao" value="usr_suspender" type="submit" onclick="return confirm('Suspender esta conta?')">Suspender</button>
                    <?php else: ?><span style="font-size:13px;color:var(--suave);flex:1"><?= e($i['motivo_status'] ?? '') ?></span>
                        <button class="botao" style="width:auto;padding:11px 20px" name="acao" value="usr_reativar" type="submit">Reativar</button><?php endif; ?></form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
