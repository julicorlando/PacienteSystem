<?php
/**
 * Logout Page
 * Sistema de Pacientes - PHP Migration
 */

// Inicia sessão se necessário
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Destroi todas as variáveis de sessão
$_SESSION = [];
session_destroy();

// Redireciona para a página de login
header('Location: login.php');
exit;
?>