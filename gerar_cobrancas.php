<?php
require_once 'includes/functions.php';
$db = db();

$valor_cobranca = $db->fetch("SELECT valor FROM configuracoes WHERE chave='valor_mensalidade'")['valor'];
$mes_referencia = date('Y-m-01'); // Ex: '2025-09-01'

// Busca todos os profissionais aprovados
$usuarios = $db->fetchAll("SELECT id FROM users WHERE aprovado=1");

// Para cada profissional, cria uma cobrança se ainda não existir para o mês atual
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