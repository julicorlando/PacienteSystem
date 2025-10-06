<?php
session_start();
require_once 'includes/functions.php';
require_once 'includes/header.php'; // Include header
$db = db();

// Verifica se está logado
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Atualização dos dados
$sucesso = false;
$erro = "";

if (isset($_POST['editar_dados'])) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $profissao = trim($_POST['profissao'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $nova_senha = $_POST['nova_senha'] ?? '';

    if (!$first_name || !$last_name || !$profissao || !$endereco || !$telefone) {
        $erro = "Todos os campos são obrigatórios.";
    } else {
        if (!empty($nova_senha)) {
            $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET first_name=?, last_name=?, profissao=?, endereco=?, telefone=?, password=? WHERE id=?");
            $stmt->execute([$first_name, $last_name, $profissao, $endereco, $telefone, $hash, $user_id]);
        } else {
            $stmt = $db->prepare("UPDATE users SET first_name=?, last_name=?, profissao=?, endereco=?, telefone=? WHERE id=?");
            $stmt->execute([$first_name, $last_name, $profissao, $endereco, $telefone, $user_id]);
        }
        $sucesso = true;
    }
}

// Busca dados atualizados do usuário
$stmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "Usuário não encontrado.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Dados Cadastrais</title>
    <link rel="stylesheet" href="static/css/admin.css">
    <style>
        .painel-user {
            max-width: 600px;
            margin: 32px auto;
            background: #fff;
            border-radius: 18px;
            box-shadow: 0 8px 32px #0002;
            padding: 32px 18px 24px 18px;
        }
        h2 {
            text-align: center;
            color: #a28ad6;
            font-weight: bold;
            margin-bottom: 24px;
        }
        .mensagem { max-width:500px; margin:10px auto; text-align:center; }
        .erro { color:red; margin-bottom:12px;}
        .sucesso { color:green; margin-bottom:12px;}
        label { font-weight:500; margin-top:14px; display:block; }
        input, select { width:100%; padding:8px; margin-bottom:12px; border-radius:5px; border:1px solid #d3d3d3;}
        .btn-salvar { background:#245488; color:#fff; border:none; border-radius:6px; padding:10px 24px; cursor:pointer;}
    </style>
</head>
<body>
<div class="painel-user">
    <h2>Meus Dados Cadastrais</h2>
    <?php if ($erro): ?>
        <div class="mensagem erro"><?= htmlspecialchars($erro) ?></div>
    <?php elseif ($sucesso): ?>
        <div class="mensagem sucesso">Dados atualizados com sucesso!</div>
    <?php endif; ?>
    <form method="post" autocomplete="off">
        <input type="hidden" name="editar_dados" value="1">
        <label>Nome:</label>
        <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" required>
        <label>Sobrenome:</label>
        <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" required>
        <label>Profissão:</label>
        <input type="text" name="profissao" value="<?= htmlspecialchars($user['profissao'] ?? '') ?>" required>
        <label>Endereço profissional:</label>
        <input type="text" name="endereco" value="<?= htmlspecialchars($user['endereco'] ?? '') ?>" required>
        <label>Telefone/WhatsApp:</label>
        <input type="text" name="telefone" value="<?= htmlspecialchars($user['telefone'] ?? '') ?>" required>
        <!-- Campos protegidos (apenas visualização) -->
        <label>E-mail:</label>
        <input type="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" readonly>
        <label>CPF:</label>
        <input type="text" value="<?= htmlspecialchars($user['cpf'] ?? '') ?>" readonly>
        <label>CRP:</label>
        <input type="text" value="<?= htmlspecialchars($user['crp'] ?? '') ?>" readonly>
        <label>Nova senha:</label>
        <input type="password" name="nova_senha" placeholder="Preencha para alterar a senha">
        <button type="submit" class="btn-salvar">Salvar Dados</button>
    </form>
    <a href="dashboard.php" class="btn-admin btn-logout" style="display:block;text-align:center;">Voltar</a>
</div>
</body>
</html>