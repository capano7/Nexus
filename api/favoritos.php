<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();

$anuncios = [];
$erro = '';
try {
    $st = pdo()->prepare('SELECT a.id, a.preco, a.titulo, a.categoria, a.localizacao, a.imagem, a.usuario_id, a.data_postagem, u.usuario AS prestador
                          FROM favoritos f
                          JOIN anuncios a ON a.id = f.anuncio_id
                          LEFT JOIN usuarios u ON u.id = a.usuario_id
                          WHERE f.usuario_id = :u ORDER BY f.id DESC');
    $st->execute([':u' => $uid]);
    $anuncios = $st->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erro = 'Os favoritos ainda não estão disponíveis. Falta criar a tabela "favoritos" no banco.';
}
$favs = array_map(fn($a) => (int) $a['id'], $anuncios);

$titulo_pagina = 'Meus favoritos';
$pagina_ativa  = 'favoritos';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="secao-topo" style="margin-top:0"><h2>Meus favoritos</h2><span style="color:var(--suave);font-size:14px"><?= count($anuncios) ?> serviço(s)</span></div>
    <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>

    <?php if (!$anuncios && !$erro): ?>
        <div class="vazio">
            <h2>Você ainda não favoritou nada</h2>
            <p>Toque no coração ♥ de um anúncio para guardá-lo aqui e achar depois com facilidade.</p>
            <a class="botao" style="width:auto" href="massante.php">Explorar serviços</a>
        </div>
    <?php elseif ($anuncios): ?>
        <div class="grade" data-pagina-favoritos><?php foreach ($anuncios as $a) echo card_anuncio($a, $favs); ?></div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
