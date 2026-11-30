<?php
require_once __DIR__ . '/includes/seguranca.php';

$mensagem = '';
$v = ['usuario' => '', 'email' => '', 'data_nascimento' => '', 'cpf' => '', 'cep' => '', 'perfil' => 'cliente']; // mantém o que foi digitado

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $v['usuario']         = trim($_POST['usuario'] ?? '');
    $v['email']           = trim($_POST['e-mail'] ?? '');
    $v['data_nascimento'] = $_POST['data_nascimento'] ?? '';
    $v['cpf']             = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
    $v['cep']             = preg_replace('/\D/', '', $_POST['cep'] ?? '');
    $v['perfil']          = in_array($_POST['perfil'] ?? '', ['cliente', 'anunciante'], true) ? $_POST['perfil'] : 'cliente';
    $senha                = $_POST['senha'] ?? '';
    $confirmar            = $_POST['confirmar_senha'] ?? '';

    $data = DateTime::createFromFormat('Y-m-d', $v['data_nascimento']);
    $regexSenha = '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{6,}$/';

    if (mb_strlen($v['usuario']) < 3 || mb_strlen($v['usuario']) > 50) {
        $mensagem = 'O nome de usuário deve ter entre 3 e 50 caracteres.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $mensagem = 'Informe um e-mail válido.';
    } elseif (!$data || $data->format('Y-m-d') !== $v['data_nascimento'] || $data > new DateTime('today')) {
        $mensagem = 'Informe uma data de nascimento válida.';
    } elseif (!validar_cpf($v['cpf'])) {
        $mensagem = 'CPF inválido. Confira os números digitados.';
    } elseif (strlen($v['cep']) !== 8) {
        $mensagem = 'O CEP deve ter 8 dígitos.';
    } elseif ($data->diff(new DateTime('today'))->y < 18) {
        $mensagem = 'O Nexus é para maiores de 18 anos (veja os Termos de Uso).';
    } elseif (empty($_POST['aceito_termos'])) {
        $mensagem = 'Para criar a conta é preciso aceitar os Termos de Uso e a Política de Privacidade.';
    } elseif ($senha !== $confirmar) {
        $mensagem = 'As senhas não são iguais.';
    } elseif (!preg_match($regexSenha, $senha)) {
        $mensagem = 'A senha deve ter no mínimo 6 caracteres, com letra, número e caractere especial.';
    } else {
        try {
            $pdo = pdo();
            $existe = $pdo->prepare('SELECT 1 FROM usuarios WHERE usuario = :u OR email = :e OR cpf = :c LIMIT 1');
            $existe->execute([':u' => $v['usuario'], ':e' => $v['email'], ':c' => $v['cpf']]);

            if ($existe->fetch()) {
                $mensagem = 'Usuário, e-mail ou CPF já cadastrado.';
            } else {
                $pdo->prepare('INSERT INTO usuarios (usuario, email, data_nascimento, cpf, cep, senha, perfil)
                               VALUES (:usuario, :email, :nasc, :cpf, :cep, :senha, :perfil)')
                    ->execute([
                        ':usuario' => $v['usuario'], ':email' => $v['email'], ':nasc' => $v['data_nascimento'],
                        ':cpf' => $v['cpf'], ':cep' => $v['cep'],
                        ':senha' => password_hash($senha, PASSWORD_DEFAULT), ':perfil' => $v['perfil'],
                    ]);
                $novo_id = (int) $pdo->lastInsertId();
                registrar_aceite($novo_id);
                if (seguranca_ativa()) {
                    $link = enviar_email_verificacao($novo_id, $v['email'], $v['usuario']);
                    if (EMAIL_MODO_TESTE) $_SESSION['flash_link_verificacao'] = $link;
                }
                header('Location: index.php?cadastro=ok');
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $mensagem = 'Não foi possível concluir o cadastro agora. Tente novamente.';
        }
    }
}

$titulo_pagina = 'Criar conta';
$sem_menu = true;
require __DIR__ . '/includes/cabecalho.php';
?>
<div class="caixa">
    <h2>Criar conta</h2>
    <?php if ($mensagem): ?><div class="alerta"><?= e($mensagem) ?></div><?php endif; ?>

    <div class="duas-colunas">
        <form method="POST" action="" id="formCadastro">
            <?= csrf_campo() ?>
            <label for="usuario">Criar usuário</label>
            <input type="text" id="usuario" name="usuario" value="<?= e($v['usuario']) ?>" required>

            <label for="email">E-mail</label>
            <input type="email" id="email" name="e-mail" value="<?= e($v['email']) ?>" required>

            <label for="data_nascimento">Data de nascimento</label>
            <input type="date" id="data_nascimento" name="data_nascimento" value="<?= e($v['data_nascimento']) ?>" required>

            <label for="cpf">CPF</label>
            <input type="text" id="cpf" name="cpf" placeholder="000.000.000-00" maxlength="14" value="<?= e($v['cpf']) ?>" required>

            <label for="cep">CEP</label>
            <input type="text" id="cep" name="cep" placeholder="00000-000" maxlength="9" value="<?= e($v['cep']) ?>" required>

            <label for="perfil">Tipo de conta</label>
            <select id="perfil" name="perfil" required>
                <option value="cliente" <?= $v['perfil'] === 'cliente' ? 'selected' : '' ?>>Quero contratar serviços (cliente)</option>
                <option value="anunciante" <?= $v['perfil'] === 'anunciante' ? 'selected' : '' ?>>Quero anunciar serviços (anunciante)</option>
            </select>

            <label for="senha">Criar senha</label>
            <input type="password" id="senha" name="senha" required>
            <span class="dica">Mínimo de 6 caracteres, com letra, número e caractere especial (@ $ ! % * # ? &).</span>

            <label for="confirmar_senha">Confirmar senha</label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" required>

            <label style="display:flex;gap:10px;align-items:flex-start;font-weight:500;line-height:1.5;color:var(--texto)">
                <input type="checkbox" name="aceito_termos" value="1" required style="width:auto;margin:4px 0 0">
                <span>Li e aceito os <a class="link-simples" href="termos.php" target="_blank">Termos de Uso</a> e a <a class="link-simples" href="privacidade.php" target="_blank">Política de Privacidade</a> (LGPD). Declaro ter 18 anos ou mais e que os dados informados são verdadeiros.</span>
            </label><br>
            <button type="submit" class="botao">Criar conta</button>
            <p class="rodape-form">Já tem conta? <a class="link-simples" href="index.php">Fazer login</a></p>
        </form>
        <div class="logo-lateral"><img src="Nexus_logo.png" alt="Logo Nexus"></div>
    </div>
</div>

<script>
const cpf = document.getElementById('cpf'), cep = document.getElementById('cep');
cpf.addEventListener('input', e => {
    let v = e.target.value.replace(/\D/g, '').slice(0, 11);
    v = v.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
    e.target.value = v;
});
cep.addEventListener('input', e => {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2');
});
document.getElementById('formCadastro').addEventListener('submit', e => {
    const regex = /^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&])[A-Za-z\d@$!%*#?&]{6,}$/;
    const s = document.getElementById('senha').value, c = document.getElementById('confirmar_senha').value;
    if (s !== c) { e.preventDefault(); alert('As senhas não são iguais.'); }
    else if (!regex.test(s)) { e.preventDefault(); alert('A senha não atende aos requisitos.'); }
});
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
