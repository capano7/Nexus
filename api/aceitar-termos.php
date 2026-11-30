<?php
require_once __DIR__ . '/includes/seguranca.php';
$uid = !empty($_SESSION['id_usuario']) ? (int) $_SESSION['id_usuario'] : 0;
if ($uid <= 0) { header('Location: index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    if (!empty($_POST['aceito'])) {
        registrar_aceite($uid);
        header('Location: massante.php');
        exit;
    }
    $erro = 'Marque a caixa para continuar usando o Nexus.';
}
if (conta_info($uid)['termos_versao'] === TERMOS_VERSAO && empty($erro)) { header('Location: massante.php'); exit; }

$titulo_pagina = 'Termos de Uso e Privacidade';
$sem_menu = true;
require __DIR__ . '/includes/cabecalho.php';
?>
<div class="caixa" style="max-width:700px">
    <h2>Antes de continuar</h2>
    <?php if (!empty($erro)): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>
    <p style="line-height:1.7">Para usar o Nexus é preciso estar de acordo com os nossos <b>Termos de Uso e Responsabilidade</b> e com a <b>Política de Privacidade</b> (versão <?= e(TERMOS_VERSAO) ?>). Em resumo:</p>
    <ul style="line-height:1.8;color:var(--suave)">
        <li>O Nexus <b>aproxima</b> prestadores e clientes, mas <b>não presta</b> os serviços nem garante o resultado deles.</li>
        <li>É proibido criar <b>perfis falsos</b>, aplicar <b>golpes</b> ou pedir pagamento fora das regras de segurança.</li>
        <li>Um serviço só é <b>concluído</b> quando <b>os dois lados confirmam</b>, e só então pode ser avaliado.</li>
        <li>Seus dados são tratados conforme a <b>LGPD</b>. Você pode baixar, corrigir ou excluir tudo em "Meus dados e privacidade".</li>
    </ul>
    <p><a class="link-simples" href="termos.php" target="_blank">Ler os Termos de Uso completos</a> · <a class="link-simples" href="privacidade.php" target="_blank">Ler a Política de Privacidade</a></p>
    <form method="POST">
        <?= csrf_campo() ?>
        <label style="display:flex;gap:10px;align-items:flex-start;font-weight:500;line-height:1.5;color:var(--texto)">
            <input type="checkbox" name="aceito" value="1" style="width:auto;margin:4px 0 0">
            <span>Li e aceito os Termos de Uso e a Política de Privacidade, e declaro ter 18 anos ou mais.</span></label><br>
        <button class="botao" type="submit">Aceitar e continuar</button>
        <p class="rodape-form"><a class="link-simples" href="logout.php">Não concordo — sair</a></p>
    </form>
</div>
<?php require __DIR__ . '/includes/rodape.php'; ?>
