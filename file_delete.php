<?php
/**
 * File Delete Handler
 * Sistema de Pacientes - PHP Migration
 */

require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
$db = db();

if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
    exit;
}

// Busca usuário logado
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !$user['aprovado']) {
    session_destroy();
    redirect('login.php?error=acesso_bloqueado');
    exit;
}

// Only accepts POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('dashboard.php', 'Método inválido.', 'error');
}

// Get parameters
$patient_id = intval($_POST['patient_id'] ?? 0);
$file_id = intval($_POST['file_id'] ?? 0);
$csrf_token = $_POST['csrf_token'] ?? '';

// Verify CSRF token
if (!verifyCSRFToken($csrf_token)) {
    redirect('dashboard.php', 'Token de segurança inválido.', 'error');
}

if (!$patient_id || !$file_id) {
    redirect('dashboard.php', 'Parâmetros inválidos.', 'error');
}

// Verify patient belongs to user and file exists
$stmtArq = $db->prepare("SELECT a.id, a.arquivo_path 
        FROM arquivos a 
        JOIN pacientes p ON a.paciente_id = p.id 
        WHERE a.id = ? AND a.paciente_id = ? AND p.usuario_id = ?");
$stmtArq->execute([$file_id, $patient_id, $user['id']]);
$arquivo = $stmtArq->fetch(PDO::FETCH_ASSOC);

if (!$arquivo) {
    redirect('dashboard.php', 'Arquivo não encontrado.', 'error');
}

// Delete file from disk
if (file_exists($arquivo['arquivo_path'])) {
    @unlink($arquivo['arquivo_path']);
}

// Delete record from database
try {
    $stmtDel = $db->prepare("DELETE FROM arquivos WHERE id = ?");
    $stmtDel->execute([$file_id]);
    redirect("patient_details.php?id=$patient_id", 'Arquivo excluído com sucesso!');
} catch (Exception $e) {
    redirect("patient_details.php?id=$patient_id", 'Erro ao excluir arquivo: ' . $e->getMessage(), 'error');
}
?>