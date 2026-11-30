<?php
// Perfil público: prestador.php?id=3
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';

$id        = (int) ($_GET['id'] ?? 0);
$prestador = null;
$anuncios  = [];

if ($id > 0) {
    try {
        $pdo = pdo();
        $st = $pdo->prepare('SELECT id, usuario, perfil, foto_perfil FROM usuarios WHERE id = :id LIMIT 1');
        $st->execute([':id' => $id]);
        $prestador = $st->fetch() ?: null;
        if ($prestador && conta_info((int) $prestador['id'])['status_conta'] !== 'ativa' && !eh_admin((int) ($_SESSION['id_usuario'] ?? 0))) $prestador = null;

        if ($prestador) {
            $st = $pdo->prepare('SELECT a.id, a.preco, a.titulo, a.categoria, a.localizacao, a.imagem, a.usuario_id' . sql_notas($pdo) . '
                                 FROM anuncios a WHERE a.usuario_id = :id ORDER BY a.id DESC LIMIT 48');
            $st->execute([':id' => $id]);
            $anuncios = $st->fetchAll();
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
    }
}

if (!$prestador) http_response_code(404);

$favs = !empty($_SESSION['id_usuario']) ? ids_favoritos((int) $_SESSION['id_usuario']) : [];
$proprio = !empty($_SESSION['id_usuario']) && (int) $_SESSION['id_usuario'] === $id;
$titulo_pagina = $prestador ? $prestador['usuario'] : 'Perfil não encontrado';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
<?php if (!$prestador): ?>
    <div class="vazio">
        <h2>Perfil não encontrado</h2>
        <a class="botao secundario" style="width:auto" href="<?= $logado ? 'massante.php' : 'index.php' ?>">Voltar</a>
    </div>
<?php else: ?>
    <section class="perfil-topo">
        <img src="<?= e(caminho_foto($prestador['foto_perfil'])) ?>" data-fallback="Nexus_logo.png" alt="Foto de <?= e($prestador['usuario']) ?>">
        <div>
            <h1><?= e($prestador['usuario']) ?></h1>
            <span class="selo"><?= $prestador['perfil'] === 'anunciante' ? 'Prestador de serviços' : 'Cliente' ?></span>
            <?= selos_html(selos_usuario((int) $prestador['id'])) ?>
            <p class="resultado" style="margin:10px 0 0"><?= count($anuncios) ?> anúncio(s) publicado(s)</p>
            <div class="perfil-acoes">
                <?php if ($proprio): ?>
                    <a class="botao" href="editar.php">Editar meu perfil</a>
                    <?php if ($prestador['perfil'] === 'anunciante'): ?>
                        <a class="botao secundario" href="gerenciar-anuncios.php">Gerenciar anúncios</a>
                    <?php endif; ?>
                <?php elseif ($logado): ?>
                    <button type="button" class="botao" id="btnMensagem" data-id="<?= (int) $prestador['id'] ?>">Enviar mensagem</button>
                    <a class="btn-mini" style="padding:13px 18px" href="denunciar.php?tipo=usuario&id=<?= (int) $prestador['id'] ?>">⚠️ Denunciar perfil</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="secao-topo" style="margin-top:0"><h2>Anúncios de <?= e($prestador['usuario']) ?></h2></div>
    <?php if (!$anuncios): ?>
        <p class="vazio" style="padding:30px 0">Este usuário ainda não publicou anúncios.</p>
    <?php else: ?>
        <div class="grade"><?php foreach ($anuncios as $a) echo card_anuncio($a, $favs); ?></div>
    <?php endif; ?>
<?php endif; ?>
</main>

<?php if (!empty($prestador) && !$proprio && $logado): ?>
<script>
document.getElementById('btnMensagem').addEventListener('click', async function () {
    this.disabled = true;
    try {
        const r = await fetch('criar_chat_privado.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({destinatario_id: Number(this.dataset.id)})
        });
        const d = await r.json();
        if (d.sucesso) { location.href = 'chat.php?conversa=' + d.conversa_id; return; }
        alert(d.erro || 'Não foi possível abrir a conversa.');
    } catch (e) { alert('Não foi possível abrir a conversa agora.'); }
    this.disabled = false;
});
</script>
<?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>
