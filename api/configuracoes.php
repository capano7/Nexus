<?php
require_once __DIR__ . '/includes/seguranca.php';
$uid = exigir_login();
$aviso = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_perfil'])) {
    csrf_validar();
    $novo = $_POST['novo_perfil'] === 'anunciante' ? 'anunciante' : 'cliente';
    pdo()->prepare('UPDATE usuarios SET perfil = :p WHERE id = :id')->execute([':p' => $novo, ':id' => $uid]);
    header('Location: configuracoes.php?ok=perfil#conta');
    exit;
}
if (($_GET['ok'] ?? '') === 'perfil') $aviso = 'Tipo de conta atualizado!';
$titulo_pagina = 'Configurações';
$pagina_ativa  = 'config';
require __DIR__ . '/includes/cabecalho.php';
$anunciante = ($menu_usuario['perfil'] ?? '') === 'anunciante';
?>
<main class="container">
    <div class="secao-topo" style="margin-top:0"><h2>Configurações</h2></div>

    <div class="config-grid">
        <section class="config-card">
            <h3>Aparência</h3>
            <p>Escolha o tema do site. A preferência fica salva neste navegador.</p>
            <div class="opcoes-tema">
                <button type="button" class="opcao-tema" data-tema="light"><span>☀️</span>Claro</button>
                <button type="button" class="opcao-tema" data-tema="dark"><span>🌙</span>Escuro</button>
                <button type="button" class="opcao-tema" data-tema="auto"><span>🖥️</span>Automático</button>
            </div>
        </section>

        <section class="config-card" id="conta">
            <h3>Minha conta</h3>
            <p><?= e($menu_usuario['usuario'] ?? '') ?> · <?= e($menu_usuario['email'] ?? '') ?> · <?= $anunciante ? 'Prestador de serviços' : 'Cliente' ?></p>
            <?php if ($aviso): ?><div class="sucesso"><?= e($aviso) ?></div><?php endif; ?>
            <form method="POST" style="margin:0 0 14px"><?= csrf_campo() ?>
                <input type="hidden" name="novo_perfil" value="<?= $anunciante ? 'cliente' : 'anunciante' ?>">
                <button class="btn-mini" type="submit"><?= $anunciante ? 'Mudar para conta de cliente' : 'Tornar minha conta anunciante' ?></button>
            </form>
            <div class="lista-links">
                <a href="editar.php">Editar dados e foto <small>›</small></a>
                <a href="alterar_senha.php">Alterar senha <small>›</small></a>
                <a href="verificacao.php">Verificar minha identidade <small>›</small></a>
                <a href="meus-dados.php">Meus dados e privacidade <small>›</small></a>
                <a href="prestador.php?id=<?= (int) ($menu_usuario['id'] ?? 0) ?>">Ver meu perfil público <small>›</small></a>
                <a href="logout.php" style="color:var(--erro)">Sair da conta <small>›</small></a>
            </div>
        </section>

        <section class="config-card">
            <h3>Atalhos</h3>
            <p>Vá direto para o que você mais usa.</p>
            <div class="lista-links">
                <a href="favoritos.php">Meus favoritos <small>›</small></a>
                <a href="chat.php">Mensagens <small>›</small></a>
                <a href="notificacoes.php">Notificações <small>›</small></a>
                <a href="meus-servicos.php">Meus serviços <small>›</small></a>
                <a href="minhas-reservas.php">Minhas reservas <small>›</small></a>
                <?php if ($anunciante): ?>
                    <a href="cadastrar_servico.php">Anunciar novo serviço <small>›</small></a>
                    <a href="gerenciar-anuncios.php">Gerenciar anúncios <small>›</small></a>
                    <a href="solicitacoes.php">Solicitações recebidas <small>›</small></a>
                    <a href="horarios.php">Meus horários <small>›</small></a>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<script>
(function () {
    var botoes = document.querySelectorAll('.opcao-tema');
    function marcar() { var p = window.nexusTema.pref(); botoes.forEach(function (b) { b.classList.toggle('ativo', b.dataset.tema === p); }); }
    botoes.forEach(function (b) { b.addEventListener('click', function () { window.nexusTema.definir(b.dataset.tema); marcar(); }); });
    marcar();
})();
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
