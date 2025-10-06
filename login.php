<?php
require_once 'includes/functions.php';

session_start();
$db = db();

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    // Busca usuário logado e verifica se está liberado
    $stmt = $db->prepare("SELECT aprovado FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $user['aprovado']) {
        // Verifica cobrança paga do mês vigente antes de liberar acesso
        $mes_referencia = date('Y-m-01');
        $stmt2 = $db->prepare("SELECT status FROM cobrancas WHERE usuario_id = ? AND mes_referencia = ?");
        $stmt2->execute([$_SESSION['user_id'], $mes_referencia]);
        $cobranca = $stmt2->fetch(PDO::FETCH_ASSOC);
        if ($cobranca && $cobranca['status'] === 'pago') {
            redirect('dashboard.php');
        } else {
            session_destroy();
            redirect('login_profissional.php?error=cobranca_pendente');
        }
    }
    // Se não estiver liberado, faz logout
    session_destroy();
}

// Mensagem de bloqueio vinda de outro local (ex: dashboard)
$error = '';
if (isset($_GET['error']) && $_GET['error'] == 'acesso_bloqueado') {
    $error = 'Seu acesso foi bloqueado pelo administrador.';
}
if (isset($_GET['error']) && $_GET['error'] == 'cobranca_pendente') {
    $error = 'Seu pagamento deste mês não foi identificado. Entre em contato com o administrador.';
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    // Verify CSRF token
    if (!verifyCSRFToken($csrf_token)) {
        $error = 'Token de segurança inválido.';
    } elseif (empty($username) || empty($password)) {
        $error = 'Por favor, preencha todos os campos.';
    } else {
        // Busca usuário pelo username
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Usuário ou senha inválidos. Tente novamente.';
        } elseif (!$user['aprovado']) {
            $error = 'Seu acesso ainda não foi liberado pelo administrador.';
        } else {
            // Verifica cobrança paga do mês vigente antes de liberar acesso
            $mes_referencia = date('Y-m-01');
            $stmt2 = $db->prepare("SELECT status FROM cobrancas WHERE usuario_id = ? AND mes_referencia = ?");
            $stmt2->execute([$user['id'], $mes_referencia]);
            $cobranca = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($cobranca && $cobranca['status'] === 'pago') {
                // Login OK
                $_SESSION['user_id'] = $user['id'];
                redirect('dashboard.php', 'Login realizado com sucesso!');
            } else {
                $error = "Seu pagamento deste mês não foi identificado. Entre em contato com o administrador.";
            }
        }
    }
}

// Set page variables
$page_title = 'Login';
$css_files = ['login.css'];
$show_nav = false;

// Include header
require_once 'includes/header.php';
?>

<div class="login-container">
    <h2>Entrar</h2>
    
    <?php if ($error): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>
    
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        
        <p>
            <label for="id_username">Usuário:</label>
            <input type="text" name="username" id="id_username" required 
                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
        </p>
        
        <p>
            <label for="id_password">Senha:</label>
            <input type="password" name="password" id="id_password" required>
        </p>
        
        <div class="button-group">
            <button type="submit" class="btn-enter">Entrar</button>
            <button type="button" class="btn-back" onclick="goBack()">Voltar</button>
        </div>
    </form>
</div>

<script>
    $(document).ready(function() {
        $(".error").hide().fadeIn(1000);

        window.goBack = function() {
            if (confirm("Tem certeza de que deseja voltar sem fazer login?")) {
                window.location.href = "index.php";
            }
        };
    });
</script>

<?php require_once 'includes/footer.php'; ?>