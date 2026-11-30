<?php
require_once __DIR__ . '/includes/seguranca.php';
http_response_code(404);
$titulo_pagina = 'Página não encontrada';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container vazio">
    <h1 style="font-size:64px;margin:0;color:var(--vermelho)">404</h1>
    <h2>Página não encontrada</h2>
    <p>O endereço que você acessou não existe ou foi removido.</p>
    <a class="botao" style="width:auto" href="<?= $logado ? 'massante.php' : 'index.php' ?>">Voltar ao início</a>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
