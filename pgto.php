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

// Dados do usuário
$stmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "Usuário não encontrado.";
    exit;
}

// Pagamentos do usuário
$stmt = $db->prepare("SELECT * FROM cobrancas WHERE usuario_id=? ORDER BY mes_referencia DESC");
$stmt->execute([$user_id]);
$cobrancas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Verifica se existe algum pagamento de teste
$tem_teste = false;
foreach ($cobrancas as $c) {
    // Ajuste conforme seu banco: use 'tipo' == 'teste' ou 'is_teste' == 1
    if (
        (isset($c['tipo']) && $c['tipo'] == 'teste') ||
        (isset($c['is_teste']) && $c['is_teste'])
    ) {
        $tem_teste = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Pagamentos</title>
    <link rel="stylesheet" href="static/css/admin.css">
    <style>
        body {
            background: linear-gradient(90deg, #fbe7a8 30%, #fff 50%, #fbe7a8 70%);
        }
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
        .usuario-nome-amarelo {
            color: #fbe700 !important;
            background: none !important;
            font-weight: bold;
        }
        .data-exp {
            font-size: 1.1em;
            margin: 18px 0;
            padding: 10px;
            background: #fbe7a8;
            border-radius: 8px;
            color: #245488;
            text-align: center;
        }
        .pag-table {
            width: 100%;
            border-radius: 12px;
            background: #eaffee;
            margin-bottom: 32px;
            border-collapse: separate;
            border-spacing: 0;
            box-shadow: 0 2px 12px #0001;
        }
        .pag-table th, .pag-table td {
            padding: 12px 8px;
            font-size: 1em;
            vertical-align: middle;
            border-bottom: 1px solid #eaeaea;
            background: #f7fff7;
        }
        .pag-table th {
            background: linear-gradient(90deg, #ffd6ec 0, #ffedd6 100%);
            color: #a28ad6;
            font-weight: 600;
        }
        .pago { color: green; font-weight: 600;}
        .pendente { color: red; font-weight: 600;}
        .teste-badge {
            background: #fbe700;
            color: #444;
            border-radius: 6px;
            padding: 2px 8px;
            font-size: 0.93em;
            font-weight: bold;
            margin-left: 8px;
            border: 1px solid #e6d600;
            display: inline-block;
        }
    </style>
</head>
<body>
<div class="painel-user">
    <h2>
      <span class="<?= $tem_teste ? 'usuario-nome-amarelo' : '' ?>">
        <?= htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) ?>
      </span>
    </h2>
    <div class="data-exp">
        <strong>Data de Expiração:</strong>
        <?php
        if (!empty($user['data_expiracao'])) {
            echo date("d/m/Y", strtotime($user['data_expiracao']));
        } else {
            echo "Não definida";
        }
        ?>
    </div>
    <table class="pag-table">
        <tr>
            <th>Mês de Referência</th>
            <th>Valor</th>
            <th>Status</th>
            <th>Tipo</th>
            <th>Data do Pagamento</th>
        </tr>
        <?php foreach ($cobrancas as $c): ?>
            <?php
            // Detecta se é teste
            $is_teste = (isset($c['tipo']) && $c['tipo'] == 'teste') || (isset($c['is_teste']) && $c['is_teste']);
            ?>
            <tr>
                <td><?= date('m/Y', strtotime($c['mes_referencia'])) ?></td>
                <td>R$<?= number_format($c['valor'], 2, ',', '.') ?></td>
                <td class="<?= $c['status'] == 'pago' ? 'pago' : 'pendente' ?>">
                    <?= ($c['status'] == 'pago') ? 'Pago' : 'Pendente' ?>
                </td>
                <td>
                    <?php if ($is_teste): ?>
                        <span class="teste-badge">Teste</span>
                    <?php else: ?>
                        Normal
                    <?php endif; ?>
                </td>
                <td>
                    <?= $c['status'] == 'pago' && !empty($c['data_pagamento']) ? date('d/m/Y', strtotime($c['data_pagamento'])) : '-' ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (count($cobrancas) == 0): ?>
            <tr><td colspan="5" style="text-align:center;">Nenhuma cobrança encontrada.</td></tr>
        <?php endif; ?>
    </table>
    <a href="dashboard.php" class="btn-admin btn-logout" style="display:block;text-align:center;">Voltar</a>
</div>
</body>
</html>