<?php
// Função de conexão PDO
function getDB() {
    $host = 'localhost';
    $db   = 'josdevco_db_saude';
    $user = 'josdevco_db_saude';
    $pass = 'Bento121021@';
    $charset = 'utf8mb4';
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    try {
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        return $pdo;
    } catch (PDOException $e) {
        die('Erro ao conectar: ' . $e->getMessage());
    }
}

if (session_status() === PHP_SESSION_NONE) session_start();
$db = getDB();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Busca dados do profissional
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Busca dados do paciente
$paciente_id = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM pacientes WHERE id = ?");
$stmt->execute([$paciente_id]);
$paciente = $stmt->fetch(PDO::FETCH_ASSOC);

// Dados do profissional
$profissional_nome = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
$profissional_crp = $user['crp'] ?? '02/22908';
$profissional_profissao = $user['profissao'] ?? 'Psicóloga';
$profissional_endereco = $user['endereco'] ?? '';
$profissional_email = $user['email'] ?? '';
$profissional_telefone = $user['telefone'] ?? '';

// Dados do paciente
$paciente_nome = $paciente['nome'] ?? '';
$paciente_cpf = $paciente['cpf'] ?? '';
$paciente_endereco = $paciente['endereco'] ?? '';
$paciente_email = $paciente['email'] ?? '';
$paciente_telefone = $paciente['telefone'] ?? '';

// Variáveis editáveis via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valor_sessao = htmlspecialchars($_POST['valor_sessao']);
    $duracao_sessao = htmlspecialchars($_POST['duracao_sessao']);
    $modalidade = htmlspecialchars($_POST['modalidade']);
    $forma_pagamento = htmlspecialchars($_POST['forma_pagamento']);
    $cidade = htmlspecialchars($_POST['cidade']);
} else {
    $valor_sessao = "120";
    $duracao_sessao = "50";
    $modalidade = "Presencial";
    $forma_pagamento = "PIX";
    $cidade = "Recife";
}
$data_atual = date('d/m/Y');
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Contrato de Serviços Psicológicos</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f2f4f7;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 40px auto;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(0,0,0,0.05);
            padding: 40px 32px 32px 32px;
        }
        h2 {
            text-align: center;
            margin-bottom: 32px;
            color: #245488;
            font-weight: 600;
        }
        .dados-bloco {
            background: #f6fafd;
            border-radius: 7px;
            padding: 20px;
            margin-bottom: 24px;
            border: 1px solid #e3e6ed;
        }
        .dados-bloco strong {
            color: #1a3e68;
        }
        .contrato-content h4 {
            color: #245488;
            margin-top: 24px;
            font-size: 1.1em;
        }
        .contrato-content p {
            margin-bottom: 16px;
            color: #222;
        }
        .form-edit {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 32px;
            align-items: center;
        }
        .form-edit label {
            margin-bottom: 4px;
            font-weight: 500;
        }
        .form-edit input,
        .form-edit select {
            padding: 7px 10px;
            border-radius: 5px;
            border: 1px solid #c4cad3;
        }
        .form-edit .btn-gerar {
            background: #245488;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 8px 22px;
            font-size: 1em;
            cursor: pointer;
            transition: background .2s;
            margin-top: 20px;
        }
        .form-edit .btn-gerar:hover {
            background: #1a3e68;
        }
        .print-btn {
            background: #1a3e68;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 8px 22px;
            font-size: 1em;
            cursor: pointer;
            margin-bottom: 20px;
            display: block;
        }
        @media print {
            .print-btn, .form-edit { display: none !important; }
            body { background: #fff; }
            .container { box-shadow: none; border: none;}
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($_SERVER['REQUEST_METHOD'] !== 'POST'): ?>
            <form class="form-edit" method="post">
                <div>
                    <label for="valor_sessao">Valor por sessão (R$):</label><br>
                    <input type="number" step="0.01" min="0" name="valor_sessao" id="valor_sessao" value="<?php echo $valor_sessao; ?>" required>
                </div>
                <div>
                    <label for="duracao_sessao">Duração (min.):</label><br>
                    <input type="number" min="10" name="duracao_sessao" id="duracao_sessao" value="<?php echo $duracao_sessao; ?>" required>
                </div>
                <div>
                    <label for="modalidade">Modalidade:</label><br>
                    <select name="modalidade" id="modalidade">
                        <option value="Presencial" <?php if($modalidade=="Presencial") echo "selected"; ?>>Presencial</option>
                        <option value="Online" <?php if($modalidade=="Online") echo "selected"; ?>>Online</option>
                    </select>
                </div>
                <div>
                    <label for="forma_pagamento">Forma de pagamento:</label><br>
                    <input type="text" name="forma_pagamento" id="forma_pagamento" value="<?php echo $forma_pagamento; ?>" required>
                </div>
                <div>
                    <label for="cidade">Cidade (Foro):</label><br>
                    <input type="text" name="cidade" id="cidade" value="<?php echo $cidade; ?>" required>
                </div>
                <button class="btn-gerar" type="submit">Gerar Contrato</button>
            </form>
        <?php endif; ?>

        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <button class="print-btn" onclick="window.print()">Imprimir Contrato</button>
            <div class="contrato-content">
                <h2>CONTRATO DE PRESTAÇÃO DE SERVIÇOS PSICOLÓGICOS</h2>

                <div class="dados-bloco">
                    <strong>CONTRATADA:</strong><br>
                    Nome: <?php echo htmlspecialchars($profissional_nome); ?><br>
                    CRP-PE: <?php echo htmlspecialchars($profissional_crp); ?><br>
                    Profissão: <?php echo htmlspecialchars($profissional_profissao); ?><br>
                    Endereço profissional: <?php echo htmlspecialchars($profissional_endereco); ?><br>
                    E-mail: <?php echo htmlspecialchars($profissional_email); ?><br>
                    Telefone/WhatsApp: <?php echo htmlspecialchars($profissional_telefone); ?>
                </div>
                <div class="dados-bloco">
                    <strong>CONTRATANTE (CLIENTE/PACIENTE):</strong><br>
                    Nome: <?php echo htmlspecialchars($paciente_nome); ?><br>
                    CPF: <?php echo htmlspecialchars($paciente_cpf); ?><br>
                    Endereço: <?php echo htmlspecialchars($paciente_endereco); ?><br>
                    E-mail: <?php echo htmlspecialchars($paciente_email); ?><br>
                    Telefone: <?php echo htmlspecialchars($paciente_telefone); ?>
                </div>
                <h4>CLÁUSULA 1 – DO OBJETO</h4>
                <p>O presente contrato tem por objeto a prestação de serviços psicológicos pela CONTRATADA à CONTRATANTE, consistindo em:<br>
                    Psicoterapia Individual;<br>
                    Avaliação Psicológica;<br>
                    Atendimento Psicológico <?php echo ($modalidade == "Online") ? "Online, conforme Resolução CFP nº 11/2018." : "Presencial"; ?>
                </p>
                <h4>CLÁUSULA 2 – DAS RESPONSABILIDADES E ÉTICA PROFISSIONAL</h4>
                <p>A CONTRATADA se compromete a atuar conforme o Código de Ética Profissional do Psicólogo, garantindo:<br>
                - Sigilo profissional sobre todas as informações obtidas durante o processo terapêutico;<br>
                - Respeito à dignidade, liberdade e direitos do contratante;<br>
                - Não discriminação de qualquer natureza;<br>
                - Atuação técnica e cientificamente fundamentada.</p>
                <h4>CLÁUSULA 3 – DA FREQUÊNCIA E DURAÇÃO</h4>
                <p>As sessões ocorrerão com a frequência de 1 (uma) vez por semana, com duração aproximada de <?php echo htmlspecialchars($duracao_sessao); ?> minutos cada.<br>
                As partes poderão ajustar nova frequência, duração ou modalidade, mediante acordo prévio e por escrito.</p>
                <h4>CLÁUSULA 4 – DO LOCAL E MODALIDADE</h4>
                <p>
                    <?php if($modalidade == "Presencial"): ?>
                        Os atendimentos ocorrerão presencialmente, no endereço profissional da CONTRATADA.
                    <?php else: ?>
                        Os atendimentos ocorrerão online, por meio de plataforma segura e sigilosa, de acordo com a Resolução CFP nº 11/2018 e nº 04/2020.
                    <?php endif; ?>
                </p>
                <h4>CLÁUSULA 5 – DOS HONORÁRIOS</h4>
                <p>O valor de cada sessão será de R$ <?php echo htmlspecialchars($valor_sessao); ?> reais, a ser pago por <?php echo htmlspecialchars($forma_pagamento); ?>.<br>
                O pagamento deverá ser realizado antes ou imediatamente após cada sessão, salvo acordo diferente registrado por escrito entre as partes.</p>
                <h4>CLÁUSULA 6 – DAS POLÍTICAS DE CANCELAMENTO E REMARCAÇÃO</h4>
                <p>Em caso de cancelamento ou ausência, a CONTRATANTE deverá comunicar com antecedência mínima de 24 (vinte e quatro) horas.<br>
                Caso contrário, será cobrado o valor integral da sessão, visto que o horário foi reservado exclusivamente para o contratante.<br>
                Remarcações podem ser realizadas mediante aviso prévio e disponibilidade de agenda.</p>
                <h4>CLÁUSULA 7 – DA CONFIDENCIALIDADE</h4>
                <p>Todas as informações compartilhadas durante o atendimento são estritamente confidenciais, conforme o Art. 9º do Código de Ética Profissional do Psicólogo.<br>
                Exceções à quebra de sigilo só ocorrerão nos casos previstos em lei ou situações de risco iminente à vida ou à integridade do contratante ou de terceiros.</p>
                <h4>CLÁUSULA 8 – DA DURAÇÃO DO CONTRATO</h4>
                <p>O presente contrato entra em vigor na data da assinatura e permanecerá válido enquanto perdurar a prestação de serviços, podendo ser rescindido por qualquer das partes mediante aviso prévio de 7 (sete) dias.</p>
                <h4>CLÁUSULA 9 – DA RESCISÃO</h4>
                <p>A qualquer tempo, o contrato poderá ser rescindido por iniciativa de qualquer das partes, sem ônus, desde que comunicado com antecedência mínima de 7 (sete) dias.<br>
                Os atendimentos já realizados deverão ser devidamente quitados.</p>
                <h4>CLÁUSULA 10 – DO FORO</h4>
                <p>Fica eleito o Foro da Comarca de <?php echo htmlspecialchars($cidade); ?>, Estado de Pernambuco, para dirimir quaisquer dúvidas oriundas deste contrato, com renúncia a qualquer outro por mais privilegiado que seja.</p>
                <br>
                <p>E, por estarem assim justas e contratadas, firmam o presente instrumento em duas vias de igual teor, juntamente com as testemunhas.</p>
                <p>Local e data: <?php echo htmlspecialchars($cidade); ?>, <?php echo htmlspecialchars($data_atual); ?></p>
                <br><br>
                <p>_____________________________________________<br>
                <?php echo htmlspecialchars($profissional_nome); ?><br>
                CRP-PE <?php echo htmlspecialchars($profissional_crp); ?></p>
                <br><br>
                <p>_____________________________________________<br>
                <?php echo htmlspecialchars($paciente_nome); ?><br>
                CPF: <?php echo htmlspecialchars($paciente_cpf); ?></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>