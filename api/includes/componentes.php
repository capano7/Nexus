<?php
// Peças reutilizadas em várias páginas (página inicial, perfil público...).
require_once __DIR__ . '/seguranca.php';

function caminho_foto(?string $foto): string
{
    $foto = trim((string) $foto);
    if ($foto === '') return 'Nexus_logo.png';
    if (preg_match('#^(https?://|/|uploads/)#', $foto)) return $foto;
    return 'uploads/perfis/' . $foto;
}

/* Caminho da imagem de um anúncio. Aceita "foto.jpg", "uploads/foto.jpg" ou uma URL completa. */
function url_imagem(?string $img, string $pasta = 'uploads/'): string
{
    $img = trim((string) $img);
    if ($img === '') return '';
    if (preg_match('#^(https?://|/)#', $img)) return $img;
    if (strpos($img, 'uploads/') === 0) return implode('/', array_map('rawurlencode', explode('/', $img)));
    return $pasta . rawurlencode($img);
}

/* Cria uma notificação (não derruba a página se falhar). Não repete uma notificação idêntica ainda não lida. */
function notificar(int $usuario_id, string $tipo, string $texto): void
{
    try {
        $pdo = pdo();
        $col = coluna_existe($pdo, 'notificacoes_nexus', 'mensagem') ? 'mensagem' : 'texto_alerta';
        $texto = mb_substr($texto, 0, 250);
        $dup = $pdo->prepare("SELECT 1 FROM notificacoes_nexus WHERE usuario_id = :u AND lida = 0 AND $col = :m LIMIT 1");
        $dup->execute([':u' => $usuario_id, ':m' => $texto]);
        if ($dup->fetch()) return;
        $pdo->prepare("INSERT INTO notificacoes_nexus (usuario_id, tipo, $col, lida) VALUES (:u, :t, :m, 0)")
            ->execute([':u' => $usuario_id, ':t' => $tipo, ':m' => $texto]);
    } catch (PDOException $ex) {
        error_log('notificar: ' . $ex->getMessage());
    }
}

/* Trecho de SQL que traz a nota média dos anúncios (vazio se a tabela de avaliações ainda não existe) */
function sql_notas(PDO $pdo): string
{
    if (!tabela_existe($pdo, 'avaliacoes')) return '';
    return ', (SELECT ROUND(AVG(v.nota), 1) FROM avaliacoes v WHERE v.anuncio_id = a.id) AS media_nota,'
         . ' (SELECT COUNT(*) FROM avaliacoes v WHERE v.anuncio_id = a.id) AS qtd_aval';
}

function estrelas(float $nota): string
{
    $cheias = max(0, min(5, (int) round($nota)));
    return '<span class="estrelas" aria-label="' . number_format($nota, 1, ',', '.') . ' de 5">' . str_repeat('★', $cheias) . str_repeat('☆', 5 - $cheias) . '</span>';
}

function categorias_nexus(): array   // categoria => ícone
{
    return ['Elétrica' => '⚡', 'Hidráulica' => '🚰', 'Limpeza' => '🧹', 'Construção e Reforma' => '🏗️', 'Tecnologia' => '💻',
        'Automotivo' => '🚗', 'Aulas e Cursos' => '🎓', 'Beleza e Estética' => '💅', 'Transporte e Mudanças' => '🚚',
        'Jardinagem' => '🌿', 'Cuidados com Animais' => '🐾', 'Manutenção' => '🔧', 'Outros' => '✨'];
}

function ids_favoritos(int $uid): array   // ids dos anúncios favoritados pelo usuário
{
    try {
        $st = pdo()->prepare('SELECT anuncio_id FROM favoritos WHERE usuario_id = :u');
        $st->execute([':u' => $uid]);
        return array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    } catch (PDOException $ex) {
        return [];   // tabela ainda não criada
    }
}

function card_anuncio(array $a, array $favoritos = []): string
{
    $h  = '<article class="card"><div class="foto">';
    if (!empty($_SESSION['id_usuario'])) {
        $ativo = in_array((int) $a['id'], $favoritos, true);
        $h .= '<button type="button" class="fav' . ($ativo ? ' ativo' : '') . '" data-id="' . (int) $a['id']
            . '" aria-label="Favoritar" title="Favoritar">&#9829;</button>';
    }
    if (!empty($a['imagem'])) {
        $h .= '<img src="' . e(url_imagem($a['imagem'])) . '" alt="" loading="lazy">';
    }
    if (!empty($a['categoria'])) {
        $h .= '<span class="tag">' . e($a['categoria']) . '</span>';
    }
    $h .= '</div><div class="card-corpo">';
    $h .= '<div class="preco"><small>R$</small>' . number_format((float) $a['preco'], 2, ',', '.') . '</div>';
    $h .= '<h3><a href="detalhe-anuncio.php?id=' . (int) $a['id'] . '">' . e($a['titulo']) . '</a></h3>';
    if (!empty($a['qtd_aval'])) {
        $h .= '<div class="nota">' . estrelas((float) $a['media_nota']) . ' <b>' . number_format((float) $a['media_nota'], 1, ',', '.') . '</b> <small>(' . (int) $a['qtd_aval'] . ')</small></div>';
    }
    $h .= '<div class="meta"><svg><use href="#i-pin"/></svg>' . e($a['localizacao']) . '</div>';
    if (!empty($a['prestador'])) {
        $h .= '<div class="por">Por <a href="prestador.php?id=' . (int) $a['usuario_id'] . '">' . e($a['prestador']) . '</a>'
            . ' · ' . e(date('d/m/Y', strtotime($a['data_postagem'] ?? 'now'))) . '</div>';
    }
    return $h . '</div></article>';
}

/* Script dos campos Estado/Cidade (usa estados-cidades.json). Os selects precisam ter id="estado" e id="cidade". */
function js_estado_cidade(string $estado = '', string $cidade = ''): string
{
    $e = json_encode($estado, JSON_UNESCAPED_UNICODE);
    $c = json_encode($cidade, JSON_UNESCAPED_UNICODE);
    return <<<HTML
<script>
(async () => {
    const est = document.getElementById('estado'), cid = document.getElementById('cidade');
    if (!est || !cid) return;
    try {
        const dados = await (await fetch('estados-cidades.json')).json();
        const estados = (Array.isArray(dados) ? dados : dados.estados) || [];
        estados.forEach(x => est.add(new Option(x.nome + ' (' + x.sigla + ')', x.sigla)));
        const cidades = (sigla, sel) => {
            cid.length = 1;
            const x = estados.find(i => i.sigla === sigla);
            if (!x) { cid.disabled = true; return; }
            x.cidades.map(n => typeof n === 'string' ? n : n.nome).sort((a, b) => a.localeCompare(b, 'pt-BR')).forEach(n => cid.add(new Option(n, n)));
            cid.disabled = false; if (sel) cid.value = sel;
        };
        est.value = $e; cidades($e, $c);
        est.addEventListener('change', () => cidades(est.value, ''));
    } catch (erro) { console.error(erro); est.options[0].textContent = 'Erro ao carregar estados'; }
})();
</script>
HTML;
}

function js_mascara_preco(string $id = 'preco'): string
{
    return <<<HTML
<script>
document.getElementById('$id')?.addEventListener('input', function (e) {
    let v = e.target.value.replace(/\D/g, '');
    v = (v / 100).toFixed(2).replace('.', ',').replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
    e.target.value = v;
});
</script>
HTML;
}
