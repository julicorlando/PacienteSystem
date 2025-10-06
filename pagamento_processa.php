<?php
require_once 'includes/functions.php';
session_start();
$db = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Acesso inválido.";
    exit;
}

if (!isset($_SESSION['user_id'])) {
    redirect('login.php');
    exit;
}

// Busca dados do usuário na tabela users
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "Usuário não encontrado.";
    exit;
}

// Recebe dados do formulário
$plano = $_POST['plano'] ?? '';
$metodo = $_POST['metodo_pagamento'] ?? '';
if (!$plano || !$metodo) {
    echo "Dados do pagamento incompletos.";
    exit;
}

// Corrige valores (em centavos)
if ($plano === 'mensal') {
    $valor = 10000; // R$100,00
} elseif ($plano === 'anual') {
    $valor = 100000; // R$1000,00
} else {
    echo "Plano inválido.";
    exit;
}

// Dados para API
$token = 'e47374d5-b09a-47e5-948d-a4d6ab587620693e36a945078f6e8458f0d9c5dda4a7212d-5b45-4bcf-bc40-8df641ffb337'; // Token fornecido
$url = 'https://sandbox.api.pagseguro.com/checkout'; // Use sandbox para testes

switch (strtolower($metodo)) {
    case 'pix':        $tipo_pagseguro = 'PIX'; break;
    case 'boleto':     $tipo_pagseguro = 'BOLETO'; break;
    case 'cartao':
    case 'cartão':     $tipo_pagseguro = 'CREDIT_CARD'; break;
    default:
        echo "Método de pagamento inválido.";
        exit;
}

// Monta o nome completo do usuário (sem espaços duplicados)
$nome_profissional = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
if ($nome_profissional === '') $nome_profissional = $user['username'] ?? 'Profissional';

// E-mail do usuário
$email_profissional = $user['email'] ?? 'teste@email.com';

// CPF do usuário (somente números)
$cpf_profissional = isset($user['cpf']) ? preg_replace('/[^0-9]/', '', $user['cpf']) : '12345678909';

$data = [
    "reference_id" => "user_" . $user['id'] . "_" . time(),
    "description" => "Pagamento plano $plano",
    "amount" => [
        "value" => $valor,
        "currency" => "BRL"
    ],
    "payment_method" => [
        "type" => $tipo_pagseguro
    ],
    "customer" => [
        "name" => $nome_profissional,
        "email" => $email_profissional,
        "tax_id" => $cpf_profissional
    ]
];

$headers = [
    "Authorization: Bearer $token",
    "Content-Type: application/json"
];

// Exibe dados enviados e resposta da API (para diagnóstico do erro)
$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);

if ($response === false) {
    echo "Erro de comunicação com PagBank: " . curl_error($ch);
    curl_close($ch);
    exit;
}

curl_close($ch);

$result = json_decode($response, true);

// Exibe resposta completa da API para identificar o erro real
echo "<h2>Dados enviados:</h2><pre>";
print_r($data);
echo "</pre><h2>Resposta da API:</h2><pre>";
var_dump($response);
print_r($result);
echo "</pre>";

// Se funcionar, redireciona
if (isset($result['checkout_url'])) {
    header("Location: " . $result['checkout_url']);
    exit;
} else {
    echo "<h2>Erro ao criar cobrança:</h2><pre>" . print_r($result, true) . "</pre>";
}
?>