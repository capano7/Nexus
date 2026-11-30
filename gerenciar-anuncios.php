<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();

$categorias = array_keys(categorias_nexus());
$mensagem = '';
$tipo_msg = 'alerta';
if (($_GET['ok'] ?? '') === 'atualizado') { $mensagem = 'Anúncio atualizado com sucesso!'; $tipo_msg = 'sucesso'; }
if (($_GET['ok'] ?? '') === 'deletado')   { $mensagem = 'Anúncio excluído com sucesso!';   $tipo_msg = 'sucesso'; }

/* ---------- Excluir (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletar'])) {
    csrf_validar();
    $id = (int) $_POST['deletar'];
    try {
        $tt = $pdo->prepare('SELECT titulo FROM anuncios WHERE id = :id AND usuario_id = :u');
        $tt->execute([':id' => $id, ':u' => $uid]);
        $titulo_removido = (string) $tt->fetchColumn();
        $st = $pdo->prepare('DELETE FROM anuncios WHERE id = :id AND usuario_id = :u');
        $st->execute([':id' => $id, ':u' => $uid]);
        if ($st->rowCount() > 0) {   // limpa o que dependia do anúncio
            if (tabela_existe($pdo, 'reservas')) {   // cancela reservas abertas e avisa os clientes
                $ab = $pdo->prepare("SELECT id, cliente_id, data_servico, hora_inicio FROM reservas WHERE anuncio_id = :id AND status IN ('pendente','aceita')");
                $ab->execute([':id' => $id]);
                foreach ($ab->fetchAll() as $rv) {
                    notificar((int) $rv['cliente_id'], 'compra_venda', 'O prestador removeu o serviço "' . $titulo_removido . '"; sua reserva de ' . date('d/m/Y', strtotime($rv['data_servico'])) . ' foi cancelada.');
                }
                $pdo->prepare("UPDATE reservas SET status = 'cancelada', resposta = 'Anúncio removido pelo prestador' WHERE anuncio_id = :id AND status IN ('pendente','aceita')")->execute([':id' => $id]);
            }
            foreach (['favoritos', 'avaliacoes'] as $t) {
                if (tabela_existe($pdo, $t)) $pdo->prepare("DELETE FROM $t WHERE anuncio_id = :id")->execute([':id' => $id]);
            }
        }
        header('Location: gerenciar-anuncios.php?ok=deletado');
        exit;
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $mensagem = 'Não foi possível excluir o anúncio agora.';
    }
}

/* ---------- Atualizar (POST) ---------- */
$id_edicao = (int) ($_GET['editar'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_anuncio'])) {
    csrf_validar();
    $id_edicao = (int) ($_POST['id_anuncio'] ?? 0);
    $titulo    = trim($_POST['titulo'] ?? '');
    $categoria = trim($_POST['categoria'] ?? '');
    $estado    = strtoupper(trim($_POST['estado'] ?? ''));
    $cidade    = trim($_POST['cidade'] ?? '');
    $descricao = trim($_POST['descricao'] ?? '');
    $preco     = str_replace(',', '.', str_replace('.', '', trim($_POST['preco'] ?? '')));

    $st = $pdo->prepare('SELECT * FROM anuncios WHERE id = :id AND usuario_id = :u');
    $st->execute([':id' => $id_edicao, ':u' => $uid]);
    $atual = $st->fetch();

    if (!$atual) {
        $mensagem = 'Anúncio não encontrado.';
    } elseif (mb_strlen($titulo) < 3 || mb_strlen($titulo) > 150) {
        $mensagem = 'O título deve ter entre 3 e 150 caracteres.';
    } elseif (!is_numeric($preco) || (float) $preco <= 0 || (float) $preco > 99999999) {
        $mensagem = 'Informe um preço válido.';
    } elseif ($categoria === '' || (!in_array($categoria, $categorias, true) && $categoria !== ($atual['categoria'] ?? null))) {
        $mensagem = 'Selecione uma categoria.';
    } elseif ($estado === '' || $cidade === '') {
        $mensagem = 'Selecione o estado e a cidade.';
    } elseif (mb_strlen($descricao) > 2000) {
        $mensagem = 'A descrição pode ter no máximo 2000 caracteres.';
    } else {
        try {
            $campos = ['titulo' => $titulo, 'preco' => $preco, 'localizacao' => $cidade . ' - ' . $estado];
            foreach (['categoria' => $categoria, 'descricao' => $descricao !== '' ? $descricao : null, 'estado' => $estado, 'cidade' => $cidade] as $col => $val) {
                if (coluna_existe($pdo, 'anuncios', $col)) $campos[$col] = $val;
            }
            if (isset($_FILES['imagem']) && $_FILES['imagem']['error'] !== UPLOAD_ERR_NO_FILE) {
                $campos['imagem'] = salvar_upload_imagem($_FILES['imagem'], __DIR__ . '/uploads');
            }
            $set = implode(', ', array_map(fn($c) => "$c = :$c", array_keys($campos)));
            $campos['__id'] = $id_edicao; $campos['__u'] = $uid;
            $sql = "UPDATE anuncios SET $set WHERE id = :__id AND usuario_id = :__u";
            $pdo->prepare($sql)->execute($campos);
            header('Location: gerenciar-anuncios.php?ok=atualizado');
            exit;
        } catch (RuntimeException $ex) {
            $mensagem = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $mensagem = 'Não foi possível salvar as alterações agora.';
        }
    }
}

/* ---------- Dados ---------- */
$st = $pdo->prepare('SELECT * FROM anuncios WHERE usuario_id = :u ORDER BY id DESC');
$st->execute([':u' => $uid]);
$meus = $st->fetchAll();

$editando = null;
foreach ($meus as $m) if ((int) $m['id'] === $id_edicao) $editando = $m;

$est_edit = $cid_edit = '';
if ($editando) {
    $est_edit = strtoupper(trim((string) ($editando['estado'] ?? '')));
    $cid_edit = trim((string) ($editando['cidade'] ?? ''));
    if (($est_edit === '' || $cid_edit === '') && preg_match('/^(.*) - ([A-Za-z]{2})$/u', (string) $editando['localizacao'], $mm)) {
        $cid_edit = $cid_edit ?: trim($mm[1]);
        $est_edit = $est_edit ?: strtoupper($mm[2]);
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') { $est_edit = $estado ?? $est_edit; $cid_edit = $cidade ?? $cid_edit; }
}
$valor_total = array_sum(array_map(fn($a) => (float) $a['preco'], $meus));

$titulo_pagina = 'Gerenciar anúncios';
$pagina_ativa  = 'servicos';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container">
    <div class="topo-pg">
        <div><h1 class="titulo-pg">Gerenciar anúncios</h1><p class="subtitulo-pg" style="margin:0">Edite, organize e acompanhe os serviços publicados no Nexus.</p></div>
        <a class="botao" href="cadastrar_servico.php">+ Novo anúncio</a>
    </div>

    <?php if ($mensagem): ?><div class="<?= $tipo_msg ?>"><?= e($mensagem) ?></div><?php endif; ?>

    <div class="metricas">
        <div class="metrica"><small>Anúncios publicados</small><strong><?= count($meus) ?></strong></div>
        <div class="metrica"><small>Valor somado dos anúncios</small><strong>R$ <?= number_format($valor_total, 2, ',', '.') ?></strong></div>
    </div>

    <div class="gerencia">
        <section>
            <div class="filtros-lista">
                <input type="text" id="busca" placeholder="Pesquisar por título...">
                <select id="ordem" style="max-width:180px">
                    <option value="recente">Mais recentes</option><option value="menor">Menor preço</option>
                    <option value="maior">Maior preço</option><option value="az">A - Z</option>
                </select>
            </div>
            <div id="listaAnuncios">
            <?php if (!$meus): ?>
                <div class="vazio">Você ainda não possui nenhum anúncio.</div>
            <?php else: foreach ($meus as $a): $img = url_imagem($a['imagem']); ?>
                <div class="linha-anuncio<?= $editando && (int) $editando['id'] === (int) $a['id'] ? ' editando' : '' ?>"
                     data-titulo="<?= e(mb_strtolower($a['titulo'])) ?>" data-preco="<?= (float) $a['preco'] ?>" data-id="<?= (int) $a['id'] ?>">
                    <img class="miniatura" src="<?= e($img ?: 'Nexus_logo.png') ?>" data-fallback="Nexus_logo.png" alt="">
                    <div>
                        <strong><?= e($a['titulo']) ?></strong>
                        <small>R$ <?= number_format((float) $a['preco'], 2, ',', '.') ?> · <?= e($a['localizacao']) ?><?= !empty($a['categoria']) ? ' · ' . e($a['categoria']) : '' ?></small>
                    </div>
                    <div class="botoes-linha">
                        <a class="btn-mini" href="detalhe-anuncio.php?id=<?= (int) $a['id'] ?>">Ver</a>
                        <a class="btn-mini" href="gerenciar-anuncios.php?editar=<?= (int) $a['id'] ?>">Editar</a>
                        <form method="POST" style="margin:0" onsubmit="return confirm('Excluir este anúncio permanentemente?')">
                            <?= csrf_campo() ?><button type="submit" name="deletar" value="<?= (int) $a['id'] ?>" class="btn-mini perigo">Excluir</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; endif; ?>
            </div>
        </section>

        <aside class="editor-lateral">
        <?php if ($editando): ?>
            <h3>✏️ Editar anúncio</h3>
            <form method="POST" enctype="multipart/form-data">
                <?= csrf_campo() ?>
                <input type="hidden" name="id_anuncio" value="<?= (int) $editando['id'] ?>">
                <label>Título do serviço</label>
                <input type="text" name="titulo" maxlength="150" value="<?= e($editando['titulo']) ?>" required>
                <div class="dupla">
                    <div><label>Preço (R$)</label><input type="text" id="preco" name="preco" value="<?= e(number_format((float) $editando['preco'], 2, ',', '.')) ?>" required></div>
                    <div><label>Categoria</label>
                        <select name="categoria" required>
                            <?php $cats = $categorias; if (!empty($editando['categoria']) && !in_array($editando['categoria'], $cats, true)) $cats[] = $editando['categoria']; ?>
                            <option value="">Selecione...</option>
                            <?php foreach ($cats as $c): ?><option value="<?= e($c) ?>" <?= ($editando['categoria'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
                        </select></div>
                </div>
                <div class="dupla">
                    <div><label>Estado (UF)</label><select id="estado" name="estado" required><option value="">Selecione...</option></select></div>
                    <div><label>Cidade</label><select id="cidade" name="cidade" required disabled><option value="">Selecione o estado</option></select></div>
                </div>
                <label>Descrição do serviço</label>
                <textarea name="descricao" maxlength="2000" placeholder="Explique os detalhes do serviço..."><?= e($editando['descricao'] ?? '') ?></textarea>
                <label>Imagem do anúncio</label>
                <?php $img_ed = url_imagem($editando['imagem']); ?>
                <img id="previewImagem" class="preview-img" src="<?= e($img_ed ?: 'Nexus_logo.png') ?>" data-fallback="Nexus_logo.png" alt="Imagem atual">
                <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">
                <div class="botoes-linha" style="margin-top:6px">
                    <button class="botao" style="width:auto" type="submit" name="atualizar_anuncio" value="1">Salvar alterações</button>
                    <a class="btn-mini" href="gerenciar-anuncios.php" style="padding:13px 18px">Cancelar</a>
                </div>
            </form>
        <?php else: ?>
            <h3>💡 Editor</h3>
            <p style="color:var(--suave);line-height:1.6;margin:0">Clique em <strong>Editar</strong> em um dos anúncios para alterar título, preço, categoria, localização, descrição e imagem.</p>
        <?php endif; ?>
        </aside>
    </div>
</main>
<script>
const busca = document.getElementById('busca'), ordem = document.getElementById('ordem'), lista = document.getElementById('listaAnuncios');
function organizar() {
    const linhas = [...lista.querySelectorAll('.linha-anuncio')], termo = busca.value.toLowerCase().trim();
    linhas.forEach(l => l.style.display = l.dataset.titulo.includes(termo) ? '' : 'none');
    linhas.filter(l => l.style.display !== 'none').sort((a, b) => {
        if (ordem.value === 'menor') return a.dataset.preco - b.dataset.preco;
        if (ordem.value === 'maior') return b.dataset.preco - a.dataset.preco;
        if (ordem.value === 'az') return a.dataset.titulo.localeCompare(b.dataset.titulo);
        return b.dataset.id - a.dataset.id;
    }).forEach(l => lista.appendChild(l));
}
busca.addEventListener('input', organizar); ordem.addEventListener('change', organizar);
document.getElementById('imagem')?.addEventListener('change', function () {
    if (this.files[0]) document.getElementById('previewImagem').src = URL.createObjectURL(this.files[0]);
});
</script>
<?php if ($editando): ?><?= js_mascara_preco() ?><?= js_estado_cidade($est_edit, $cid_edit) ?><?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>
