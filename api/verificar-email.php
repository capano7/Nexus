<?php
require_once __DIR__ . '/includes/seguranca.php';
$pdo = pdo();
$msg = ''; $tipo = 'sucesso'; $link_teste = null;

/* ---- clique no link recebido ---- */
if (isset($_GET['token'])) {
    $hash = hash('sha256', (string) $_GET['token']);
    $st = $pdo->prepare('SELECT usuario_id FROM usuarios_seguranca WHERE email_token = :h AND email_token_expira > NOW() LIMIT 1');
    $st->execute([':h' => $hash]);
    $alvo = $st->fetchColumn();
    if ($alvo) {
        salvar_seguranca((int) $alvo, ['email_verificado' => 1, 'email_token' => null, 'email_token_expira' => null]);
        $msg = 'E-mail confirmado com sucesso! Agora você pode anunciar e reservar horários.';
    } else {
        $msg = 'Este link é inválido ou já expirou. Peça um novo link abaixo.'; $tipo = 'alerta';
    }
}

$uid = (int) ($_SESSION['id_usuario'] ?? 0);
if ($uid > 0 && !isset($_GET['token'])) regras_da_conta($uid);

/* ---- reenviar ---- */
if ($uid > 0 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    if (time() - (int) ($_SESSION['ultimo_envio_email'] ?? 0) < 60) {
        $msg = 'Aguarde um minuto antes de pedir outro link.'; $tipo = 'alerta';
    } else {
        $st = $pdo->prepare('SELECT usuario, email FROM usuarios WHERE id = :id');
        $st->execute([':id' => $uid]);
        $u = $st->fetch();
        $link = enviar_email_verificacao($uid, $u['email'], $u['usuario']);
        $_SESSION['ultimo_envio_email'] = time();
        $msg = EMAIL_MODO_TESTE ? 'Link gerado (modo de teste).' : 'Enviamos um novo link para o seu e-mail. Ele vale por 24 horas.';
        if (EMAIL_MODO_TESTE) $link_teste = $link;
    }
}

$ja = $uid > 0 && email_verificado($uid);
$titulo_pagina = 'Confirmar e-mail';
$pagina_ativa  = 'perfil';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="caixa">
        <h2>Confirmação de e-mail</h2>
        <?php if ($msg): ?><div class="<?= $tipo ?>"><?= e($msg) ?></div><?php endif; ?>
        <?php if (isset($_GET['preciso'])): ?><div class="alerta">Para anunciar serviços ou reservar horários, confirme primeiro o seu e-mail. É assim que evitamos contas falsas.</div><?php endif; ?>
        <?php if ($uid <= 0): ?>
            <a class="botao" href="index.php">Entrar na minha conta</a>
        <?php elseif ($ja): ?>
            <p>✅ O seu e-mail já está confirmado.</p><a class="botao" href="massante.php">Ir para o início</a>
        <?php else: ?>
            <p style="color:var(--suave);line-height:1.6">Enviamos um link de confirmação para o e-mail do seu cadastro. Clique nele para ativar todos os recursos. Não chegou? Gere um novo link:</p>
            <?php if ($link_teste): ?>
                <div class="caixa-aviso">Modo de teste (servidor local sem envio de e-mail). Clique no link para confirmar:
                    <div class="link-teste"><a class="link-simples" href="<?= e($link_teste) ?>"><?= e($link_teste) ?></a></div></div>
            <?php endif; ?>
            <form method="POST"><?= csrf_campo() ?><button class="botao" type="submit">Enviar novo link</button></form>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
