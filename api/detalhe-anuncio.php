<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
require_once __DIR__ . '/includes/agenda.php';

$id_anuncio = (int) ($_GET['id'] ?? 0);
if ($id_anuncio <= 0) { header('Location: massante.php'); exit; }

$uid  = (int) ($_SESSION['id_usuario'] ?? 0);
$pdo  = pdo();
$erro = '';
$anuncio = null;

try {
    $st = $pdo->prepare('SELECT a.id, a.titulo, a.preco, a.localizacao, a.data_postagem, a.imagem, a.descricao, a.categoria, a.usuario_id,
                                u.usuario AS nome_prestador, u.foto_perfil AS foto_prestador
                         FROM anuncios a LEFT JOIN usuarios u ON u.id = a.usuario_id WHERE a.id = :id LIMIT 1');
    $st->execute([':id' => $id_anuncio]);
    $anuncio = $st->fetch() ?: null;
    if ($anuncio && conta_info((int) $anuncio['usuario_id'])['status_conta'] !== 'ativa' && !eh_admin($uid)) $anuncio = null;   // conta suspensa
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erro = 'Não foi possível carregar este anúncio agora.';
}

$tem_aval  = tabela_existe($pdo, 'avaliacoes');
$eh_dono   = $anuncio && $uid > 0 && $uid === (int) $anuncio['usuario_id'];
$ancora    = 'detalhe-anuncio.php?id=' . $id_anuncio;

/* ---------- Ações (POST) ---------- */
if ($anuncio && $_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $id_prestador = (int) $anuncio['usuario_id'];

    // Conversar com o prestador
    if (isset($_POST['iniciar_chat'])) {
        if ($uid <= 0) { header('Location: index.php'); exit; }
        if ($eh_dono)  { header('Location: ' . $ancora . '&erro=proprio'); exit; }
        try {
            $st = $pdo->prepare("SELECT id FROM chat_conversas WHERE tipo = 'privado'
                                 AND ((remetente_id = :a AND destinatario_id = :b) OR (remetente_id = :b AND destinatario_id = :a)) LIMIT 1");
            $st->execute([':a' => $uid, ':b' => $id_prestador]);
            $id_conversa = (int) $st->fetchColumn();
            if (!$id_conversa) {
                $pdo->prepare("INSERT INTO chat_conversas (remetente_id, destinatario_id, tipo) VALUES (:a, :b, 'privado')")
                    ->execute([':a' => $uid, ':b' => $id_prestador]);
                $id_conversa = (int) $pdo->lastInsertId();
            }
            header('Location: chat.php?conversa=' . $id_conversa);
            exit;
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $erro = 'Não foi possível abrir a conversa agora.';
        }
    }

    // Avaliar o serviço
    if (isset($_POST['avaliar']) && $tem_aval) {
        $nota = (int) ($_POST['nota'] ?? 0);
        $comentario = mb_substr(trim($_POST['comentario'] ?? ''), 0, 500);
        if ($uid <= 0) { header('Location: index.php'); exit; }
        if ($eh_dono) {
            $erro = 'Você não pode avaliar o seu próprio serviço.';
        } elseif (!contratou_servico($pdo, $uid, $id_anuncio)) {
            $erro = 'Só quem contratou este serviço e teve a conclusão confirmada pelos dois lados pode avaliar.';
        } elseif ($nota < 1 || $nota > 5) {
            $erro = 'Escolha uma nota de 1 a 5 estrelas.';
        } else {
            try {
                $pdo->prepare('INSERT INTO avaliacoes (anuncio_id, avaliador_id, nota, comentario) VALUES (:a, :u, :n, :c)
                               ON DUPLICATE KEY UPDATE nota = VALUES(nota), comentario = VALUES(comentario), criado_em = CURRENT_TIMESTAMP')
                    ->execute([':a' => $id_anuncio, ':u' => $uid, ':n' => $nota, ':c' => $comentario !== '' ? $comentario : null]);
                $quem = $_SESSION['usuario_logado'] ?? 'Alguém';
                notificar($id_prestador, 'sistema', $quem . ' avaliou o seu serviço "' . $anuncio['titulo'] . '" com ' . $nota . ' estrela(s).');
                header('Location: ' . $ancora . '&aval=ok#avaliacoes');
                exit;
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $erro = 'Não foi possível salvar a avaliação.';
            }
        }
    }

    // Remover a própria avaliação
    if (isset($_POST['remover_avaliacao']) && $tem_aval && $uid > 0) {
        try {
            $pdo->prepare('DELETE FROM avaliacoes WHERE anuncio_id = :a AND avaliador_id = :u')->execute([':a' => $id_anuncio, ':u' => $uid]);
            header('Location: ' . $ancora . '&aval=removida#avaliacoes');
            exit;
        } catch (PDOException $ex) { error_log($ex->getMessage()); }
    }
}

/* ---------- Dados extras ---------- */
$avaliacoes = []; $media = 0.0; $qtd = 0; $minha = null;
$media_prest = 0.0; $qtd_prest = 0; $total_anuncios_prest = 0; $relacionados = [];
$favs = $uid > 0 ? ids_favoritos($uid) : [];
$pode_avaliar = $anuncio && $uid > 0 && !$eh_dono && contratou_servico($pdo, $uid, $id_anuncio);
$agenda_ok = agenda_disponivel($pdo);
$slots = [];
if ($anuncio && $agenda_ok && !$eh_dono) {
    try { $slots = slots_livres($pdo, (int) $anuncio['usuario_id'], 21); } catch (PDOException $ex) { error_log($ex->getMessage()); }
}
$msgs_reserva = ['erro-horario' => 'Esse horário acabou de ser reservado por outra pessoa. Escolha outro.', 'erro-limite' => 'Você já tem 10 solicitações aguardando resposta. Aguarde o retorno dos prestadores.',
    'erro-dados' => 'Escolha um dia e um horário válidos.', 'erro-proprio' => 'Você não pode reservar o seu próprio serviço.',
    'erro-indisponivel' => 'O sistema de reservas ainda não está ativo.', 'erro-sistema' => 'Não foi possível enviar sua solicitação agora. Tente novamente.'];

if ($anuncio) {
    try {
        if ($tem_aval) {
            $st = $pdo->prepare('SELECT v.avaliador_id, v.nota, v.comentario, v.criado_em, u.usuario
                                 FROM avaliacoes v LEFT JOIN usuarios u ON u.id = v.avaliador_id
                                 WHERE v.anuncio_id = :id ORDER BY v.id DESC LIMIT 30');
            $st->execute([':id' => $id_anuncio]);
            $avaliacoes = $st->fetchAll();
            $qtd = count($avaliacoes);
            $media = $qtd ? array_sum(array_column($avaliacoes, 'nota')) / $qtd : 0;
            foreach ($avaliacoes as $v) if ($uid > 0 && (int) $v['avaliador_id'] === $uid) $minha = $v;

            $st = $pdo->prepare('SELECT ROUND(AVG(v.nota), 1), COUNT(*) FROM avaliacoes v JOIN anuncios a ON a.id = v.anuncio_id WHERE a.usuario_id = :p');
            $st->execute([':p' => $anuncio['usuario_id']]);
            [$media_prest, $qtd_prest] = $st->fetch(PDO::FETCH_NUM);
        }
        $st = $pdo->prepare('SELECT COUNT(*) FROM anuncios WHERE usuario_id = :p');
        $st->execute([':p' => $anuncio['usuario_id']]);
        $total_anuncios_prest = (int) $st->fetchColumn();

        if (!empty($anuncio['categoria'])) {
            $st = $pdo->prepare('SELECT a.id, a.preco, a.titulo, a.categoria, a.localizacao, a.imagem, a.usuario_id, a.data_postagem, u.usuario AS prestador' . sql_notas($pdo) . '
                                 FROM anuncios a LEFT JOIN usuarios u ON u.id = a.usuario_id
                                 WHERE a.categoria = :c AND a.id <> :id' . sql_somente_ativos($pdo) . ' ORDER BY RAND() LIMIT 4');
            $st->execute([':c' => $anuncio['categoria'], ':id' => $id_anuncio]);
            $relacionados = $st->fetchAll();
        }
    } catch (PDOException $ex) { error_log($ex->getMessage()); }
}

$titulo_pagina = $anuncio ? $anuncio['titulo'] : 'Anúncio não encontrado';
if (!$anuncio && !$erro) http_response_code(404);
require __DIR__ . '/includes/cabecalho.php';
$aviso = ($_GET['aval'] ?? '') === 'ok' ? 'Avaliação salva. Obrigado!' : (($_GET['aval'] ?? '') === 'removida' ? 'Avaliação removida.' : '');
?>
<main class="container">
<?php if (!$anuncio): ?>
    <div class="vazio">
        <h2><?= $erro ? e($erro) : 'Anúncio não encontrado' ?></h2>
        <p>Este anúncio pode ter sido removido ou não existe mais.</p>
        <a class="botao" style="width:auto" href="massante.php">Voltar para a vitrine</a>
    </div>
<?php else:
    $foto_anuncio = url_imagem($anuncio['imagem']) ?: 'Nexus_logo.png';
    $data = !empty($anuncio['data_postagem']) ? date('d/m/Y', strtotime($anuncio['data_postagem'])) : 'Recente';
    $favorito = in_array($id_anuncio, $favs, true);
?>
    <div class="migalha"><a href="massante.php">Início</a> /
        <?php if (!empty($anuncio['categoria'])): ?><a href="massante.php?categoria=<?= e(urlencode($anuncio['categoria'])) ?>"><?= e($anuncio['categoria']) ?></a> /<?php endif; ?>
        <?= e($anuncio['titulo']) ?></div>

    <?php if ($aviso): ?><div class="sucesso"><?= e($aviso) ?></div><?php endif; ?>
    <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>
    <?php if (($_GET['erro'] ?? '') === 'proprio'): ?><div class="alerta">Você não pode iniciar uma conversa com você mesmo.</div><?php endif; ?>
    <?php if (isset($msgs_reserva[$_GET['reserva'] ?? ''])): ?><div class="alerta"><?= e($msgs_reserva[$_GET['reserva']]) ?></div><?php endif; ?>

    <section class="detalhe">
        <div class="detalhe-foto"><img src="<?= e($foto_anuncio) ?>" data-fallback="Nexus_logo.png" alt="<?= e($anuncio['titulo']) ?>"></div>

        <div class="detalhe-info">
            <?php if (!empty($anuncio['categoria'])): ?><span class="tag-cat"><?= e($anuncio['categoria']) ?></span><?php endif; ?>
            <h1><?= e($anuncio['titulo']) ?></h1>
            <?php if ($qtd): ?>
                <div class="nota" style="margin:0;font-size:14px"><?= estrelas($media) ?> <b><?= number_format($media, 1, ',', '.') ?></b>
                    <a class="link-simples" href="#avaliacoes">(<?= $qtd ?> avaliação<?= $qtd > 1 ? 'ões' : '' ?>)</a></div>
            <?php endif; ?>
            <div class="preco-grande">R$ <?= number_format((float) $anuncio['preco'], 2, ',', '.') ?><small>por serviço</small></div>

            <div class="info-linha"><svg width="18" height="18"><use href="#i-pin"/></svg><div><strong>Localização</strong><?= e($anuncio['localizacao'] ?: 'Não informada') ?></div></div>
            <div class="info-linha"><span>📅</span><div><strong>Publicado em</strong><?= e($data) ?></div></div>

            <div class="acoes-detalhe">
                <?php if ($eh_dono): ?>
                    <a class="botao secundario" href="gerenciar-anuncios.php?editar=<?= $id_anuncio ?>">Editar meu anúncio</a>
                <?php elseif ($uid > 0): ?>
                    <form method="POST"><?= csrf_campo() ?><button type="submit" name="iniciar_chat" class="botao">💬 Conversar com o prestador</button></form>
                    <button type="button" class="fav inline<?= $favorito ? ' ativo' : '' ?>" data-id="<?= $id_anuncio ?>">&#9829; Favorito</button>
                    <button type="button" class="botao secundario" id="btnCompartilhar">Compartilhar</button>
                <?php else: ?>
                    <a class="botao" href="index.php">🔐 Entre para conversar com o prestador</a>
                    <button type="button" class="botao secundario" id="btnCompartilhar">Compartilhar</button>
                <?php endif; ?>
            </div>
            <?php if ($agenda_ok && $eh_dono): ?>
                <div class="agendar"><h3>📅 Agenda deste serviço</h3><p class="sub" style="margin-bottom:10px">Os clientes escolhem horários livres aqui, direto no seu anúncio.</p>
                    <div class="botoes-linha"><a class="botao secundario" style="width:auto" href="horarios.php">🕒 Meus horários</a><a class="botao secundario" style="width:auto" href="solicitacoes.php">📥 Solicitações</a></div></div>
            <?php elseif ($agenda_ok): ?>
                <div class="agendar" id="agendar">
                    <h3>📅 Agende um horário</h3>
                    <div class="caixa-aviso" style="margin:8px 0">🔒 <b>Dica de segurança:</b> combine tudo pelo chat do Nexus e não faça pagamento antecipado integral.
                        <?php if (!selos_usuario((int) $anuncio['usuario_id'])['documento']): ?><br>⚠️ Este prestador ainda <b>não teve a identidade verificada</b>.<?php endif; ?></div>
                    <?php if ($uid <= 0): ?>
                        <p class="sub"><a class="link-simples" href="index.php">Entre na sua conta</a> para ver os horários disponíveis e solicitar o serviço.</p>
                    <?php elseif (!$slots): ?>
                        <p class="sub">O prestador ainda não tem horários livres nos próximos dias. Converse pelo chat para combinar.</p>
                    <?php else: ?>
                        <p class="sub">Escolha o dia e o horário. O prestador confirma o seu pedido.</p>
                        <div class="dias-scroll" id="diasScroll"></div>
                        <div class="slots" id="slotsGrid"></div>
                        <form method="POST" action="reservar.php" id="formReserva">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="anuncio_id" value="<?= $id_anuncio ?>">
                            <input type="hidden" name="data" id="campoData"><input type="hidden" name="hora" id="campoHora">
                            <div class="resumo-reserva" id="resumoReserva"></div>
                            <textarea name="observacao" maxlength="500" placeholder="Observações para o prestador (endereço, detalhes do serviço...)"></textarea>
                            <button class="botao" type="submit" id="btnReservar" disabled>Solicitar este horário</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="bloco">
        <h2>Sobre este serviço</h2>
        <?php if (trim((string) $anuncio['descricao']) !== ''): ?>
            <div class="descricao-texto"><?= e(trim($anuncio['descricao'])) ?></div>
        <?php else: ?>
            <div class="sem-desc">O prestador ainda não adicionou uma descrição para este serviço.</div>
        <?php endif; ?>
    </section>

    <section class="bloco">
        <h2>Sobre o prestador</h2>
        <div class="prestador-card">
            <div class="quem">
                <img src="<?= e(caminho_foto($anuncio['foto_prestador'])) ?>" data-fallback="Nexus_logo.png" alt="">
                <div>
                    <h3><?= e($anuncio['nome_prestador'] ?? 'Prestador') ?></h3>
                    <small><?= $total_anuncios_prest ?> anúncio(s) no Nexus<?= $qtd_prest ? ' · ' . number_format((float) $media_prest, 1, ',', '.') . ' ★ em ' . (int) $qtd_prest . ' avaliação(ões)' : '' ?></small>
                </div>
            </div>
            <a class="botao secundario" style="width:auto" href="prestador.php?id=<?= (int) $anuncio['usuario_id'] ?>">Ver perfil e outros serviços</a>
        </div>
        <?= selos_html(selos_usuario((int) $anuncio['usuario_id'])) ?>
        <?php if ($uid > 0 && !$eh_dono): ?>
            <p style="margin:14px 0 0;font-size:13px">⚠️ Algo errado? <a class="link-simples" href="denunciar.php?tipo=anuncio&id=<?= $id_anuncio ?>">Denunciar este anúncio</a> ·
                <a class="link-simples" href="denunciar.php?tipo=usuario&id=<?= (int) $anuncio['usuario_id'] ?>">Denunciar este perfil</a></p>
        <?php endif; ?>
    </section>

    <?php if ($tem_aval): ?>
    <section class="bloco" id="avaliacoes">
        <h2>Avaliações</h2>
        <?php if ($qtd): ?>
            <div class="aval-resumo"><span class="grande"><?= number_format($media, 1, ',', '.') ?></span>
                <div><?= estrelas($media) ?><br><small style="color:var(--suave)"><?= $qtd ?> avaliação<?= $qtd > 1 ? 'ões' : '' ?></small></div></div>
            <?php foreach ($avaliacoes as $v): ?>
                <div class="avaliacao">
                    <div class="quem"><strong><?= e($v['usuario'] ?? 'Usuário') ?> <?= estrelas((float) $v['nota']) ?></strong>
                        <small><?= e(date('d/m/Y', strtotime($v['criado_em']))) ?></small></div>
                    <?php if (!empty($v['comentario'])): ?><p><?= e($v['comentario']) ?></p><?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="sem-desc">Este serviço ainda não foi avaliado.</p>
        <?php endif; ?>

        <?php if ($uid > 0 && !$eh_dono && $pode_avaliar): ?>
        <form method="POST" class="form-aval" action="<?= e($ancora) ?>#avaliacoes">
            <?= csrf_campo() ?>
            <h3 style="margin:0 0 10px"><?= $minha ? 'Atualizar minha avaliação' : 'Avaliar este serviço' ?></h3>
            <div class="estrelas-input">
                <?php for ($n = 5; $n >= 1; $n--): ?>
                    <input type="radio" id="nota<?= $n ?>" name="nota" value="<?= $n ?>" <?= $minha && (int) $minha['nota'] === $n ? 'checked' : '' ?>><label for="nota<?= $n ?>" title="<?= $n ?> estrela(s)">★</label>
                <?php endfor; ?>
            </div>
            <textarea name="comentario" maxlength="500" placeholder="Conte como foi a sua experiência (opcional)"><?= e($minha['comentario'] ?? '') ?></textarea>
            <div class="botoes-linha">
                <button type="submit" name="avaliar" value="1" class="botao" style="width:auto"><?= $minha ? 'Atualizar avaliação' : 'Enviar avaliação' ?></button>
                <?php if ($minha): ?><button type="submit" name="remover_avaliacao" value="1" class="btn-mini perigo" onclick="return confirm('Remover sua avaliação?')">Remover</button><?php endif; ?>
            </div>
        </form>
        <?php elseif ($uid > 0 && !$eh_dono): ?>
            <div class="caixa-aviso">⭐ Só quem <b>contratou</b> este serviço e teve a conclusão <b>confirmada pelos dois lados</b> pode avaliar. Assim as notas são sempre de clientes reais.</div>
        <?php elseif ($uid <= 0): ?>
            <p style="margin-top:16px"><a class="link-simples" href="index.php">Entre na sua conta</a> para avaliar este serviço.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>

    <?php if ($relacionados): ?>
        <div class="secao-topo"><h2>Mais em <?= e($anuncio['categoria']) ?></h2><a href="massante.php?categoria=<?= e(urlencode($anuncio['categoria'])) ?>">Ver todos →</a></div>
        <div class="grade"><?php foreach ($relacionados as $r) echo card_anuncio($r, $favs); ?></div>
    <?php endif; ?>
<?php endif; ?>
</main>
<?php if ($slots): ?>
<script>
(function () {
    const dados = <?= json_encode($slots, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const dias = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'], meses = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    const box = document.getElementById('diasScroll'), grid = document.getElementById('slotsGrid'), resumo = document.getElementById('resumoReserva'), btn = document.getElementById('btnReservar');
    let dataSel = null, horaSel = null;
    function atualizar() {
        document.getElementById('campoData').value = dataSel || ''; document.getElementById('campoHora').value = horaSel ? horaSel.inicio : '';
        btn.disabled = !(dataSel && horaSel);
        if (dataSel && horaSel) {
            const dt = new Date(dataSel + 'T12:00:00');
            resumo.style.display = 'block';
            resumo.textContent = '📌 ' + dt.toLocaleDateString('pt-BR', {weekday: 'long', day: '2-digit', month: 'long'}) + ' · ' + horaSel.inicio + ' às ' + horaSel.fim;
        } else { resumo.style.display = 'none'; }
    }
    function escolherDia(d, b) {
        dataSel = d; horaSel = null;
        box.querySelectorAll('.dia-chip').forEach(x => x.classList.remove('ativo')); b.classList.add('ativo');
        grid.innerHTML = '';
        dados[d].forEach(s => {
            const x = document.createElement('button'); x.type = 'button'; x.className = 'slot-btn'; x.textContent = s.inicio + ' – ' + s.fim;
            x.onclick = () => { horaSel = s; grid.querySelectorAll('.slot-btn').forEach(y => y.classList.remove('ativo')); x.classList.add('ativo'); atualizar(); };
            grid.appendChild(x);
        });
        atualizar();
    }
    Object.keys(dados).forEach(d => {
        const dt = new Date(d + 'T12:00:00'), b = document.createElement('button');
        b.type = 'button'; b.className = 'dia-chip';
        b.innerHTML = '<small>' + dias[dt.getDay()] + '</small><strong>' + dt.getDate() + '</strong><em>' + meses[dt.getMonth()] + '</em>';
        b.onclick = () => escolherDia(d, b); box.appendChild(b);
    });
    if (box.firstChild) box.firstChild.click();
})();
</script>
<?php endif; ?>
<script>
document.getElementById('btnCompartilhar')?.addEventListener('click', async function () {
    const url = location.href.split('#')[0];
    if (navigator.share) { try { await navigator.share({title: document.title, url}); return; } catch (e) {} }
    try { await navigator.clipboard.writeText(url); alert('Link copiado!'); } catch (e) { prompt('Copie o link:', url); }
});
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
