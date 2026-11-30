<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();

$tem_status = coluna_existe($pdo, 'chat_conversas', 'status');
$tem_nivel  = coluna_existe($pdo, 'usuarios', 'nivel_acesso');
$col_status = $tem_status ? 'c.status' : "'aberta'";

$st = $pdo->prepare('SELECT usuario' . ($tem_nivel ? ', nivel_acesso' : '') . ' FROM usuarios WHERE id = :id LIMIT 1');
$st->execute([':id' => $uid]);
$eu = $st->fetch();
if (!$eu) { session_destroy(); header('Location: index.php'); exit; }
$eh_admin = $tem_nivel && ($eu['nivel_acesso'] ?? '') === 'admin';

$pedido         = (string) ($_GET['conversa'] ?? '');
$conversa_ativa = ctype_digit($pedido) ? (int) $pedido : 0;
$tela_suporte   = ($pedido === 'suporte');

if ($tela_suporte && !$eh_admin) {   // canal de suporte do usuário comum
    $st = $pdo->prepare("SELECT id FROM chat_conversas WHERE tipo = 'suporte' AND remetente_id = :u ORDER BY id DESC LIMIT 1");
    $st->execute([':u' => $uid]);
    $conversa_ativa = (int) $st->fetchColumn();
}

$salas = []; $mensagens = []; $participa = false;
$nome_atual = 'Selecione uma conversa'; $status = 'aberta'; $tipo_conversa = null;
try {
    $st = $pdo->prepare("SELECT c.id, c.tipo, $col_status AS status,
                                CASE WHEN c.remetente_id = :u1 THEN COALESCE(d.usuario, 'Usuário') ELSE COALESCE(r.usuario, 'Usuário') END AS nome_contato
                         FROM chat_conversas c
                         LEFT JOIN usuarios d ON d.id = c.destinatario_id
                         LEFT JOIN usuarios r ON r.id = c.remetente_id
                         WHERE c.remetente_id = :u2 OR c.destinatario_id = :u3 ORDER BY c.id DESC");
    $st->execute([':u1' => $uid, ':u2' => $uid, ':u3' => $uid]);
    $salas = $st->fetchAll();

    if ($conversa_ativa > 0) {
        $st = $pdo->prepare("SELECT c.id, c.tipo, $col_status AS status, c.remetente_id, c.destinatario_id, r.usuario AS nome_rem, d.usuario AS nome_dest
                             FROM chat_conversas c LEFT JOIN usuarios r ON r.id = c.remetente_id LEFT JOIN usuarios d ON d.id = c.destinatario_id
                             WHERE c.id = :c AND (c.remetente_id = :u1 OR c.destinatario_id = :u2) LIMIT 1");
        $st->execute([':c' => $conversa_ativa, ':u1' => $uid, ':u2' => $uid]);
        if ($c = $st->fetch()) {
            $participa     = true;
            $tipo_conversa = $c['tipo'];
            $status        = $c['status'] ?: 'aberta';
            $nome_atual    = ((int) $c['remetente_id'] === $uid) ? ($c['nome_dest'] ?? 'Usuário') : ($c['nome_rem'] ?? 'Usuário');
            if ($tipo_conversa === 'suporte') $nome_atual = $eh_admin ? ($c['nome_rem'] ?? 'Usuário') : 'Suporte Técnico';
            $st = $pdo->prepare('SELECT id, emissor_id, mensagem, data_envio FROM chat_mensagens WHERE conversa_id = :c ORDER BY id ASC LIMIT 500');
            $st->execute([':c' => $conversa_ativa]);
            $mensagens = $st->fetchAll();
        } else {
            $conversa_ativa = 0;
        }
    }
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erro_chat = 'Não foi possível carregar o chat agora.';
}

if (!$participa && $tela_suporte && !$eh_admin) { $tipo_conversa = 'suporte'; $nome_atual = 'Suporte Técnico'; }
$aberto      = ($status !== 'finalizada');
$pode_enviar = $aberto && ($participa || ($tela_suporte && !$eh_admin));
$mostra_janela = $participa || ($tela_suporte && !$eh_admin);

$titulo_pagina = 'Mensagens';
$pagina_ativa  = 'chat';
$sem_rodape    = true;
require __DIR__ . '/includes/cabecalho.php';
$ini = fn(string $n) => e(mb_strtoupper(mb_substr($n, 0, 2)));
?>
<main class="container" style="padding-bottom:20px">
    <?php if (!empty($erro_chat)): ?><div class="alerta"><?= e($erro_chat) ?></div><?php endif; ?>
    <div class="chat-app">
        <aside class="chat-sidebar">
            <h2>Nexus<span>Chat</span></h2>
            <div class="lista-conversas">
                <?php if (!$eh_admin): ?>
                    <a href="?conversa=suporte" class="item-conversa <?= $tela_suporte ? 'ativa' : '' ?>">
                        <div class="avatar-chat avatar-suporte">🛠️</div>
                        <div class="info-conversa"><span class="nome-contato" style="color:#b7791f">Suporte Técnico</span><span class="subtexto-conversa">Canal direto de ajuda</span></div>
                    </a>
                <?php endif; ?>
                <?php foreach ($salas as $s): $fin = ($s['status'] ?? 'aberta') === 'finalizada'; ?>
                    <a href="?conversa=<?= (int) $s['id'] ?>" class="item-conversa <?= $conversa_ativa === (int) $s['id'] && !$tela_suporte ? 'ativa' : ($conversa_ativa === (int) $s['id'] ? 'ativa' : '') ?>">
                        <div class="avatar-chat"><?= $ini($s['nome_contato'] ?? 'U') ?></div>
                        <div class="info-conversa">
                            <span class="nome-contato"><?= e($s['nome_contato'] ?? 'Usuário') ?></span>
                            <span class="subtexto-conversa"><?= $s['tipo'] === 'suporte' ? 'Suporte Técnico' : 'Chat privado' ?></span>
                            <?php if ($s['tipo'] === 'suporte'): ?><span class="status-mini <?= $fin ? 'finalizada' : '' ?>"><?= $fin ? 'Atendimento finalizado' : 'Atendimento aberto' ?></span><?php endif; ?>
                        </div>
                    </a>
                <?php endforeach; ?>
                <?php if (!$salas && $eh_admin): ?><div class="sem-mensagens">Nenhuma conversa ainda.</div><?php endif; ?>
            </div>
            <a href="massante.php" class="btn-voltar-home">« Voltar para a Home</a>
        </aside>

        <section class="janela-mensagens">
        <?php if ($mostra_janela): ?>
            <div class="topo-janela">
                <div class="avatar-chat"><?= $ini($nome_atual) ?></div>
                <div class="topo-info">
                    <div class="titulo-topo"><?= e($nome_atual) ?><span id="bolinhaStatus" class="<?= $aberto ? 'status-online' : 'status-finalizado' ?>"></span></div>
                    <div class="subtitulo-topo" id="textoStatusTopo"><?= $tipo_conversa === 'suporte' ? ($aberto ? 'Suporte técnico aberto' : 'Suporte técnico finalizado') : 'Conversa privada' ?></div>
                </div>
                <?php if ($participa): ?>
                <div class="acoes-chat">
                    <?php if ($tipo_conversa === 'suporte' && $eh_admin && $tem_status): ?>
                        <?php if ($aberto): ?><button class="btn-acao btn-finalizar" onclick="alterarSuporte('finalizar')">Finalizar suporte</button>
                        <?php else: ?><button class="btn-acao" onclick="alterarSuporte('reabrir')">Reabrir suporte</button><?php endif; ?>
                    <?php endif; ?>
                    <button class="btn-acao btn-apagar-chat" onclick="apagarChat()">Apagar chat</button>
                </div>
                <?php endif; ?>
            </div>
            <div id="areaStatus" class="area-status <?= ($tipo_conversa === 'suporte' && !$aberto) ? 'exibir' : '' ?>"><?= ($tipo_conversa === 'suporte' && !$aberto) ? 'Este atendimento foi finalizado pelo administrador. O histórico continua disponível.' : '' ?></div>

            <div class="area-baloes" id="containerBaloes">
                <?php if ($mensagens): foreach ($mensagens as $m): $meu = (int) $m['emissor_id'] === $uid; ?>
                    <div class="wrapper-balao <?= $meu ? 'enviado' : 'recebido' ?>" data-message-id="<?= (int) $m['id'] ?>">
                        <div class="balao-msg"><?= nl2br(e($m['mensagem'])) ?></div>
                        <div class="linha-msg"><span><?= e(date('H:i', strtotime($m['data_envio']))) ?></span>
                            <?php if ($meu): ?><button class="btn-apagar-msg" onclick="apagarMensagem(<?= (int) $m['id'] ?>)">Apagar</button><?php endif; ?></div>
                    </div>
                <?php endforeach; else: ?><div class="sem-mensagens">Nenhuma mensagem por aqui ainda. Diga olá! 👋</div><?php endif; ?>
            </div>

            <?php if ($pode_enviar): ?>
                <div class="rodape-entrada" id="rodapeEntrada">
                    <input type="text" id="inputMensagem" maxlength="2000" placeholder="Escreva sua mensagem..." autocomplete="off" onkeypress="verificarTecla(event)">
                    <button class="btn-disparar-msg" onclick="dispararMensagem()">Enviar</button>
                </div>
            <?php elseif ($tipo_conversa === 'suporte'): ?>
                <div class="bloqueio-envio" id="rodapeEntrada">Este suporte foi finalizado. Somente o administrador pode reabri-lo.</div>
            <?php endif; ?>
        <?php else: ?>
            <div class="tela-vazia"><div class="grande-ico">💬</div><h3>Seu ambiente seguro de comunicação</h3><p>Selecione uma conversa na lateral para começar.</p></div>
        <?php endif; ?>
        </section>
    </div>
</main>
<script>
const conversaId = <?= (int) $conversa_ativa ?>, ehAdmin = <?= $eh_admin ? 'true' : 'false' ?>, tipoConversa = <?= json_encode($tipo_conversa) ?>, meuId = <?= (int) $uid ?>;
const painel = document.getElementById('containerBaloes');
if (painel) painel.scrollTop = painel.scrollHeight;
const csrf = () => document.querySelector('meta[name=csrf]').content;

function verificarTecla(e) { if (e.key === 'Enter') { e.preventDefault(); dispararMensagem(); } }

async function enviarAcao(dados) {
    const r = await fetch('enviar_mensagem.php', { method: 'POST', headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrf()}, body: JSON.stringify(dados) });
    const txt = await r.text();
    try { return JSON.parse(txt); } catch (e) { console.error(txt); throw new Error('Resposta inválida do servidor'); }
}

async function dispararMensagem() {
    const caixa = document.getElementById('inputMensagem'); if (!caixa) return;
    const mensagem = caixa.value.trim(); if (!mensagem) return;
    try {
        const ret = await enviarAcao({acao: 'enviar', conversa_id: conversaId, mensagem});
        if (!ret.sucesso) { alert(ret.erro || 'Não foi possível enviar a mensagem.'); return; }
        caixa.value = '';
        if (conversaId === 0 && ret.conversa_id) { location.href = 'chat.php?conversa=' + ret.conversa_id; return; }
        await atualizarMensagens();
    } catch (e) { alert('Erro na comunicação com o servidor.'); }
}

async function atualizarMensagens() {
    if (!conversaId || !painel) return;
    try {
        const r = await fetch('enviar_mensagem.php?acao=buscar&conversa_id=' + conversaId + '&t=' + Date.now());
        const ret = await r.json();
        if (!ret.sucesso) return;
        renderizar(ret.mensagens || []); atualizarStatus(ret.status || 'aberta');
    } catch (e) {}
}

function renderizar(msgs) {
    const noFim = painel.scrollHeight - painel.scrollTop - painel.clientHeight < 100;
    const assinatura = msgs.map(m => m.id).join(',');
    if (painel.dataset.ass === assinatura) return;      // nada novo: não redesenha
    painel.dataset.ass = assinatura; painel.innerHTML = '';
    if (!msgs.length) { painel.innerHTML = '<div class="sem-mensagens">Nenhuma mensagem por aqui ainda. Diga olá! 👋</div>'; return; }
    msgs.forEach(m => {
        const meu = m.emissor_id === meuId, w = document.createElement('div');
        w.className = 'wrapper-balao ' + (meu ? 'enviado' : 'recebido');
        const b = document.createElement('div'); b.className = 'balao-msg'; b.textContent = m.mensagem;
        const l = document.createElement('div'); l.className = 'linha-msg';
        const h = document.createElement('span'); h.textContent = m.hora || ''; l.appendChild(h);
        if (meu) { const a = document.createElement('button'); a.className = 'btn-apagar-msg'; a.textContent = 'Apagar'; a.onclick = () => apagarMensagem(m.id); l.appendChild(a); }
        w.appendChild(b); w.appendChild(l); painel.appendChild(w);
    });
    if (noFim) painel.scrollTop = painel.scrollHeight;
}

function atualizarStatus(status) {
    if (tipoConversa !== 'suporte') return;
    const fin = status === 'finalizada', area = document.getElementById('areaStatus'), bol = document.getElementById('bolinhaStatus'), topo = document.getElementById('textoStatusTopo');
    if (area) { area.className = 'area-status' + (fin ? ' exibir' : ''); area.textContent = fin ? 'Este atendimento foi finalizado pelo administrador. O histórico continua disponível.' : ''; }
    if (bol) bol.className = fin ? 'status-finalizado' : 'status-online';
    if (topo) topo.textContent = fin ? 'Suporte técnico finalizado' : 'Suporte técnico aberto';
    if (fin !== (document.body.dataset.fin === '1')) { document.body.dataset.fin = fin ? '1' : '0'; if (!ehAdmin) location.reload(); }
}

async function apagarMensagem(id) {
    if (!confirm('Apagar esta mensagem para os dois lados?')) return;
    try { const ret = await enviarAcao({acao: 'apagar_mensagem', conversa_id: conversaId, mensagem_id: id}); if (!ret.sucesso) { alert(ret.erro); return; } painel.dataset.ass = ''; await atualizarMensagens(); }
    catch (e) { alert('Erro na comunicação com o servidor.'); }
}
async function apagarChat() {
    if (!confirm('Apagar esta conversa para os dois lados? Essa ação não pode ser desfeita.')) return;
    try { const ret = await enviarAcao({acao: 'apagar_chat', conversa_id: conversaId}); if (!ret.sucesso) { alert(ret.erro); return; } location.href = 'chat.php'; }
    catch (e) { alert('Erro na comunicação com o servidor.'); }
}
async function alterarSuporte(acao) {
    if (!confirm(acao === 'finalizar' ? 'Finalizar este atendimento? O usuário não poderá enviar mensagens até você reabrir.' : 'Reabrir este atendimento?')) return;
    try { const ret = await enviarAcao({acao, conversa_id: conversaId}); if (!ret.sucesso) { alert(ret.erro); return; } location.reload(); }
    catch (e) { alert('Erro na comunicação com o servidor.'); }
}
document.body.dataset.fin = <?= $aberto ? "'0'" : "'1'" ?>;
if (conversaId > 0) setInterval(atualizarMensagens, 2500);
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
