<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();
$erro = '';

$st = $pdo->prepare('SELECT * FROM usuarios WHERE id = :id');
$st->execute([':id' => $uid]);
$u = $st->fetch();
if (!$u) { session_destroy(); header('Location: index.php'); exit; }

function linhas(PDO $pdo, string $tabela, string $sql, array $p): array
{
    if (!tabela_existe($pdo, $tabela)) return [];
    $st = $pdo->prepare($sql); $st->execute($p); return $st->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $acao = $_POST['acao'] ?? '';

    /* ---- baixar cópia dos dados (LGPD art. 18, II e V) ---- */
    if ($acao === 'exportar') {
        $dados = [
            'gerado_em' => date('c'), 'aviso' => 'Cópia dos seus dados pessoais no Nexus (LGPD, art. 18).',
            'cadastro' => array_diff_key($u, ['senha' => 1]),
            'seguranca' => linhas($pdo, 'usuarios_seguranca', 'SELECT email_verificado, doc_verificado, status_conta, termos_versao, termos_aceito_em FROM usuarios_seguranca WHERE usuario_id = :u', [':u' => $uid]),
            'aceites_dos_termos' => linhas($pdo, 'aceites_termos', 'SELECT versao, ip, aceito_em FROM aceites_termos WHERE usuario_id = :u', [':u' => $uid]),
            'anuncios' => linhas($pdo, 'anuncios', 'SELECT * FROM anuncios WHERE usuario_id = :u', [':u' => $uid]),
            'horarios_de_atendimento' => linhas($pdo, 'disponibilidades', 'SELECT dia_semana, hora_inicio, hora_fim, duracao_min FROM disponibilidades WHERE usuario_id = :u', [':u' => $uid]),
            'reservas' => linhas($pdo, 'reservas', 'SELECT * FROM reservas WHERE cliente_id = :u OR prestador_id = :u2', [':u' => $uid, ':u2' => $uid]),
            'avaliacoes_feitas' => linhas($pdo, 'avaliacoes', 'SELECT anuncio_id, nota, comentario, criado_em FROM avaliacoes WHERE avaliador_id = :u', [':u' => $uid]),
            'favoritos' => linhas($pdo, 'favoritos', 'SELECT anuncio_id, criado_em FROM favoritos WHERE usuario_id = :u', [':u' => $uid]),
            'mensagens_enviadas' => linhas($pdo, 'chat_mensagens', 'SELECT conversa_id, mensagem, data_envio FROM chat_mensagens WHERE emissor_id = :u', [':u' => $uid]),
            'denuncias_feitas' => linhas($pdo, 'denuncias', 'SELECT tipo, alvo_id, motivo, detalhes, status, criado_em FROM denuncias WHERE denunciante_id = :u', [':u' => $uid]),
        ];
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="meus-dados-nexus.json"');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);
        exit;
    }

    /* ---- excluir conta (LGPD art. 18, VI) ---- */
    if ($acao === 'excluir') {
        if (!password_verify($_POST['senha'] ?? '', $u['senha'])) {
            $erro = 'Senha incorreta.';
        } elseif (trim($_POST['confirmacao'] ?? '') !== 'EXCLUIR') {
            $erro = 'Digite EXCLUIR (em maiúsculas) para confirmar.';
        } else {
            try {
                $pdo->beginTransaction();
                if (tabela_existe($pdo, 'reservas')) {   // cancela o que estava aberto e avisa a outra parte
                    $st = $pdo->prepare("SELECT r.id, r.cliente_id, r.prestador_id, r.data_servico, a.titulo FROM reservas r LEFT JOIN anuncios a ON a.id = r.anuncio_id
                                         WHERE (r.cliente_id = :u OR r.prestador_id = :u2) AND r.status IN ('pendente','aceita')");
                    $st->execute([':u' => $uid, ':u2' => $uid]);
                    foreach ($st->fetchAll() as $r) {
                        $outro = (int) $r['cliente_id'] === $uid ? (int) $r['prestador_id'] : (int) $r['cliente_id'];
                        notificar($outro, 'compra_venda', 'O usuário encerrou a conta; a reserva de ' . date('d/m/Y', strtotime($r['data_servico'])) . ' (' . ($r['titulo'] ?: 'serviço') . ') foi cancelada.');
                    }
                    $pdo->prepare("UPDATE reservas SET status = 'cancelada', resposta = 'Conta do usuário encerrada' WHERE (cliente_id = :u OR prestador_id = :u2) AND status IN ('pendente','aceita')")
                        ->execute([':u' => $uid, ':u2' => $uid]);
                }
                foreach (['favoritos' => 'anuncio_id', 'avaliacoes' => 'anuncio_id'] as $t => $col) {
                    if (tabela_existe($pdo, $t)) $pdo->prepare("DELETE FROM $t WHERE $col IN (SELECT id FROM anuncios WHERE usuario_id = :u)")->execute([':u' => $uid]);
                }
                $pdo->prepare('DELETE FROM anuncios WHERE usuario_id = :u')->execute([':u' => $uid]);
                foreach (['favoritos' => 'usuario_id', 'avaliacoes' => 'avaliador_id', 'disponibilidades' => 'usuario_id', 'bloqueios_agenda' => 'usuario_id', 'notificacoes_nexus' => 'usuario_id'] as $t => $col) {
                    if (tabela_existe($pdo, $t)) $pdo->prepare("DELETE FROM $t WHERE $col = :u")->execute([':u' => $uid]);
                }
                if (tabela_existe($pdo, 'verificacoes_documento')) {
                    $st = $pdo->prepare('SELECT arquivo_documento, arquivo_selfie FROM verificacoes_documento WHERE usuario_id = :u'); $st->execute([':u' => $uid]);
                    foreach ($st->fetchAll() as $v) foreach ($v as $f) if ($f && is_file(__DIR__ . '/privado/verificacoes/' . basename($f))) @unlink(__DIR__ . '/privado/verificacoes/' . basename($f));
                    $pdo->prepare('DELETE FROM verificacoes_documento WHERE usuario_id = :u')->execute([':u' => $uid]);
                }
                if (!empty($u['foto_perfil']) && is_file(__DIR__ . '/uploads/perfis/' . basename($u['foto_perfil']))) @unlink(__DIR__ . '/uploads/perfis/' . basename($u['foto_perfil']));
                $pdo->prepare("UPDATE usuarios SET usuario = :n, email = :e, senha = :s, foto_perfil = NULL, cpf = :c, cep = '00000000', data_nascimento = '1900-01-01' WHERE id = :id")
                    ->execute([':n' => 'excluido' . $uid, ':e' => 'excluido' . $uid . '@removido.invalid', ':s' => password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
                               ':c' => str_pad((string) $uid, 11, '0', STR_PAD_LEFT), ':id' => $uid]);
                if (seguranca_ativa()) salvar_seguranca($uid, ['status_conta' => 'excluida', 'email_verificado' => 0, 'doc_verificado' => 0, 'email_token' => null, 'email_token_expira' => null, 'motivo_status' => 'Excluída a pedido do titular']);
                $pdo->commit();
                $_SESSION = []; session_destroy();
                header('Location: index.php?conta=excluida');
                exit;
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                error_log('excluir conta: ' . $ex->getMessage());
                $erro = 'Não foi possível excluir a conta agora. Tente novamente.';
            }
        }
    }
}

$info = conta_info($uid);
$titulo_pagina = 'Meus dados e privacidade';
$pagina_ativa  = 'perfil';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="topo-pg"><div><h1 class="titulo-pg">Meus dados e privacidade</h1><p class="subtitulo-pg" style="margin:0">Seus direitos como titular de dados (LGPD, art. 18).</p></div></div>
    <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>

    <div class="config-card" style="margin-bottom:18px">
        <h3>O que guardamos sobre você</h3>
        <p>Cadastro (usuário, e-mail, nascimento, CPF, CEP), foto, anúncios, horários, reservas, mensagens, avaliações e favoritos. Veja tudo em detalhes na <a class="link-simples" href="privacidade.php">Política de Privacidade</a>.</p>
        <?php if ($info['ativo']): ?><p style="margin:0">Termos aceitos: versão <b style="color:var(--texto)"><?= e((string) ($info['termos_versao'] ?? '—')) ?></b> ·
            E-mail: <b style="color:var(--texto)"><?= (int) $info['email_verificado'] ? 'confirmado' : 'não confirmado' ?></b> ·
            Identidade: <b style="color:var(--texto)"><?= (int) $info['doc_verificado'] ? 'verificada' : 'não verificada' ?></b></p><?php endif; ?>
    </div>

    <div class="config-grid">
        <section class="config-card"><h3>📥 Baixar meus dados</h3><p>Receba uma cópia em arquivo JSON com os dados pessoais que temos sobre você.</p>
            <form method="POST"><?= csrf_campo() ?><input type="hidden" name="acao" value="exportar"><button class="botao secundario" type="submit">Baixar cópia dos meus dados</button></form></section>
        <section class="config-card"><h3>✏️ Corrigir dados</h3><p>Nome de usuário, e-mail, nascimento, CPF, CEP e foto podem ser atualizados a qualquer momento.</p>
            <a class="botao secundario" href="editar.php">Editar meus dados</a></section>
    </div>

    <div class="perigo-zona">
        <h3 style="margin:0 0 6px;color:var(--erro)">Excluir minha conta</h3>
        <p style="color:var(--suave);line-height:1.6;margin:0 0 14px">Seus anúncios, horários, favoritos, avaliações e notificações serão apagados; as reservas em aberto serão canceladas (a outra parte é avisada) e os dados pessoais do cadastro serão anonimizados. Essa ação <b>não pode ser desfeita</b>.</p>
        <form method="POST" onsubmit="return confirm('Excluir a conta definitivamente?')"><?= csrf_campo() ?><input type="hidden" name="acao" value="excluir">
            <label for="senha">Sua senha</label><input type="password" id="senha" name="senha" required autocomplete="current-password">
            <label for="confirmacao">Digite EXCLUIR para confirmar</label><input type="text" id="confirmacao" name="confirmacao" required autocomplete="off">
            <button class="btn-mini perigo" type="submit" style="padding:13px 22px">Excluir minha conta definitivamente</button></form>
    </div>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
