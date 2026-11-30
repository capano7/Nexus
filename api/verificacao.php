<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();
$pronto = seguranca_ativa() && tabela_existe($pdo, 'verificacoes_documento');
$info = conta_info($uid);
$msg = ''; $tipo = 'sucesso';

$pendente = $ultima = null;
if ($pronto) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_validar();
        $st = $pdo->prepare("SELECT 1 FROM verificacoes_documento WHERE usuario_id = :u AND status = 'pendente'");
        $st->execute([':u' => $uid]);
        if ((int) $info['doc_verificado'] === 1) { $msg = 'Sua identidade já está verificada.'; $tipo = 'alerta'; }
        elseif ($st->fetch()) { $msg = 'Você já tem um pedido em análise.'; $tipo = 'alerta'; }
        elseif (!email_verificado($uid)) { $msg = 'Confirme o seu e-mail antes de pedir a verificação de identidade.'; $tipo = 'alerta'; }
        elseif (empty($_POST['consentimento'])) { $msg = 'Para enviar os arquivos é preciso dar o seu consentimento.'; $tipo = 'alerta'; }
        elseif (empty($_FILES['documento']['name']) || empty($_FILES['selfie']['name'])) { $msg = 'Envie a foto do documento e a selfie.'; $tipo = 'alerta'; }
        else {
            try {
                $pasta = __DIR__ . '/privado/verificacoes';
                if (!is_dir(__DIR__ . '/privado')) @mkdir(__DIR__ . '/privado', 0755, true);
                if (!is_file(__DIR__ . '/privado/.htaccess')) @file_put_contents(__DIR__ . '/privado/.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
                $doc = salvar_upload_imagem($_FILES['documento'], $pasta);
                try { $self = salvar_upload_imagem($_FILES['selfie'], $pasta); } catch (RuntimeException $ex) { @unlink($pasta . '/' . $doc); throw $ex; }
                $pdo->prepare('INSERT INTO verificacoes_documento (usuario_id, arquivo_documento, arquivo_selfie) VALUES (:u, :d, :s)')->execute([':u' => $uid, ':d' => $doc, ':s' => $self]);
                $msg = 'Pedido enviado! A equipe vai analisar e você será avisado nas notificações.';
            } catch (RuntimeException $ex) { $msg = $ex->getMessage(); $tipo = 'alerta'; }
            catch (PDOException $ex) { error_log($ex->getMessage()); $msg = 'Não foi possível enviar agora.'; $tipo = 'alerta'; }
        }
    }
    $st = $pdo->prepare("SELECT * FROM verificacoes_documento WHERE usuario_id = :u ORDER BY id DESC LIMIT 1");
    $st->execute([':u' => $uid]);
    $ultima = $st->fetch() ?: null;
    $pendente = $ultima && $ultima['status'] === 'pendente' ? $ultima : null;
}

$titulo_pagina = 'Verificação de identidade';
$pagina_ativa  = 'perfil';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="caixa">
        <h2>Verificação de identidade</h2>
        <?php if ($msg): ?><div class="<?= $tipo ?>"><?= e($msg) ?></div><?php endif; ?>
        <?php if (!$pronto): ?>
            <div class="alerta">Este recurso ainda não está ativo: falta criar as tabelas de segurança no banco (arquivo banco_seguranca.sql).</div>
        <?php else: ?>
            <p style="color:var(--suave);line-height:1.7">O selo <b>🛡️ Identidade verificada</b> mostra aos outros usuários que um documento seu foi conferido pela equipe do Nexus. Ele ajuda a evitar perfis falsos e golpes, tanto para <b>prestadores</b> quanto para <b>clientes</b>.</p>
            <?= selos_html(selos_usuario($uid)) ?>
            <br>
            <?php if ((int) $info['doc_verificado'] === 1): ?>
                <div class="sucesso">✅ Sua identidade está verificada. Obrigado por ajudar a deixar o Nexus mais seguro!</div>
            <?php elseif ($pendente): ?>
                <div class="caixa-aviso">⏳ Seu pedido de <?= e(date('d/m/Y H:i', strtotime($pendente['criado_em']))) ?> está em análise. Você será avisado nas notificações.</div>
            <?php else: ?>
                <?php if ($ultima && $ultima['status'] === 'recusada'): ?><div class="alerta">Seu último pedido foi recusado<?= $ultima['motivo'] ? ': ' . e($ultima['motivo']) : '' ?>. Você pode enviar novamente.</div><?php endif; ?>
                <div class="caixa-aviso"><b>Como funciona</b><br>1) Foto nítida de um documento oficial com foto (RG ou CNH), sem cortes e sem reflexos.<br>
                    2) Uma selfie sua segurando o mesmo documento.<br>3) A equipe confere os dados e <b>apaga os dois arquivos logo após a análise</b>. Eles ficam em pasta privada, sem acesso público.</div>
                <?php if (!email_verificado($uid)): ?>
                    <div class="alerta">Antes, <a href="verificar-email.php" style="text-decoration:underline">confirme o seu e-mail</a>.</div>
                <?php else: ?>
                <form method="POST" enctype="multipart/form-data"><?= csrf_campo() ?>
                    <label for="documento">Foto do documento (JPG, PNG ou WEBP)</label>
                    <input type="file" id="documento" name="documento" accept="image/jpeg,image/png,image/webp" required>
                    <label for="selfie">Selfie segurando o documento</label>
                    <input type="file" id="selfie" name="selfie" accept="image/jpeg,image/png,image/webp" required>
                    <label style="display:flex;gap:10px;align-items:flex-start;font-weight:500;line-height:1.5;color:var(--texto)">
                        <input type="checkbox" name="consentimento" value="1" style="width:auto;margin:4px 0 0" required>
                        <span>Consinto, de forma específica, com o envio da foto do meu documento e da minha selfie <b>apenas para verificar a minha identidade</b>. Sei que os arquivos serão apagados após a análise e que posso revogar o consentimento a qualquer momento (veja a <a class="link-simples" href="privacidade.php" target="_blank">Política de Privacidade</a>).</span></label><br>
                    <button class="botao" type="submit">Enviar para verificação</button>
                </form>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/includes/rodape.php'; ?>
