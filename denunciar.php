<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();
$pronto = tabela_existe($pdo, 'denuncias');

$tipo = $_REQUEST['tipo'] ?? '';
$alvo = (int) ($_REQUEST['id'] ?? 0);
$motivos = ['golpe' => 'Tentativa de golpe ou fraude', 'perfil_falso' => 'Perfil falso ou uso de dados de outra pessoa',
            'pagamento_fora' => 'Pediu pagamento antecipado ou fora da plataforma', 'servico_nao_realizado' => 'Serviço não realizado / não compareceu',
            'ofensivo' => 'Conteúdo ofensivo ou discriminatório', 'ilegal' => 'Serviço ilegal ou perigoso', 'outro' => 'Outro motivo'];

$descricao = ''; $voltar = 'massante.php'; $erro = ''; $enviado = false;
if (in_array($tipo, ['anuncio', 'usuario', 'reserva'], true) && $alvo > 0) {
    if ($tipo === 'anuncio') {
        $st = $pdo->prepare('SELECT titulo, usuario_id FROM anuncios WHERE id = :id'); $st->execute([':id' => $alvo]); $r = $st->fetch();
        if ($r) { $descricao = 'o anúncio "' . $r['titulo'] . '"'; $voltar = 'detalhe-anuncio.php?id=' . $alvo; if ((int) $r['usuario_id'] === $uid) $erro = 'Você não pode denunciar o seu próprio anúncio.'; }
    } elseif ($tipo === 'usuario') {
        $st = $pdo->prepare('SELECT usuario FROM usuarios WHERE id = :id'); $st->execute([':id' => $alvo]); $r = $st->fetch();
        if ($r) { $descricao = 'o perfil de ' . $r['usuario']; $voltar = 'prestador.php?id=' . $alvo; if ($alvo === $uid) $erro = 'Você não pode denunciar o seu próprio perfil.'; }
    } else {
        $st = $pdo->prepare('SELECT anuncio_id FROM reservas WHERE id = :id AND (cliente_id = :u OR prestador_id = :u2)'); $st->execute([':id' => $alvo, ':u' => $uid, ':u2' => $uid]); $r = $st->fetch();
        if ($r) { $descricao = 'a reserva nº ' . $alvo; $voltar = 'minhas-reservas.php'; }
    }
}
if (!$descricao) { http_response_code(404); }

if ($descricao && !$erro && $pronto && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $motivo = $_POST['motivo'] ?? '';
    $det = mb_substr(trim($_POST['detalhes'] ?? ''), 0, 500);
    if (!isset($motivos[$motivo])) {
        $erro = 'Escolha o motivo da denúncia.';
    } else {
        try {
            $dup = $pdo->prepare("SELECT 1 FROM denuncias WHERE denunciante_id = :u AND tipo = :t AND alvo_id = :a AND status = 'aberta'");
            $dup->execute([':u' => $uid, ':t' => $tipo, ':a' => $alvo]);
            if (!$dup->fetch()) {
                $pdo->prepare('INSERT INTO denuncias (denunciante_id, tipo, alvo_id, motivo, detalhes) VALUES (:u, :t, :a, :m, :d)')
                    ->execute([':u' => $uid, ':t' => $tipo, ':a' => $alvo, ':m' => $motivo, ':d' => $det !== '' ? $det : null]);
                if (coluna_existe($pdo, 'usuarios', 'nivel_acesso')) {
                    foreach ($pdo->query("SELECT id FROM usuarios WHERE nivel_acesso = 'admin'")->fetchAll(PDO::FETCH_COLUMN) as $adm) {
                        notificar((int) $adm, 'sistema', 'Nova denúncia para análise: ' . $motivos[$motivo] . '.');
                    }
                }
            }
            $enviado = true;
        } catch (PDOException $ex) { error_log($ex->getMessage()); $erro = 'Não foi possível enviar agora.'; }
    }
}

$titulo_pagina = 'Denunciar';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="caixa">
        <h2>Denunciar</h2>
        <?php if (!$descricao): ?>
            <div class="alerta">Item não encontrado.</div><a class="botao" href="massante.php">Voltar</a>
        <?php elseif (!$pronto): ?>
            <div class="alerta">As denúncias ainda não estão ativas: falta criar as tabelas de segurança no banco (banco_seguranca.sql).</div>
        <?php elseif ($enviado): ?>
            <div class="sucesso">Denúncia enviada. Obrigado por ajudar a manter o Nexus seguro! A equipe vai analisar.</div>
            <a class="botao" href="<?= e($voltar) ?>">Voltar</a>
        <?php else: ?>
            <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>
            <p style="color:var(--suave);line-height:1.6">Você está denunciando <b style="color:var(--texto)"><?= e($descricao) ?></b>. Se for urgente ou envolver ameaça, procure também a polícia (190).</p>
            <form method="POST"><?= csrf_campo() ?>
                <input type="hidden" name="tipo" value="<?= e($tipo) ?>"><input type="hidden" name="id" value="<?= $alvo ?>">
                <label for="motivo">Motivo</label>
                <select id="motivo" name="motivo" required><option value="">Selecione...</option>
                    <?php foreach ($motivos as $k => $t): ?><option value="<?= $k ?>"><?= e($t) ?></option><?php endforeach; ?></select>
                <label for="detalhes">Conte o que aconteceu (opcional)</label>
                <textarea id="detalhes" name="detalhes" maxlength="500" placeholder="Quanto mais detalhes, mais rápido conseguimos agir."></textarea>
                <button class="botao" type="submit">Enviar denúncia</button>
                <p class="rodape-form"><a class="link-simples" href="<?= e($voltar) ?>">← Cancelar</a></p>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
