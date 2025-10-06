<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once 'includes/functions.php';
$db = db();

if (empty($_SESSION['admin_aprovador'])) {
    header('Location: admin_login.php');
    exit;
}

$cadastro_erro = "";
$cadastro_sucesso = false;

// Cadastro de profissional
if (isset($_POST['cadastrar_profissional'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $cpf = trim($_POST['cpf'] ?? '');
    $crp = trim($_POST['crp'] ?? '');
    $profissao = trim($_POST['profissao'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');
    $telefone = trim($_POST['telefone'] ?? '');
    $contrato_tipo = $_POST['contrato_tipo'] ?? 'mensal';
    $valor_mensalidade_ind = floatval($_POST['valor_mensalidade_ind'] ?? 0);

    if (!$username || !$email || !$password || !$first_name || !$last_name || !$cpf || !$crp || !$profissao || !$endereco || !$telefone || !$valor_mensalidade_ind) {
        $cadastro_erro = "Todos os campos são obrigatórios.";
    } else {
        $stmt = $db->prepare("SELECT id FROM users WHERE username=? OR email=? OR cpf=?");
        $stmt->execute([$username, $email, $cpf]);
        if ($stmt->fetchColumn()) {
            $cadastro_erro = "Usuário, e-mail ou CPF já cadastrado!";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users 
                (username, email, password, first_name, last_name, cpf, crp, profissao, endereco, telefone, aprovado, is_active, date_joined, contrato_tipo, valor_mensalidade, data_liberacao, data_expiracao) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, NOW(), ?, ?, NOW(), NULL)");
            $stmt->execute([
                $username, $email, $hash, $first_name, $last_name, $cpf, $crp, $profissao, $endereco, $telefone, $contrato_tipo, $valor_mensalidade_ind
            ]);
            $cadastro_sucesso = true;
        }
    }
}

// Atualiza mensalidade
if (isset($_POST['atualizar_mensalidade'])) {
    $id = intval($_POST['id']);
    $valor = floatval($_POST['novo_valor']);
    $db->prepare("UPDATE users SET valor_mensalidade=? WHERE id=?")->execute([$valor, $id]);
}

// Atualiza expiração
if (isset($_POST['atualizar_expiracao'])) {
    $id = intval($_POST['id']);
    $nova_data = $_POST['nova_data_expiracao'];
    $db->prepare("UPDATE users SET data_expiracao=? WHERE id=?")->execute([$nova_data, $id]);
}

// Aprova usuário
if (isset($_POST['aprovar'])) {
    $id = intval($_POST['id']);
    $db->prepare("UPDATE users SET aprovado=1, data_liberacao=NOW() WHERE id=?")->execute([$id]);
    $user_exp = $db->query("SELECT data_expiracao FROM users WHERE id=$id")->fetchColumn();
    if (empty($user_exp)) {
        // Aqui apenas libera o usuário
    }
    $valor_mensalidade = $db->query("SELECT valor_mensalidade FROM users WHERE id=$id")->fetchColumn();
    $mes_referencia = date('Y-m-01');
    $existe = $db->prepare("SELECT id FROM cobrancas WHERE usuario_id=? AND mes_referencia=?");
    $existe->execute([$id, $mes_referencia]);
    if (!$existe->fetchColumn()) {
        $db->prepare("INSERT INTO cobrancas (usuario_id, mes_referencia, valor) VALUES (?, ?, ?)")->execute([$id, $mes_referencia, $valor_mensalidade]);
    }
}

// Reprova usuário
if (isset($_POST['reprovar'])) {
    $id = intval($_POST['id']);
    $db->prepare("UPDATE users SET aprovado=0 WHERE id=?")->execute([$id]);
}

// Marcar cobrança como paga
if (isset($_POST['marcar_pago']) && isset($_POST['cobranca_id'])) {
    $cobranca_id = intval($_POST['cobranca_id']);
    $db->prepare("UPDATE cobrancas SET status='pago', data_pagamento=NOW() WHERE id=?")->execute([$cobranca_id]);
}

// Busca todos usuários
$usuarios = $db->query("SELECT * FROM users ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

// Bloqueio automático por expiração
foreach ($usuarios as $k => $user) {
    if (!empty($user['data_expiracao']) && strtotime($user['data_expiracao']) < strtotime(date('Y-m-d'))) {
        if ($user['aprovado']) {
            $db->prepare("UPDATE users SET aprovado=0 WHERE id=?")->execute([$user['id']]);
            $usuarios[$k]['aprovado'] = 0;
        }
    }
}

$cobrancas = $db->query("SELECT * FROM cobrancas ORDER BY mes_referencia DESC, usuario_id")->fetchAll(PDO::FETCH_ASSOC);

// Busca quantidade de pacientes por profissional
$pacientes_por_prof = [];
foreach ($db->query("SELECT usuario_id, COUNT(*) as total FROM pacientes GROUP BY usuario_id") as $row) {
    $pacientes_por_prof[$row['usuario_id']] = $row['total'];
}

function getCobrancasUsuario($cobrancas, $user_id) {
    $lista = [];
    foreach ($cobrancas as $c) {
        if ($c['usuario_id'] == $user_id) $lista[] = $c;
    }
    return $lista;
}
unset($user); // Limpa referência após o foreach, se usou foreach por referência
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo</title>
    <link rel="stylesheet" href="static/css/admin.css">
    <style>
    body {
        background: linear-gradient(90deg, #fbe7a8 30%, #fff 50%, #fbe7a8 70%);
    }
    .admin-panel-container {
        max-width: 1100px;
        margin: 24px auto;
        background: #fff;
        border-radius: 18px;
        box-shadow: 0 8px 32px #0002;
        padding: 32px 16px 24px 16px;
    }
    h2 {
        text-align: center;
        color: #a28ad6;
        font-weight: bold;
        margin-bottom: 24px;
    }
    table.admin-table {
        width: 100%;
        border-radius: 16px;
        overflow: hidden;
        background: #eaffee;
        margin-bottom: 32px;
        border-collapse: separate;
        border-spacing: 0;
        box-shadow: 0 2px 12px #0001;
    }
    table.admin-table th {
        background: linear-gradient(90deg, #ffd6ec 0, #ffedd6 100%);
        color: #a28ad6;
        font-weight: 600;
        padding: 14px 8px;
        font-size: 1.08em;
        text-align: left;
        border-bottom: 2px solid #fbe7a8;
    }
    table.admin-table td {
        padding: 12px 8px;
        font-size: 1em;
        vertical-align: middle;
        border-bottom: 1px solid #eaeaea;
        background: #f7fff7;
        max-width: 200px;
        word-break: break-word;
        white-space: normal;
    }
    .linha-prof.aprovado {
        background-color: #f7fff7;
    }
    .linha-prof.pendente {
        background-color: #fff8f8;
    }
    .detalhe-link {
        color: #245488;
        text-decoration: underline;
        cursor: pointer;
        font-weight: 500;
        display: inline-block;
        max-width: 160px;
        overflow-wrap: break-word;
        word-break: break-word;
    }
    .inline-form {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 0;
    }
    .mensal-input, .exp-input {
        width: 72px;
        padding: 4px 6px;
        font-size: 1em;
        margin: 0;
        border-radius: 4px;
        border: 1px solid #bdbdbd;
        background: #fff;
    }
    .btn-admin, .btn-salvar, .btn-salvar-exp {
        background: linear-gradient(90deg,#ffd6ec 0,#ffedd6 100%);
        color: #245488;
        border: none;
        border-radius: 5px;
        font-weight: 600;
        padding: 6px 14px;
        font-size: 1em;
        margin: 0;
        transition: background 0.3s;
        cursor: pointer;
    }
    .btn-admin.btn-reprovar {
        background: #f15c7a;
        color: #fff;
        margin-left: 8px;
        padding: 6px 14px;
    }
    .btn-admin.btn-logout {
        margin-top: 32px;
        background: #a28ad6;
        color: #fff;
    }
    .cadastro-bloco {
        background:#fff; max-width:520px; margin:32px auto; padding:32px; border-radius:10px; box-shadow:0 6px 24px #0001;
    }
    .cadastro-bloco label { font-weight:500; margin-top:16px; display:block; }
    .cadastro-bloco input, .cadastro-bloco select { width:100%; padding:8px; margin-bottom:12px; border-radius:5px; border:1px solid #d3d3d3;}
    .cadastro-bloco .btn-cadastrar { background:#245488; color:#fff; border:none; border-radius:6px; padding:10px 24px; cursor:pointer;}
    .cadastro-bloco .mensagem { max-width:500px; margin:10px auto; text-align:center; }
    .cadastro-bloco .erro { color:red; margin-bottom:12px;}
    .cadastro-bloco .sucesso { color:green; margin-bottom:12px;}
    .modal-detalhe {
        display: none;
        position: fixed;
        z-index: 9999;
        left: 0; top: 0;
        width: 100vw; height: 100vh;
        background: rgba(0,0,0,0.5);
        overflow-x: hidden;
        overflow-y: auto;
    }
    .modal-body-detalhe {
        background: #fff;
        width: 95vw;
        max-width: 540px;
        margin: 64px auto;
        padding: 38px 24px 24px 24px;
        border-radius: 16px;
        box-shadow: 0 8px 32px #0005;
        position: relative;
        max-height: 90vh;
        overflow-y: auto;
    }
    .close-modal-detalhe {
        position: absolute;
        right: 18px; top: 12px;
        font-size: 2em;
        color: #888;
        cursor: pointer;
    }
    .modal-body-detalhe h3 { margin-top:22px; margin-bottom:10px; color:#245488; }
    .modal-body-detalhe label { font-weight:500; margin-top:6px; }
    .modal-body-detalhe div { margin-bottom:8px; }
    @media (max-width: 800px) {
        .admin-panel-container { padding: 7vw 3vw; }
        table.admin-table th, table.admin-table td { font-size: 0.95em; }
        .cadastro-bloco { padding: 4vw 2vw; max-width: 98vw;}
        .modal-body-detalhe { max-width: 98vw; }
    }
    </style>
    <script>
        function openDetalhe(id) {
            var modal = document.getElementById('modalDetalhe_' + id);
            if (modal) modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }
        function closeDetalhe(id) {
            var modal = document.getElementById('modalDetalhe_' + id);
            if (modal) modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    </script>
</head>
<body>
<div class="admin-panel-container">
    <h2>Painel de Profissionais e Cobranças</h2>
    <table class="admin-table">
        <tr>
            <th>Nome</th>
            <th>Status</th>
            <th>Mensalidade</th>
            <th>Contrato</th>
            <th>Pacientes</th>
            <th>Cobranças</th>
            <th>Expiração</th>
            <th>Ações</th>
        </tr>
        <?php foreach ($usuarios as $user): ?>
            <?php
            $pac_total = $pacientes_por_prof[$user['id']] ?? 0;
            $expirada = (!empty($user['data_expiracao']) && strtotime($user['data_expiracao']) < strtotime(date('Y-m-d')));
            ?>
            <tr class="linha-prof <?= $user['aprovado'] ? 'aprovado' : 'pendente' ?>">
                <td>
                    <span class="detalhe-link" onclick="event.stopPropagation(); openDetalhe(<?= $user['id'] ?>)">
                        <?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?>
                    </span>
                </td>
                <td><?= $user['aprovado'] ? "Liberado" : "Bloqueado" ?></td>
                <td>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="id" value="<?= $user['id'] ?>">
                        <input type="number" class="mensal-input" step="0.01" name="novo_valor" value="<?= htmlspecialchars($user['valor_mensalidade'] ?? '') ?>">
                        <button type="submit" name="atualizar_mensalidade" class="btn-admin btn-salvar">Salvar</button>
                    </form>
                </td>
                <td><?= ($user['contrato_tipo'] == 'anual') ? "Anual" : "Mensal" ?></td>
                <td><?= $pac_total ?></td>
                <td>
                    <?php
                    $cobs = getCobrancasUsuario($cobrancas, $user['id']);
                    foreach ($cobs as $cobranca): ?>
                        <div style="font-size:11px; margin-bottom:3px;">
                            <?= date('m/Y', strtotime($cobranca['mes_referencia'])) ?>:
                            <b>R$<?= number_format($cobranca['valor'], 2, ',', '.') ?></b>
                            <?= $cobranca['status'] == 'pago' ? '<span style="color:green;">Pago</span>' : '<span style="color:red;">Pendente</span>' ?>
                            <?php if ($cobranca['status'] == 'pendente'): ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="cobranca_id" value="<?= $cobranca['id'] ?>">
                                    <button type="submit" name="marcar_pago" class="btn-admin" style="padding:2px 8px; font-size:11px;">Pagar</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </td>
                <td>
                    <?php
                    if (($user['aprovado'] && !$expirada) && !empty($user['data_expiracao'])) {
                        echo date("d/m/Y", strtotime($user['data_expiracao']));
                    } else {
                        ?>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                            <input type="date" class="exp-input" name="nova_data_expiracao" value="">
                            <button type="submit" name="atualizar_expiracao" class="btn-admin btn-salvar-exp">Salvar Exp.</button>
                        </form>
                        <?php
                    }
                    ?>
                </td>
                <td>
                    <?php if (!$user['aprovado']): ?>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                            <button type="submit" name="aprovar" class="btn-admin">Liberar</button>
                        </form>
                    <?php else: ?>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="id" value="<?= $user['id'] ?>">
                            <button type="submit" name="reprovar" class="btn-admin btn-reprovar">Bloquear</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <!-- Modal de detalhes do profissional -->
            <div id="modalDetalhe_<?= $user['id'] ?>" class="modal-detalhe" onclick="if(event.target==this)closeDetalhe(<?= $user['id'] ?>)">
                <div class="modal-body-detalhe">
                    <span class="close-modal-detalhe" onclick="closeDetalhe(<?= $user['id'] ?>)">&times;</span>
                    <h3>Dados Pessoais</h3>
                    <label>Nome:</label> <div><?= htmlspecialchars(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></div>
                    <label>E-mail:</label> <div><?= htmlspecialchars($user['email'] ?? '') ?></div>
                    <label>CPF:</label> <div><?= htmlspecialchars($user['cpf'] ?? '') ?></div>
                    <label>CRP:</label> <div><?= htmlspecialchars($user['crp'] ?? '') ?></div>
                    <h3>Profissional</h3>
                    <label>Profissão:</label> <div><?= htmlspecialchars($user['profissao'] ?? '') ?></div>
                    <label>Endereço profissional:</label> <div><?= htmlspecialchars($user['endereco'] ?? '') ?></div>
                    <label>Telefone/WhatsApp:</label> <div><?= htmlspecialchars($user['telefone'] ?? '') ?></div>
                    <h3>Contrato</h3>
                    <label>Tipo:</label> <div><?= ($user['contrato_tipo'] == 'anual') ? "Anual" : "Mensal" ?></div>
                    <label>Mensalidade:</label> <div>R$<?= number_format($user['valor_mensalidade'] ?? 0,2,',','.') ?></div>
                    <label>Qtd. Pacientes:</label> <div><?= $pac_total ?></div>
                    <h3>Controle de Liberação</h3>
                    <label>Data de Liberação:</label> <div><?= htmlspecialchars($user['data_liberacao'] ?? '') ?></div>
                    <label>Data de Expiração:</label> <div>
                        <?php
                        if (($user['aprovado'] && !$expirada) && !empty($user['data_expiracao'])) {
                            echo date("d/m/Y", strtotime($user['data_expiracao']));
                        } else {
                            ?>
                            <form method="post" class="inline-form">
                                <input type="hidden" name="id" value="<?= $user['id'] ?>">
                                <input type="date" class="exp-input" name="nova_data_expiracao" value="">
                                <button type="submit" name="atualizar_expiracao" class="btn-admin btn-salvar-exp">Salvar Exp.</button>
                            </form>
                            <?php
                        }
                        ?>
                    </div>
                    <label>Status:</label> <div><?= $user['aprovado'] ? "Liberado" : "Bloqueado" ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </table>

    <!-- Formulário de cadastro abaixo da tabela -->
    <div class="cadastro-bloco">
        <h2>Cadastro de novos profissionais</h2>
        <h3>Preencha o formulário abaixo</h3>
        <?php if ($cadastro_erro): ?>
            <div class="mensagem erro"><?= htmlspecialchars($cadastro_erro ?? '') ?></div>
        <?php elseif ($cadastro_sucesso): ?>
            <div class="mensagem sucesso">Profissional cadastrado com sucesso!</div>
        <?php endif; ?>
        <form method="post" autocomplete="off">
            <input type="hidden" name="cadastrar_profissional" value="1">
            <label>Usuário:</label>
            <input type="text" name="username" required>
            <label>E-mail:</label>
            <input type="email" name="email" required>
            <label>Senha:</label>
            <input type="password" name="password" required>
            <label>Nome:</label>
            <input type="text" name="first_name" required>
            <label>Sobrenome:</label>
            <input type="text" name="last_name" required>
            <label>CPF:</label>
            <input type="text" name="cpf" required>
            <label>CRP:</label>
            <input type="text" name="crp" required>
            <label>Profissão:</label>
            <input type="text" name="profissao" required>
            <label>Endereço profissional:</label>
            <input type="text" name="endereco" required>
            <label>Telefone/WhatsApp:</label>
            <input type="text" name="telefone" required>
            <label>Tipo de contrato:</label>
            <select name="contrato_tipo" required>
                <option value="mensal">Mensal</option>
                <option value="anual">Anual</option>
            </select>
            <label>Mensalidade (R$):</label>
            <input type="number" step="0.01" name="valor_mensalidade_ind" required>
            <button type="submit" class="btn-cadastrar" style="margin-top:12px;">Cadastrar Profissional</button>
        </form>
    </div>
    <a href="admin_logout.php" class="btn-admin btn-logout">Sair do Painel</a>
</div>
</body>
</html>