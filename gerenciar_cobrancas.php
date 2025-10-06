<?php
require_once 'includes/functions.php';
$db = getDB();

$valor_cobranca = 100.00; // Defina o valor mensal da cobrança

// Pega o mês de referência atual
$mes_referencia = date('Y-m-01'); // Ex: '2025-09-01'

// Busca todos os usuários ativos (profissionais liberados)
$usuarios = $db->fetchAll("SELECT id FROM users WHERE aprovado=1");

// Para cada usuário, cria uma cobrança se ainda não existir para o mês atual
foreach ($usuarios as $usuario) {
    $existe = $db->fetch("SELECT id FROM cobrancas WHERE usuario_id=? AND mes_referencia=?", [
        $usuario['id'], $mes_referencia
    ]);
    if (!$existe) {
        $db->execute("INSERT INTO cobrancas (usuario_id, mes_referencia, valor) VALUES (?, ?, ?)", [
            $usuario['id'], $mes_referencia, $valor_cobranca
        ]);
    }
}
echo "Cobranças mensais geradas com sucesso!";
?>