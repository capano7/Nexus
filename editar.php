<?php
require_once __DIR__ . '/includes/seguranca.php';
require_once __DIR__ . '/includes/componentes.php';
$uid = exigir_login();
$pdo = pdo();

$st = $pdo->prepare('SELECT id, usuario, data_nascimento, email, cpf, cep, perfil, foto_perfil FROM usuarios WHERE id = :id LIMIT 1');
$st->execute([':id' => $uid]);
$u = $st->fetch();
if (!$u) { session_destroy(); header('Location: index.php'); exit; }

$erro = '';
$ok = isset($_GET['ok']);
$v = ['usuario' => $u['usuario'], 'data_nascimento' => (string) $u['data_nascimento'], 'email' => $u['email'], 'cpf' => (string) $u['cpf'], 'cep' => (string) $u['cep']];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_validar();
    $v['usuario']         = trim($_POST['usuario'] ?? '');
    $v['data_nascimento'] = trim($_POST['data_nascimento'] ?? '');
    $v['email']           = trim($_POST['email'] ?? '');
    $v['cpf']             = preg_replace('/\D/', '', $_POST['cpf'] ?? '');
    $v['cep']             = preg_replace('/\D/', '', $_POST['cep'] ?? '');
    $data = DateTime::createFromFormat('Y-m-d', $v['data_nascimento']);

    if (mb_strlen($v['usuario']) < 3 || mb_strlen($v['usuario']) > 50) {
        $erro = 'O nome de usuário deve ter entre 3 e 50 caracteres.';
    } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe um e-mail válido.';
    } elseif (!$data || $data->format('Y-m-d') !== $v['data_nascimento'] || $data > new DateTime('today')) {
        $erro = 'Informe uma data de nascimento válida.';
    } elseif ($v['cpf'] !== preg_replace('/\D/', '', (string) $u['cpf']) && !validar_cpf($v['cpf'])) {
        $erro = 'CPF inválido. Confira os números digitados.';
    } elseif (strlen($v['cep']) !== 8) {
        $erro = 'O CEP deve ter 8 dígitos.';
    } else {
        try {
            $dup = $pdo->prepare('SELECT 1 FROM usuarios WHERE (usuario = :u OR email = :e OR cpf = :c) AND id <> :id LIMIT 1');
            $dup->execute([':u' => $v['usuario'], ':e' => $v['email'], ':c' => $v['cpf'], ':id' => $uid]);
            if ($dup->fetch()) {
                $erro = 'Usuário, e-mail ou CPF já está em uso por outra conta.';
            } else {
                $foto = $u['foto_perfil'];
                $pasta = __DIR__ . '/uploads/perfis';
                $nova = null;
                if (isset($_FILES['foto_perfil']) && $_FILES['foto_perfil']['error'] !== UPLOAD_ERR_NO_FILE) {
                    $nova = salvar_upload_imagem($_FILES['foto_perfil'], $pasta);
                } elseif (!empty($_POST['remover_foto'])) {
                    $nova = '';
                }
                if ($nova !== null) {
                    if (!empty($foto) && is_file($pasta . '/' . basename($foto))) @unlink($pasta . '/' . basename($foto));
                    $foto = $nova !== '' ? $nova : null;
                }
                $pdo->prepare('UPDATE usuarios SET usuario = :u, data_nascimento = :d, email = :e, cpf = :c, cep = :cep, foto_perfil = :f WHERE id = :id')
                    ->execute([':u' => $v['usuario'], ':d' => $v['data_nascimento'], ':e' => $v['email'], ':c' => $v['cpf'], ':cep' => $v['cep'], ':f' => $foto, ':id' => $uid]);
                $_SESSION['usuario_logado'] = $v['usuario'];
                header('Location: editar.php?ok=1');
                exit;
            }
        } catch (RuntimeException $ex) {
            $erro = $ex->getMessage();
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $erro = 'Não foi possível salvar os dados agora. Tente novamente.';
        }
    }
}

$fmt_cpf = preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{2})$/', '$1.$2.$3-$4', $v['cpf']);
$fmt_cep = preg_replace('/^(\d{5})(\d{3})$/', '$1-$2', $v['cep']);
$titulo_pagina = 'Editar perfil';
$pagina_ativa  = 'perfil';
require __DIR__ . '/includes/cabecalho.php';
?>
<main class="container caixa-estreita">
    <div class="caixa">
        <h2>Editar perfil</h2>
        <?php if ($ok): ?><div class="sucesso">Dados atualizados com sucesso!</div><?php endif; ?>
        <?php if ($erro): ?><div class="alerta"><?= e($erro) ?></div><?php endif; ?>

        <img id="fotoAtual" class="foto-redonda" src="<?= e(caminho_foto($u['foto_perfil'])) ?>" data-fallback="Nexus_logo.png" alt="Foto de perfil">
        <form method="POST" enctype="multipart/form-data">
            <?= csrf_campo() ?>
            <label for="foto_perfil">Foto de perfil (JPG, PNG ou WEBP, até 5 MB)</label>
            <input type="file" id="foto_perfil" name="foto_perfil" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($u['foto_perfil'])): ?>
                <label style="display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="remover_foto" value="1" style="width:auto;margin:0"> Remover minha foto atual</label><br>
            <?php endif; ?>

            <label for="usuario">Nome de usuário</label>
            <input type="text" id="usuario" name="usuario" value="<?= e($v['usuario']) ?>" required>
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= e($v['email']) ?>" required>
            <label for="data_nascimento">Data de nascimento</label>
            <input type="date" id="data_nascimento" name="data_nascimento" value="<?= e($v['data_nascimento']) ?>" required>
            <div class="dupla">
                <div><label for="cpf">CPF</label><input type="text" id="cpf" name="cpf" maxlength="14" value="<?= e($fmt_cpf) ?>" required></div>
                <div><label for="cep">CEP</label><input type="text" id="cep" name="cep" maxlength="9" value="<?= e($fmt_cep) ?>" required></div>
            </div>
            <button type="submit" class="botao">Salvar alterações</button>
            <p class="rodape-form"><a class="link-simples" href="alterar_senha.php">Alterar senha</a> · <a class="link-simples" href="prestador.php?id=<?= (int) $uid ?>">Ver meu perfil público</a></p>
        </form>
    </div>
</main>
<script>
document.getElementById('foto_perfil').addEventListener('change', function () {
    if (this.files[0]) document.getElementById('fotoAtual').src = URL.createObjectURL(this.files[0]);
});
document.getElementById('cpf').addEventListener('input', e => {
    let v = e.target.value.replace(/\D/g, '').slice(0, 11);
    e.target.value = v.replace(/^(\d{3})(\d)/, '$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3').replace(/^(\d{3})\.(\d{3})\.(\d{3})(\d)/, '$1.$2.$3-$4');
});
document.getElementById('cep').addEventListener('input', e => {
    e.target.value = e.target.value.replace(/\D/g, '').slice(0, 8).replace(/^(\d{5})(\d)/, '$1-$2');
});
</script>
<?php require __DIR__ . '/includes/rodape.php'; ?>
