<?php
require_once __DIR__ . '/includes/seguranca.php';

if (!empty($_SESSION['id_usuario'])) {
    header('Location: massante.php');
    exit;
}

$mensagem = '';
$flash_link = $_SESSION['flash_link_verificacao'] ?? null;
unset($_SESSION['flash_link_verificacao']);
$aviso_conta = ['suspensa' => 'Esta conta foi suspensa pela moderação do Nexus. Fale com o suporte: ' . EMAIL_REMETENTE, 'excluida' => ''][$_GET['conta'] ?? ''] ?? '';
$conta_excluida = ($_GET['conta'] ?? '') === 'excluida';
$sucesso  = (($_GET['cadastro'] ?? '') === 'ok') ? 'Conta criada com sucesso! Faça seu login.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $login = trim($_POST['usuario'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if (($_SESSION['bloqueio_ate'] ?? 0) > time()) {
        $mensagem = 'Muitas tentativas erradas. Aguarde 1 minuto e tente de novo.';
    } elseif ($login === '' || $senha === '') {
        $mensagem = 'Preencha todos os campos.';
    } else {
        try {
            $stmt = pdo()->prepare('SELECT id, usuario, senha FROM usuarios WHERE usuario = :u1 OR email = :u2 LIMIT 1');
            $stmt->execute([':u1' => $login, ':u2' => $login]);
            $u = $stmt->fetch();

            if ($u && password_verify($senha, $u['senha']) && in_array(conta_info((int) $u['id'])['status_conta'], ['suspensa', 'excluida'], true)) {
                $mensagem = 'Esta conta está suspensa ou foi encerrada. Fale com o suporte: ' . EMAIL_REMETENTE;
            } elseif ($u && password_verify($senha, $u['senha'])) {
                session_regenerate_id(true);   // evita roubo de sessão
                $_SESSION['id_usuario']     = (int) $u['id'];
                $_SESSION['usuario_logado'] = $u['usuario'];
                unset($_SESSION['tentativas'], $_SESSION['bloqueio_ate']);
                header('Location: massante.php');
                exit;
            }

            $_SESSION['tentativas'] = ($_SESSION['tentativas'] ?? 0) + 1;
            if ($_SESSION['tentativas'] >= 5) {
                $_SESSION['bloqueio_ate'] = time() + 60;
                $_SESSION['tentativas']   = 0;
            }
            if ($mensagem === '') $mensagem = 'Usuário ou senha incorretos.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $mensagem = 'Erro no sistema. Tente novamente em instantes.';
        }
    }
}

$titulo_pagina = 'Entrar';
$sem_menu = true;
require __DIR__ . '/includes/cabecalho.php';
?>
<div class="caixa">
    <h2>Login do usuário</h2>
    <?php if ($sucesso): ?><div class="sucesso"><?= e($sucesso) ?></div><?php endif; ?>
    <?php if ($flash_link): ?>
        <div class="caixa-aviso">✉️ <b>Confirme o seu e-mail</b> para poder anunciar e reservar. Como o servidor local não envia e-mails, use este link (modo de teste):
            <div class="link-teste"><a class="link-simples" href="<?= e($flash_link) ?>"><?= e($flash_link) ?></a></div></div>
    <?php endif; ?>
    <?php if ($conta_excluida): ?><div class="sucesso">Sua conta foi excluída e os seus dados pessoais foram removidos.</div><?php endif; ?>
    <?php if ($aviso_conta): ?><div class="alerta"><?= e($aviso_conta) ?></div><?php endif; ?>
    <?php if ($mensagem): ?><div class="alerta"><?= e($mensagem) ?></div><?php endif; ?>

    <div class="duas-colunas">
        <form method="POST" action="">
            <?= csrf_campo() ?>
            <label for="usuario">Usuário ou e-mail</label>
            <input type="text" id="usuario" name="usuario" required autofocus>
            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" required>
            <button type="submit" class="botao">Realizar login</button>
            <p class="rodape-form" style="font-size:12px;line-height:1.5">Ao entrar, você declara estar de acordo com os <a class="link-simples" href="termos.php" target="_blank">Termos de Uso</a>
                e com a <a class="link-simples" href="privacidade.php" target="_blank">Política de Privacidade</a>.</p>
            <p class="rodape-form">Não tem conta? <a class="link-simples" href="Cadastrar.php">Criar conta</a></p>
        </form>
        <div class="logo-lateral"><img src="Nexus_logo.png" alt="Logo Nexus"></div>
    </div>
</div>
<?php require __DIR__ . '/includes/rodape.php'; ?>
