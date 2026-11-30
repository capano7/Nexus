<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$favs = ids_favoritos($uid);

/* ---------- Funções de apoio ---------- */
function lista_anuncios(PDO $pdo, string $ordem, int $limite): array   // $ordem e $limite vêm do código, nunca do usuário
{
    return $pdo->query("SELECT a.id, a.preco, a.titulo, a.categoria, a.localizacao, a.data_postagem, a.imagem, a.usuario_id, u.usuario AS prestador" . sql_notas($pdo) . "
                        FROM anuncios a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE 1=1" . sql_somente_ativos($pdo) . " ORDER BY $ordem LIMIT $limite")->fetchAll();
}

$icones = ['Elétrica' => '⚡', 'Hidráulica' => '🚰', 'Limpeza' => '🧹', 'Construção e Reforma' => '🏗️', 'Tecnologia' => '💻',
    'Automotivo' => '🚗', 'Aulas e Cursos' => '🎓', 'Beleza e Estética' => '💅', 'Transporte e Mudanças' => '🚚',
    'Jardinagem' => '🌿', 'Cuidados com Animais' => '🐾', 'Manutenção' => '🔧', 'Outros' => '✨', 'Saúde e Bem-estar' => '🩺',
    'Eventos' => '🎉', 'Alimentação' => '🍰', 'Comunicação e Marketing' => '📣', 'Serviços Profissionais' => '💼',
    'Segurança' => '🛡️', 'Casa e Manutenção' => '🏠', 'Cuidados Pessoais' => '🤝'];

/* ---------- Filtros da URL ---------- */
$por_pagina = 12;
$pagina     = max(1, (int) ($_GET['pagina'] ?? 1));
$txt        = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$busca      = $txt('pesquisa');
$cat_filtro = $txt('categoria');
$estado     = strtoupper($txt('estado'));
$cidade     = $txt('cidade');
$ordenar    = $txt('ordenar') ?: 'recentes';
$pmin       = is_numeric($_GET['preco_min'] ?? '') ? (float) $_GET['preco_min'] : null;
$pmax       = is_numeric($_GET['preco_max'] ?? '') ? (float) $_GET['preco_max'] : null;

$ordens = ['recentes' => 'a.id DESC', 'antigos' => 'a.id ASC', 'menor_preco' => 'a.preco ASC',
           'maior_preco' => 'a.preco DESC', 'az' => 'a.titulo ASC', 'za' => 'a.titulo DESC'];
if (!isset($ordens[$ordenar])) $ordenar = 'recentes';

$modo_busca = (bool) array_filter($_GET, fn($v) => is_string($v) && trim($v) !== '');
$categorias = array_keys($icones);
$anuncios = $recentes = $baratos = $destaques = [];
$total = 0;
$erro_busca = '';

try {
    $pdo = pdo();
    $extras = $pdo->query("SELECT DISTINCT categoria FROM anuncios WHERE categoria IS NOT NULL AND categoria <> ''")->fetchAll(PDO::FETCH_COLUMN);
    $categorias = array_values(array_unique(array_merge($categorias, $extras)));
    if (!in_array($cat_filtro, $categorias, true)) $cat_filtro = '';

    $where = []; $params = [];
    if ($busca !== '')      { $where[] = 'a.titulo LIKE :busca';       $params[':busca']     = "%$busca%"; }
    if ($cat_filtro !== '') { $where[] = 'a.categoria = :categoria';   $params[':categoria'] = $cat_filtro; }
    if ($estado !== '')     { $where[] = 'a.localizacao LIKE :estado'; $params[':estado']    = '% - ' . $estado; }
    if ($cidade !== '')     { $where[] = 'a.localizacao LIKE :cidade'; $params[':cidade']    = $cidade . ' - %'; }
    if ($pmin !== null)     { $where[] = 'a.preco >= :pmin';           $params[':pmin']      = (string) $pmin; }
    if ($pmax !== null)     { $where[] = 'a.preco <= :pmax';           $params[':pmax']      = (string) $pmax; }
    $ativos = sql_somente_ativos($pdo, 'a');   // esconde anúncios de contas suspensas
    $where_sql = $where ? ' WHERE ' . implode(' AND ', $where) . $ativos : ($ativos ? ' WHERE 1=1' . $ativos : '');

    $st = $pdo->prepare("SELECT COUNT(*) FROM anuncios a $where_sql");
    $st->execute($params);
    $total = (int) $st->fetchColumn();

    $st = $pdo->prepare("SELECT a.id, a.preco, a.titulo, a.categoria, a.localizacao, a.data_postagem, a.imagem, a.usuario_id, u.usuario AS prestador" . sql_notas($pdo) . "
                         FROM anuncios a LEFT JOIN usuarios u ON u.id = a.usuario_id
                         $where_sql ORDER BY {$ordens[$ordenar]} LIMIT :limite OFFSET :inicio");
    foreach ($params as $k => $v) $st->bindValue($k, $v, PDO::PARAM_STR);
    $st->bindValue(':limite', $por_pagina, PDO::PARAM_INT);
    $st->bindValue(':inicio', ($pagina - 1) * $por_pagina, PDO::PARAM_INT);
    $st->execute();
    $anuncios = $st->fetchAll();

    if (!$modo_busca) {   // página inicial "vitrine"
        $recentes  = lista_anuncios($pdo, 'a.id DESC', 10);
        $baratos   = lista_anuncios($pdo, 'a.preco ASC', 10);
        $destaques = $pdo->query("SELECT a.id, a.titulo, a.preco, a.localizacao, a.imagem, a.categoria FROM anuncios a
                                  WHERE a.imagem IS NOT NULL AND a.imagem <> ''" . sql_somente_ativos($pdo) . " ORDER BY RAND() LIMIT 3")->fetchAll();
    }
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erro_busca = 'Não foi possível carregar os anúncios agora. Tente novamente em instantes.';
    $modo_busca = $modo_busca ?? true;
}

$total_paginas = max(1, (int) ceil($total / $por_pagina));
$atual = ['pesquisa' => $busca, 'categoria' => $cat_filtro, 'estado' => $estado, 'cidade' => $cidade,
          'preco_min' => $pmin, 'preco_max' => $pmax, 'ordenar' => $ordenar === 'recentes' ? '' : $ordenar];
$url = fn(array $m = []) => '?' . http_build_query(array_filter(array_merge($atual, $m), fn($v) => $v !== '' && $v !== null), '', '&');

$titulo_pagina = $modo_busca ? 'Resultados' : 'Início';
$pagina_ativa  = 'inicio';
require __DIR__ . '/includes/cabecalho.php';

$anunciante = ($menu_usuario['perfil'] ?? '') === 'anunciante';
$slides = [
    ['tipo' => 'imagem', 'img' => 'Banner.png', 'link' => '#categorias'],
    ['tipo' => 'marca', 'rotulo' => 'Nexus', 'titulo' => 'Encontre o profissional certo, perto de você',
     'texto' => 'De reparos a aulas particulares: compare, converse e contrate em um só lugar.',
     'botao' => 'Ver categorias', 'link' => '#categorias'],
    ['tipo' => 'marca', 'rotulo' => $anunciante ? 'Para prestadores' : 'Chat direto',
     'titulo' => $anunciante ? 'Divulgue seu serviço para todo o Brasil' : 'Converse direto com quem presta o serviço',
     'texto' => $anunciante ? 'Publique seu anúncio com foto, preço e localização em poucos cliques.' : 'Tire dúvidas e combine os detalhes pelo chat do Nexus.',
     'botao' => $anunciante ? 'Anunciar agora' : 'Abrir mensagens', 'link' => $anunciante ? 'cadastrar_servico.php' : 'chat.php'],
];
foreach ($destaques as $d) {
    $slides[] = ['tipo' => 'anuncio', 'rotulo' => 'Em destaque · ' . ($d['categoria'] ?: 'Serviço'), 'titulo' => $d['titulo'],
                 'preco' => 'R$ ' . number_format((float) $d['preco'], 2, ',', '.'), 'texto' => $d['localizacao'],
                 'botao' => 'Ver serviço', 'link' => 'detalhe-anuncio.php?id=' . (int) $d['id'],
                 'img' => url_imagem($d['imagem'])];
}
?>
<?php if (!$modo_busca): ?>
<!-- ================= PÁGINA INICIAL (VITRINE) ================= -->
<section class="carrossel" id="carrossel" aria-label="Destaques">
    <?php foreach ($slides as $i => $s): ?>
        <a class="slide slide-<?= $s['tipo'] ?><?= $i === 0 ? ' ativo' : '' ?>" href="<?= e($s['link']) ?>"
           <?php if (!empty($s['img'])): ?>style="background-image:url('<?= e($s['img']) ?>'),linear-gradient(120deg,#2b0a0a,#0b0b0b)"<?php endif; ?>>
            <?php if ($s['tipo'] !== 'imagem'): ?>
            <div class="slide-texto">
                <span class="rotulo"><?= e($s['rotulo']) ?></span>
                <h2><?= e($s['titulo']) ?></h2>
                <?php if (!empty($s['preco'])): ?><span class="grande"><?= e($s['preco']) ?></span><?php endif; ?>
                <p><?= e($s['texto']) ?></p>
                <span class="btn-slide"><?= e($s['botao']) ?> →</span>
            </div>
            <?php endif; ?>
            <?php if ($s['tipo'] === 'marca'): ?><img class="slide-logo" src="Nexus_logo.png" alt=""><?php endif; ?>
        </a>
    <?php endforeach; ?>
    <button class="seta esq" id="slidePrev" aria-label="Anterior">‹</button>
    <button class="seta dir" id="slideNext" aria-label="Próximo">›</button>
    <div class="pontos" id="pontos"><?php foreach ($slides as $i => $s): ?><button class="<?= $i === 0 ? 'ativo' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?></div>
</section>

<main class="container" style="padding-top:0">
    <div class="beneficios">
        <div class="beneficio"><span class="ico">💬</span><div><strong>Converse pelo chat</strong><small>Combine tudo direto com o profissional</small></div></div>
        <div class="beneficio"><span class="ico">📍</span><div><strong>Serviços em todo o Brasil</strong><small>Filtre por estado e cidade</small></div></div>
        <div class="beneficio"><span class="ico">📢</span><div><strong>Anuncie seu serviço</strong><small>Mostre seu trabalho para novos clientes</small></div></div>
    </div>

    <div class="secao-topo" id="categorias"><h2>Navegue por categoria</h2></div>
    <div class="cat-grid">
        <?php foreach ($categorias as $c): ?>
            <a class="cat-item" href="<?= e($url(['categoria' => $c])) ?>"><span class="ico"><?= $icones[$c] ?? '🏷️' ?></span><?= e($c) ?></a>
        <?php endforeach; ?>
    </div>

    <?php foreach ([['Mais recentes', $recentes, 'recentes'], ['Melhores preços', $baratos, 'menor_preco']] as [$titulo, $lista, $ord]): if (!$lista) continue; ?>
    <div class="secao-topo"><h2><?= e($titulo) ?></h2><a href="?ordenar=<?= $ord ?>&amp;pagina=1">Ver todos →</a></div>
    <div class="fileira">
        <button class="seta esq" data-rolar="-1" aria-label="Anterior">‹</button>
        <div class="trilho"><?php foreach ($lista as $a) echo card_anuncio($a, $favs); ?></div>
        <button class="seta dir" data-rolar="1" aria-label="Próximo">›</button>
    </div>
    <?php endforeach; ?>

    <div class="secao-topo"><h2>Todos os serviços</h2><span style="color:var(--suave);font-size:14px"><?= number_format($total, 0, ',', '.') ?> anúncios</span></div>
</main>
<?php endif; ?>

<!-- ================= LISTAGEM + FILTROS ================= -->
<div class="container" style="<?= !$modo_busca ? 'padding-top:0' : '' ?>">
    <?php if ($modo_busca): ?>
        <div class="chips">
            <a class="chip <?= $cat_filtro === '' ? 'ativo' : '' ?>" href="<?= e($url(['categoria' => ''])) ?>">Todas</a>
            <?php foreach ($categorias as $c): ?>
                <a class="chip <?= $cat_filtro === $c ? 'ativo' : '' ?>" href="<?= e($url(['categoria' => $c])) ?>"><?= e(($icones[$c] ?? '🏷️') . ' ' . $c) ?></a>
            <?php endforeach; ?>
        </div>
        <h2 style="margin:4px 0 6px"><?= $busca !== '' ? 'Resultados para “' . e($busca) . '”' : ($cat_filtro !== '' ? e($cat_filtro) : 'Todos os serviços') ?></h2>
        <p class="resultado"><?= number_format($total, 0, ',', '.') ?> serviço(s) encontrado(s)</p>
    <?php endif; ?>

    <?php if ($erro_busca): ?><div class="alerta"><?= e($erro_busca) ?></div><?php endif; ?>

    <form class="filtros-barra" method="GET" action="massante.php">
        <input type="hidden" name="pesquisa" value="<?= e($busca) ?>">
        <input type="hidden" name="categoria" value="<?= e($cat_filtro) ?>">
        <select name="ordenar" aria-label="Ordenar por">
            <?php foreach (['recentes' => 'Mais recentes', 'antigos' => 'Mais antigos', 'menor_preco' => 'Menor preço', 'maior_preco' => 'Maior preço', 'az' => 'A - Z', 'za' => 'Z - A'] as $v => $t): ?>
                <option value="<?= $v ?>" <?= $ordenar === $v ? 'selected' : '' ?>><?= $t ?></option>
            <?php endforeach; ?>
        </select>
        <select id="estado" name="estado" aria-label="Estado"><option value="">Todos os estados</option></select>
        <select id="cidade" name="cidade" aria-label="Cidade" disabled><option value="">Todas as cidades</option></select>
        <input type="number" name="preco_min" min="0" step="0.01" placeholder="Preço mín." value="<?= $pmin !== null ? e($pmin) : '' ?>">
        <input type="number" name="preco_max" min="0" step="0.01" placeholder="Preço máx." value="<?= $pmax !== null ? e($pmax) : '' ?>">
        <button type="submit" class="botao">Filtrar</button>
        <?php if ($modo_busca): ?><a class="link-simples" href="massante.php">Limpar tudo</a><?php endif; ?>
    </form>

    <?php if (!$anuncios): ?>
        <div class="vazio"><h2>Nenhum anúncio encontrado</h2><p>Tente outra palavra, categoria ou localização.</p></div>
    <?php else: ?>
        <div class="grade"><?php foreach ($anuncios as $a) echo card_anuncio($a, $favs); ?></div>
        <?php if ($total_paginas > 1): ?>
        <nav class="paginacao" aria-label="Paginação">
            <?php if ($pagina > 1): ?><a href="<?= e($url(['pagina' => $pagina - 1])) ?>">‹ Anterior</a><?php endif; ?>
            <?php
            $ultimo = 0;
            for ($i = 1; $i <= $total_paginas; $i++) {
                if ($i !== 1 && $i !== $total_paginas && abs($i - $pagina) > 2) continue;
                if ($ultimo && $i - $ultimo > 1) echo '<span>…</span>';
                echo $i === $pagina ? '<span class="atual">' . $i . '</span>' : '<a href="' . e($url(['pagina' => $i])) . '">' . $i . '</a>';
                $ultimo = $i;
            }
            ?>
            <?php if ($pagina < $total_paginas): ?><a href="<?= e($url(['pagina' => $pagina + 1])) ?>">Próxima ›</a><?php endif; ?>
        </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
/* imagem quebrada: mostra só o fundo do card */
document.addEventListener('error', e => { if (e.target.tagName === 'IMG' && e.target.closest('.foto')) e.target.style.display = 'none'; }, true);

/* carrossel de banners */
(() => {
    const box = document.getElementById('carrossel'); if (!box) return;
    const slides = [...box.querySelectorAll('.slide')], pontos = [...box.querySelectorAll('#pontos button')];
    let i = 0, timer;
    const ir = n => { i = (n + slides.length) % slides.length;
        slides.forEach((s, k) => s.classList.toggle('ativo', k === i)); pontos.forEach((p, k) => p.classList.toggle('ativo', k === i)); };
    const iniciar = () => { clearInterval(timer); timer = setInterval(() => ir(i + 1), 5500); };
    document.getElementById('slidePrev').onclick = () => { ir(i - 1); iniciar(); };
    document.getElementById('slideNext').onclick = () => { ir(i + 1); iniciar(); };
    pontos.forEach((p, k) => p.onclick = () => { ir(k); iniciar(); });
    box.addEventListener('mouseenter', () => clearInterval(timer)); box.addEventListener('mouseleave', iniciar);
    let x0 = null;
    box.addEventListener('touchstart', e => x0 = e.touches[0].clientX, {passive: true});
    box.addEventListener('touchend', e => { if (x0 === null) return; const dx = e.changedTouches[0].clientX - x0;
        if (Math.abs(dx) > 40) { ir(i + (dx < 0 ? 1 : -1)); iniciar(); } x0 = null; });
    iniciar();
})();

/* setas das fileiras de anúncios */
document.querySelectorAll('.fileira').forEach(f => {
    const trilho = f.querySelector('.trilho');
    f.querySelectorAll('[data-rolar]').forEach(b => b.onclick = () => trilho.scrollBy({left: b.dataset.rolar * trilho.clientWidth * 0.85}));
});

/* estado e cidade (estados-cidades.json) */
(async () => {
    const est = document.getElementById('estado'), cid = document.getElementById('cidade');
    const selE = <?= json_encode($estado, JSON_UNESCAPED_UNICODE) ?>, selC = <?= json_encode($cidade, JSON_UNESCAPED_UNICODE) ?>;
    try {
        const dados = await (await fetch('estados-cidades.json')).json();
        const estados = (Array.isArray(dados) ? dados : dados.estados) || [];
        estados.forEach(e => est.add(new Option(`${e.nome} (${e.sigla})`, e.sigla)));
        est.value = selE;
        const atual = estados.find(e => e.sigla === selE);
        if (atual) {
            atual.cidades.map(c => typeof c === 'string' ? c : c.nome)
                .sort((a, b) => a.localeCompare(b, 'pt-BR')).forEach(n => cid.add(new Option(n, n)));
            cid.value = selC; cid.disabled = false;
        }
    } catch (erro) { console.error(erro); est.options[0].textContent = 'Indisponível'; }
    est.addEventListener('change', () => { cid.value = ''; cid.disabled = true; est.form.submit(); });
    cid.addEventListener('change', () => cid.form.submit());
})();
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
