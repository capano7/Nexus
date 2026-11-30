<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
exigir_email_verificado();   // evita anúncios de contas falsas
$pdo = pdo();

$st = $pdo->prepare('SELECT perfil FROM usuarios WHERE id = :id');
$st->execute([':id' => $uid]);
$anunciante = $st->fetchColumn() === 'anunciante';

$categorias = array_keys(categorias_nexus());
$mensagem = '';
$v = ['titulo' => '', 'preco' => '', 'categoria' => '', 'estado' => '', 'cidade' => '', 'descricao' => ''];

if ($anunciante && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    foreach ($v as $k => $_) $v[$k] = trim((string) ($_POST[$k] ?? ''));
    $v['estado'] = strtoupper($v['estado']);
    $preco = str_replace(',', '.', str_replace('.', '', $v['preco']));
    $localizacao = ($v['cidade'] !== '' && $v['estado'] !== '') ? $v['cidade'] . ' - ' . $v['estado'] : '';

    if (mb_strlen($v['titulo']) < 3 || mb_strlen($v['titulo']) > 150) {
        $mensagem = 'O título deve ter entre 3 e 150 caracteres.';
    } elseif (!is_numeric($preco) || (float) $preco <= 0 || (float) $preco > 99999999) {
        $mensagem = 'Informe um preço válido.';
    } elseif (!in_array($v['categoria'], $categorias, true)) {
        $mensagem = 'Selecione uma categoria.';
    } elseif ($localizacao === '') {
        $mensagem = 'Selecione o estado e a cidade.';
    } elseif (mb_strlen($v['descricao']) > 2000) {
        $mensagem = 'A descrição pode ter no máximo 2000 caracteres.';
    } else {
        try {
            $imagem = null;
            if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagem = salvar_upload_imagem($_FILES['imagem'], __DIR__ . '/uploads');
            }
            $campos = ['titulo' => $v['titulo'], 'preco' => $preco, 'localizacao' => $localizacao, 'imagem' => $imagem, 'usuario_id' => $uid];
            foreach (['categoria' => $v['categoria'], 'descricao' => $v['descricao'] ?: null, 'estado' => $v['estado'], 'cidade' => $v['cidade']] as $col => $val) {
                if (coluna_existe($pdo, 'anuncios', $col)) $campos[$col] = $val;
            }
            $cols = implode(', ', array_keys($campos));
            $marc = implode(', ', array_map(fn($c) => ':' . $c, array_keys($campos)));
            $pdo->prepare("INSERT INTO anuncios ($cols) VALUES ($marc)")->execute($campos);
            header('Location: meus-servicos.php?publicado=1');
            exit;
        } catch (RuntimeException $ex) {
            $mensagem = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $mensagem = 'Não foi possível publicar o anúncio agora. Tente novamente.';
        }
    }
}

$titulo_pagina = 'Anunciar serviço';
$pagina_ativa  = 'servicos';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="migalha"><a href="meus-servicos.php">Meus serviços</a> / Novo anúncio</div>
    <div class="caixa">
        <h2>Anunciar um serviço</h2>

        <?php if (!$anunciante): ?>
            <div class="alerta">Sua conta é do tipo cliente e só prestadores podem publicar anúncios.</div>
            <p style="color:var(--suave)">Para anunciar, mude o tipo da sua conta em Configurações.</p>
            <a class="botao" href="configuracoes.php#conta">Ir para Configurações</a>
        <?php else: ?>
            <?php if ($mensagem): ?><div class="alerta"><?= e($mensagem) ?></div><?php endif; ?>
            <form method="POST" enctype="multipart/form-data" id="formAnuncio">
                <?= csrf_campo() ?>
                <label for="titulo">Título do serviço</label>
                <input type="text" id="titulo" name="titulo" maxlength="150" placeholder="Ex.: Professor particular de Matemática" value="<?= e($v['titulo']) ?>" required>

                <div class="dupla">
                    <div><label for="preco">Preço (R$)</label>
                        <input type="text" id="preco" name="preco" placeholder="0,00" value="<?= e($v['preco']) ?>" required></div>
                    <div><label for="categoria">Categoria</label>
                        <select id="categoria" name="categoria" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($categorias as $c): ?>
                                <option value="<?= e($c) ?>" <?= $v['categoria'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                </div>

                <div class="dupla">
                    <div><label for="estado">Estado (UF)</label>
                        <select id="estado" name="estado" required><option value="">Selecione...</option></select></div>
                    <div><label for="cidade">Cidade</label>
                        <select id="cidade" name="cidade" required disabled><option value="">Selecione o estado</option></select></div>
                </div>

                <label for="descricao">Descrição do serviço</label>
                <textarea id="descricao" name="descricao" maxlength="2000" placeholder="Explique o que está incluso, sua experiência, horários de atendimento..."><?= e($v['descricao']) ?></textarea>
                <div class="contador-txt"><span id="contDesc">0</span>/2000</div>

                <label for="imagem">Imagem do serviço (JPG, PNG ou WEBP, até 5 MB)</label>
                <img id="previewImagem" class="preview-img" alt="" style="display:none">
                <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">

                <button type="submit" class="botao">Publicar anúncio</button>
            </form>
        <?php endif; ?>
    </div>
</main>
<?php if ($anunciante): ?>
<script>
const desc = document.getElementById('descricao'), cont = document.getElementById('contDesc');
const atualizaCont = () => cont.textContent = desc.value.length; desc.addEventListener('input', atualizaCont); atualizaCont();
document.getElementById('imagem').addEventListener('change', function () {
    const prev = document.getElementById('previewImagem'), f = this.files[0];
    if (!f) { prev.style.display = 'none'; return; }
    prev.src = URL.createObjectURL(f); prev.style.display = 'block';
});
</script>
<?= js_mascara_preco() ?>
<?= js_estado_cidade($v['estado'], $v['cidade']) ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>
