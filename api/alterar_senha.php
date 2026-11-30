<?php
require_once __DIR__ . '/includes/seguranca.php';
$uid = exigir_login();

$mensagem = '';
$sucesso  = false;
$regex = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{6,}$/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $atual = $_POST['senha_atual'] ?? '';
    $nova  = $_POST['nova_senha'] ?? '';
    $conf  = $_POST['confirmar_senha'] ?? '';

    if ($atual === '' || $nova === '' || $conf === '') {
        $mensagem = 'Preencha todos os campos.';
    } elseif ($nova !== $conf) {
        $mensagem = 'A nova senha e a confirmação não são iguais.';
    } elseif (!preg_match($regex, $nova)) {
        $mensagem = 'A nova senha não cumpre os requisitos de segurança.';
    } elseif ($nova === $atual) {
        $mensagem = 'A nova senha precisa ser diferente da atual.';
    } else {
        try {
            $pdo = pdo();
            $st = $pdo->prepare('SELECT senha FROM usuarios WHERE id = :id LIMIT 1');
            $st->execute([':id' => $uid]);
            $hash = $st->fetchColumn();
            if ($hash && password_verify($atual, $hash)) {
                $pdo->prepare('UPDATE usuarios SET senha = :s WHERE id = :id')
                    ->execute([':s' => password_hash($nova, PASSWORD_DEFAULT), ':id' => $uid]);
                session_regenerate_id(true);
                $sucesso  = true;
                $mensagem = 'Senha alterada com sucesso!';
            } else {
                $mensagem = 'A senha atual informada está incorreta.';
            }
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $mensagem = 'Erro interno ao atualizar a senha. Tente novamente.';
        }
    }
}

$titulo_pagina = 'Alterar senha';
$pagina_ativa  = 'perfil';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="caixa">
        <h2>Alterar senha</h2>
        <?php if ($mensagem): ?><div class="<?= $sucesso ? 'sucesso' : 'alerta' ?>"><?= e($mensagem) ?></div><?php endif; ?>
        <form method="POST" id="formSenha">
            <?= csrf_campo() ?>
            <label for="senha_atual">Senha atual</label>
            <input type="password" id="senha_atual" name="senha_atual" required autocomplete="current-password">
            <label for="nova_senha">Nova senha</label>
            <input type="password" id="nova_senha" name="nova_senha" required autocomplete="new-password">
            <span class="dica">Mínimo de 6 caracteres, com letra, número e caractere especial (@ $ ! % * # ? &).</span>
            <label for="confirmar_senha">Confirmar nova senha</label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" required autocomplete="new-password">
            <label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" id="mostrar" style="width:auto;margin:0"> Mostrar senhas</label><br>
            <button type="submit" class="botao">Atualizar senha</button>
            <p class="rodape-form"><a class="link-simples" href="editar.php">← Voltar para o perfil</a></p>
        </form>
    </div>
</main>
<script>
document.getElementById('mostrar').addEventListener('change', function () {
    ['senha_atual', 'nova_senha', 'confirmar_senha'].forEach(id => document.getElementById(id).type = this.checked ? 'text' : 'password');
});
document.getElementById('formSenha').addEventListener('submit', e => {
    const regex = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{6,}$/;
    const n = document.getElementById('nova_senha').value, c = document.getElementById('confirmar_senha').value;
    if (n !== c) { e.preventDefault(); alert('A nova senha e a confirmação não coincidem.'); }
    else if (!regex.test(n)) { e.preventDefault(); alert('A nova senha não atende aos requisitos de segurança.'); }
});
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
