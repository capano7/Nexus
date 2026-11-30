<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Limpa todas as variáveis de sessão
$_SESSION = array();

// Destrói a sessão completamente
session_destroy();

// Redireciona o usuário para a página de login
header("Location: index.php");
exit;
?>