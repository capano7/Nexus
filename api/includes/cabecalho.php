<?php
// Antes de incluir, defina (se quiser):  $titulo_pagina = 'Nome';  $sem_menu = true;  $pagina_ativa = 'inicio';
require_once __DIR__ . '/componentes.php';
$titulo_pagina = $titulo_pagina ?? 'Nexus';
$sem_menu      = $sem_menu ?? false;
$pagina_ativa  = $pagina_ativa ?? '';
$logado        = !empty($_SESSION['id_usuario']);
$menu_usuario  = null;
$nao_lidas     = 0;
$reservas_pendentes = 0;

function item_menu(string $chave, string $url, string $texto, string $ativa, int $badge = 0): string
{
    return '<a class="item' . ($chave === $ativa ? ' ativo' : '') . '" href="' . e($url) . '">' . e($texto)
         . ($badge > 0 ? '<span class="badge">' . $badge . '</span>' : '') . '</a>';
}

if ($logado && !$sem_menu) {
    try {
        $st = pdo()->prepare('SELECT id, usuario, email, perfil, foto_perfil FROM usuarios WHERE id = :id LIMIT 1');
        $st->execute([':id' => $_SESSION['id_usuario']]);
        $menu_usuario = $st->fetch() ?: null;

        if (!$menu_usuario) {            // usuário apagado: encerra a sessão
            session_destroy();
            header('Location: index.php');
            exit;
        }
        $_SESSION['perfil_usuario'] = $menu_usuario['perfil'];

        $st = pdo()->prepare('SELECT COUNT(*) FROM notificacoes_nexus WHERE usuario_id = :id AND lida = 0');
        $st->execute([':id' => $_SESSION['id_usuario']]);
        $nao_lidas = (int) $st->fetchColumn();

        if ($menu_usuario['perfil'] === 'anunciante' && tabela_existe(pdo(), 'reservas')) {
            $st = pdo()->prepare("SELECT COUNT(*) FROM reservas WHERE prestador_id = :id AND status = 'pendente'");
            $st->execute([':id' => $_SESSION['id_usuario']]);
            $reservas_pendentes = (int) $st->fetchColumn();
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo_pagina) ?> - Nexus</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <script>(function(){var K='nexus_tema';function pref(){try{return localStorage.getItem(K)||'dark'}catch(e){return 'dark'}}
function aplicar(){var p=pref(),t=p==='auto'?(window.matchMedia&&matchMedia('(prefers-color-scheme: light)').matches?'light':'dark'):p;document.documentElement.setAttribute('data-theme',t);return t}
window.nexusTema={pref:pref,aplicar:aplicar,definir:function(v){try{localStorage.setItem(K,v)}catch(e){}aplicar();document.dispatchEvent(new Event('nexus-tema'))}};
aplicar();if(window.matchMedia){var mq=matchMedia('(prefers-color-scheme: light)');if(mq.addEventListener)mq.addEventListener('change',aplicar)}})();</script>
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <link rel="stylesheet" href="assets/css/nexus.css">
    <script>document.addEventListener('error',function(e){var i=e.target;if(!i||i.tagName!=='IMG')return;if(i.closest&&i.closest('.foto')){i.style.display='none';}else if(i.dataset.fallback&&!i.dataset.tentou){i.dataset.tentou='1';i.src=i.dataset.fallback;}},true);</script>
</head>
<body class="<?= $sem_menu ? 'centro' : '' ?>">
<?php if (!$sem_menu): ?>
<header class="menu">
    <div class="menu-interno">
        <a class="logo" href="<?= $logado ? 'massante.php' : 'index.php' ?>"><img src="Nexus_logo.png" alt="Nexus"></a>
        <?php if ($logado): ?>
        <form class="busca-topo" method="GET" action="massante.php" role="search">
            <input type="text" name="pesquisa" placeholder="Buscar serviços, profissionais e muito mais..." value="<?= e($_GET['pesquisa'] ?? '') ?>" aria-label="Buscar">
            <button type="submit">Buscar</button>
        </form>
        <?php endif; ?>
        <button class="hamb" id="btnMenu" aria-label="Abrir menu">☰</button>
        <nav id="navMenu">
            <?php if ($logado): ?>
                <?= item_menu('servicos', 'meus-servicos.php', 'Meus serviços', $pagina_ativa) ?>
                <?= item_menu('chat', 'chat.php', 'Mensagens', $pagina_ativa) ?>
                <?= item_menu('notificacoes', 'notificacoes.php', 'Notificações', $pagina_ativa, $nao_lidas) ?>
                <?= item_menu('favoritos', 'favoritos.php', 'Favoritos', $pagina_ativa) ?>
                <?php if (($menu_usuario['perfil'] ?? '') === 'anunciante'): ?>
                    <?= item_menu('agenda', 'solicitacoes.php', 'Agenda', $pagina_ativa, $reservas_pendentes) ?>
                <?php else: ?>
                    <?= item_menu('reservas', 'minhas-reservas.php', 'Reservas', $pagina_ativa) ?>
                <?php endif; ?>
                <a class="item icone<?= $pagina_ativa === 'config' ? ' ativo' : '' ?>" href="configuracoes.php" title="Configurações" aria-label="Configurações">⚙️</a>
                <?php if ($menu_usuario): ?>
                <div class="avatar-wrap">
                    <img class="avatar" id="avatar" data-fallback="Nexus_logo.png" src="<?= e(caminho_foto($menu_usuario['foto_perfil'])) ?>" alt="Seu perfil">
                    <div class="dropdown" id="dropdown">
                        <div class="quem"><strong><?= e($menu_usuario['usuario']) ?></strong><small><?= e($menu_usuario['email']) ?></small></div>
                        <a href="prestador.php?id=<?= (int) $menu_usuario['id'] ?>">Meu perfil público</a>
                        <a href="favoritos.php">Meus favoritos</a>
                        <a href="minhas-reservas.php">Minhas reservas</a>
                        <a href="editar.php">Editar dados</a>
                        <a href="alterar_senha.php">Alterar senha</a>
                        <a href="configuracoes.php">Configurações</a>
                        <a href="verificacao.php">Verificar identidade</a>
                        <a href="meus-dados.php">Meus dados e privacidade</a>
                        <?php if (eh_admin((int) $menu_usuario['id'])): ?><a href="admin.php">🛡️ Painel de moderação</a><?php endif; ?>
                        <?php if ($menu_usuario['perfil'] === 'anunciante'): ?>
                            <a href="cadastrar_servico.php">Anunciar novo serviço</a>
                            <a href="gerenciar-anuncios.php">Gerenciar anúncios</a>
                            <a href="solicitacoes.php">Solicitações recebidas</a>
                            <a href="horarios.php">Meus horários</a>
                        <?php endif; ?>
                        <a class="sair" href="logout.php">Sair</a>
                    </div>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <?= item_menu('sobre', 'sobre.php', 'Sobre', $pagina_ativa) ?>
                <?= item_menu('entrar', 'index.php', 'Entrar', $pagina_ativa) ?>
                <?= item_menu('cadastro', 'Cadastrar.php', 'Criar conta', $pagina_ativa) ?>
            <?php endif; ?>
            <button type="button" class="tema-btn" id="btnTema" aria-label="Alternar tema"></button>
        </nav>
    </div>
</header>
<?php if ($logado): ?>
<div class="subnav"><div class="subnav-interno">
    <a href="massante.php">Início</a>
    <a href="massante.php#categorias">Categorias</a>
    <a href="massante.php?ordenar=recentes&amp;pagina=1">Mais recentes</a>
    <a href="massante.php?ordenar=menor_preco">Menor preço</a>
    <a href="sobre.php">Sobre o Nexus</a>
    <?php if (($menu_usuario['perfil'] ?? '') === 'anunciante'): ?><a class="destaque" href="cadastrar_servico.php">+ Anunciar serviço</a><?php endif; ?>
</div></div>
<?php endif; ?>
<?php if ($logado && $menu_usuario && !email_verificado((int) $menu_usuario['id'])): ?>
<div class="aviso-topo">✉️ Confirme o seu e-mail para anunciar serviços e reservar horários. <a href="verificar-email.php">Confirmar agora</a></div>
<?php endif; ?>
<svg width="0" height="0" style="position:absolute"><symbol id="i-pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></symbol></svg>
<script>
document.getElementById('btnMenu').addEventListener('click', () => document.getElementById('navMenu').classList.toggle('aberto'));
const av = document.getElementById('avatar'), dd = document.getElementById('dropdown');
if (av) {
    av.addEventListener('click', e => { e.stopPropagation(); dd.classList.toggle('aberto'); });
    document.addEventListener('click', e => { if (!dd.contains(e.target)) dd.classList.remove('aberto'); });
}
</script>
<?php endif; ?>
<?php if ($sem_menu): ?><button type="button" class="tema-btn tema-flutuante" id="btnTemaFlut" aria-label="Alternar tema"></button><?php endif; ?>
<script>
(function () {
    var btns = [document.getElementById('btnTema'), document.getElementById('btnTemaFlut')].filter(Boolean);
    function icone() {
        var claro = document.documentElement.getAttribute('data-theme') === 'light';
        btns.forEach(function (b) { b.textContent = claro ? '🌙' : '☀️'; b.title = claro ? 'Mudar para o modo escuro' : 'Mudar para o modo claro'; });
    }
    btns.forEach(function (b) { b.addEventListener('click', function () {
        window.nexusTema.definir(document.documentElement.getAttribute('data-theme') === 'light' ? 'dark' : 'light');
    }); });
    document.addEventListener('nexus-tema', icone); icone();
})();

/* favoritar anúncios (coração nos cards) */
document.addEventListener('click', async function (e) {
    var b = e.target.closest('.fav'); if (!b) return;
    e.preventDefault(); e.stopPropagation(); b.disabled = true;
    try {
        var r = await fetch('favoritar.php', { method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-CSRF-Token': document.querySelector('meta[name=csrf]').content},
            body: JSON.stringify({anuncio_id: Number(b.dataset.id)}) });
        var d = await r.json();
        if (d.sucesso) {
            b.classList.toggle('ativo', d.favorito);
            var lista = b.closest('[data-pagina-favoritos]');
            if (lista && !d.favorito) b.closest('.card').remove();
        } else { alert(d.erro || 'Não foi possível favoritar.'); }
    } catch (err) { alert('Erro de conexão. Tente novamente.'); }
    b.disabled = false;
});

/* botões "Conversar": abre (ou cria) a conversa privada com a pessoa */
document.addEventListener('click', async function (e) {
    var b = e.target.closest('[data-chat]'); if (!b) return;
    e.preventDefault(); b.disabled = true;
    try {
        var r = await fetch('criar_chat_privado.php', { method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify({destinatario_id: Number(b.dataset.chat)}) });
        var d = await r.json();
        if (d.sucesso) { location.href = 'chat.php?conversa=' + d.conversa_id; return; }
        alert(d.erro || 'Não foi possível abrir a conversa.');
    } catch (err) { alert('Erro de conexão. Tente novamente.'); }
    b.disabled = false;
});
</script>
