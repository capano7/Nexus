<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();

$st = $pdo->prepare('SELECT perfil FROM usuarios WHERE id = :id');
$st->execute([':id' => $uid]);
$anunciante = $st->fetchColumn() === 'anunciante';

$servicos = [];
$erro = '';
try {
    $extra = tabela_existe($pdo, 'favoritos') ? ', (SELECT COUNT(*) FROM favoritos f WHERE f.anuncio_id = a.id) AS qtd_fav' : '';
    $st = $pdo->prepare('SELECT a.id, a.titulo, a.preco, a.categoria, a.localizacao, a.data_postagem, a.imagem' . sql_notas($pdo) . $extra . '
                         FROM anuncios a WHERE a.usuario_id = :u ORDER BY a.id DESC');
    $st->execute([':u' => $uid]);
    $servicos = $st->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erro = 'Não foi possível carregar seus serviços agora.';
}

$total      = count($servicos);
$categorias = count(array_unique(array_filter(array_column($servicos, 'categoria'))));
$favoritos  = array_sum(array_map(fn($s) => (int) ($s['qtd_fav'] ?? 0), $servicos));
$soma_notas = array_sum(array_map(fn($s) => (float) ($s['media_nota'] ?? 0) * (int) ($s['qtd_aval'] ?? 0), $servicos));
$qtd_notas  = array_sum(array_map(fn($s) => (int) ($s['qtd_aval'] ?? 0), $servicos));
$media_geral = $qtd_notas ? $soma_notas / $qtd_notas : 0;
$ultimo = $servicos[0]['data_postagem'] ?? null;

$titulo_pagina = 'Meus serviços';
$pagina_ativa  = 'servicos';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg">
        <div>
            <span class="kicker" style="display:inline-block;padding:5px 12px;border:1px solid var(--borda);border-radius:30px;font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--a3)">Área do anunciante</span>
            <h1 class="titulo-pg" style="margin-top:12px">Meus serviços</h1>
            <p class="subtitulo-pg" style="margin:0">Acompanhe e gerencie os serviços que você publicou no Nexus.</p>
        </div>
        <?php if ($anunciante): ?><div class="botoes-linha"><a class="botao secundario" href="horarios.php">🕒 Meus horários</a><a class="botao secundario" href="solicitacoes.php">📥 Solicitações</a><a class="botao" href="cadastrar_servico.php">+ Anunciar novo serviço</a></div><?php endif; ?>
    </div>

    <?php if (isset($_GET['publicado'])): ?><div class="sucesso">Anúncio publicado com sucesso!</div><?php endif; ?>
    <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>

    <div class="metricas">
        <div class="metrica"><small>Serviços publicados</small><strong><?= $total ?></strong></div>
        <div class="metrica"><small>Categorias utilizadas</small><strong><?= $categorias ?></strong></div>
        <div class="metrica"><small>Vezes favoritado</small><strong>♥ <?= $favoritos ?></strong></div>
        <div class="metrica"><small>Nota média</small><strong><?= $qtd_notas ? number_format($media_geral, 1, ',', '.') . ' ★' : '—' ?></strong></div>
        <div class="metrica"><small>Último anúncio</small><strong style="font-size:20px"><?= $ultimo ? e(date('d/m/Y', strtotime($ultimo))) : 'Nenhum' ?></strong></div>
    </div>

    <div class="secao-topo" style="margin-top:0"><h2>Seus anúncios</h2>
        <?php if ($total): ?><a href="gerenciar-anuncios.php">Gerenciar todos →</a><?php endif; ?></div>

    <?php if ($servicos): ?>
        <div class="grade">
        <?php foreach ($servicos as $s): ?>
            <article class="card">
                <div class="foto">
                    <img src="<?= e(url_imagem($s['imagem']) ?: 'Nexus_logo.png') ?>" data-fallback="Nexus_logo.png" alt="" loading="lazy">
                    <?php if (!empty($s['categoria'])): ?><span class="tag"><?= e($s['categoria']) ?></span><?php endif; ?>
                </div>
                <div class="card-corpo">
                    <div class="preco"><small>R$</small><?= number_format((float) $s['preco'], 2, ',', '.') ?></div>
                    <h3><?= e($s['titulo']) ?></h3>
                    <?php if (!empty($s['qtd_aval'])): ?>
                        <div class="nota"><?= estrelas((float) $s['media_nota']) ?> <b><?= number_format((float) $s['media_nota'], 1, ',', '.') ?></b> <small>(<?= (int) $s['qtd_aval'] ?>)</small></div>
                    <?php endif; ?>
                    <div class="meta"><svg><use href="#i-pin"/></svg><?= e($s['localizacao']) ?></div>
                    <div class="meta">♥ <?= (int) ($s['qtd_fav'] ?? 0) ?> · <?= e(date('d/m/Y', strtotime($s['data_postagem'] ?? 'now'))) ?></div>
                    <div class="acoes-card">
                        <a class="btn-mini" href="detalhe-anuncio.php?id=<?= (int) $s['id'] ?>">Ver anúncio</a>
                        <a class="btn-mini" href="gerenciar-anuncios.php?editar=<?= (int) $s['id'] ?>">Editar</a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="vazio">
            <h2>Você ainda não possui serviços publicados</h2>
            <p>Publique seu primeiro serviço e comece a se conectar com quem precisa dele.</p>
            <a class="botao" style="width:auto" href="<?= $anunciante ? 'cadastrar_servico.php' : 'configuracoes.php#conta' ?>">
                <?= $anunciante ? 'Criar meu primeiro anúncio' : 'Tornar minha conta anunciante' ?></a>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
