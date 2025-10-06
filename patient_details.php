<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Patient Details Page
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

// Get patient ID
$patient_id = intval($_GET['id'] ?? 0);

if (!$patient_id) {
    redirect('dashboard.php', 'Paciente n�o encontrado.', 'error');
}

// Get patient details (ensure it belongs to current user)
$stmtPac = $db->prepare("SELECT * FROM pacientes WHERE id = ? AND usuario_id = ?");
$stmtPac->execute([$patient_id, $user['id']]);
$paciente = $stmtPac->fetch(PDO::FETCH_ASSOC);
if (!$paciente) {
    redirect('dashboard.php', 'Paciente n�o encontrado.', 'error');
}

// Get patient payments
$stmtPag = $db->prepare("SELECT * FROM pagamentos WHERE paciente_id = ? ORDER BY data_pagamento DESC");
$stmtPag->execute([$patient_id]);
$pagamentos = $stmtPag->fetchAll(PDO::FETCH_ASSOC);

// Get patient files
$stmtArq = $db->prepare("SELECT * FROM arquivos WHERE paciente_id = ? ORDER BY data_upload DESC");
$stmtArq->execute([$patient_id]);
$arquivos = $stmtArq->fetchAll(PDO::FETCH_ASSOC);

// Handle evolution form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['conteudo'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $conteudo = sanitize($_POST['conteudo'] ?? '');

    if (verifyCSRFToken($csrf_token) && !empty($conteudo)) {
        $stmtEvo = $db->prepare("INSERT INTO evolucoes (paciente_id, conteudo) VALUES (?, ?)");
        try {
            $stmtEvo->execute([$patient_id, $conteudo]);
            redirect("patient_details.php?id=$patient_id", 'Evolu��o adicionada com sucesso!');
        } catch (Exception $e) {
            $error = 'Erro ao adicionar evolu��o: ' . $e->getMessage();
        }
    } else {
        $error = 'Erro: dados inv�lidos.';
    }
}

// Set page variables
$page_title = 'Detalhes do Paciente - ' . $paciente['nome'];
$css_files = ['detalhes.css'];
$body_class = 'homepage';
$show_nav = true;

// Include header
require_once 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($page_title); ?></title>
    <!-- Inclua seus CSS aqui -->
</head>
<body>

<!-- T�tulo da P�gina -->
<h2>Detalhes do Paciente</h2>

<!-- Informações do Paciente -->
<section class="patient-info">
    <h3>Informações do Paciente</h3>
    <table class="info-table">
        <tbody>
        <?php
        // Campos comuns (nãoo relacionados a menor tutelado)
        $fields_comuns = [
            'nome' => 'Nome',
            'telefone' => 'Telefone',
            'endereco' => 'Endereço',
            'data_nascimento' => 'Data de Nascimento',
            'cpf' => 'CPF',
            'sexo' => 'Sexo',
            'email' => 'Email',
            'estado_civil' => 'Estado Civil',
            'filhos' => 'Filhos',
            'filhos_quantidade' => 'Filhos Quantidade',
            'atendimento' => 'Psicoterapia Anterior',
            'atendimento_tipo_tempo_motivo' => 'Atendimento Tipo/Tempo/Motivo',
            'escolaridade' => 'Escolaridade',
            'trabalha_no_momento' => 'Trabalha no Momento',
            'profissao' => 'Profissão',
            'toma_algum_medicamento' => 'Toma Algum Medicamento',
            'qual_medicamento' => 'Qual Medicamento',
            'disponibilidade' => 'Disponibilidade',
            'rede_de_apoio' => 'Rede de Apoio',
            'contato_de_emergencia' => 'Contato de Emergência',
            'motivo_e_objetivo' => 'Motivo/Objetivo',
            'observacoes' => 'Observações',
            'created_at' => 'Criado em',
            'updated_at' => 'Atualizado em',
            'telefone_alternativo' => 'Telefone Alternativo',
            'possui_filhos' => 'Possui Filhos'
        ];

        // Campos específicos de menor tutelado
        $fields_menor_tutelado = [
            'menor_tutelado' => 'Menor Tutelado',
            'responsavel_nome' => 'Responsável Nome',
            'responsavel_cpf' => 'Responsável CPF',
            'responsavel_endereco' => 'Responsável Endereço',
            'responsavel_telefone' => 'Responsável Telefone',
            'responsavel_email' => 'Responsável Email',
            'responsavel_parentesco' => 'Responsável Parentesco',
            'tipo_atendimento_ofertado' => 'Tipo Atendimento Ofertado',
            'motivo_procura_queixa' => 'Motivo Procura/Queixa',
            'e_menor_tutelado' => 'É Menor/Tutelado',
            'motivo_procura_terapia' => 'Motivo Procura Terapia',
            'motivo_atendimento_defeito' => 'Motivo Atendimento Defeito',
            's_e_menor_tutelado' => 'Se Menor/Tutelado'
        ];

        // Se for menor tutelado, mostra todos os campos
        if (!empty($paciente['menor_tutelado']) && $paciente['menor_tutelado']) {
            $fields = $fields_comuns + $fields_menor_tutelado;
        } else {
            // Caso contrário, mostra apenas os campos comuns
            $fields = $fields_comuns;
        }

        foreach ($fields as $key => $label) {
            echo "<tr><td><strong>{$label}:</strong> ";
            if ($key == 'data_nascimento' || $key == 'created_at' || $key == 'updated_at') {
                echo !empty($paciente[$key]) ? formatDate($paciente[$key]) : '';
            } else {
                echo !empty($paciente[$key]) ? nl2br(htmlspecialchars($paciente[$key])) : '';
            }
            echo "</td></tr>";
        }
        ?>
        </tbody>
    </table>
</section>

<!-- Informa��es de Pagamento -->
<section class="payment-info">
    <h3>Informações de Pagamento</h3>
    <div class="pagamento-area">
        <h2>Pagamentos de <?php echo htmlspecialchars($paciente['nome']); ?></h2>
        <a href="payment_add.php?patient_id=<?php echo $paciente['id']; ?>" class="btn btn-primary">Adicionar Pagamento</a>
        <table class="info-table">
            <thead>
                <tr>
                    <th>Data do Pagamento</th>
                    <th>Forma de Pagamento</th>
                    <th>Tipo</th>
                    <th>Valor</th>
                    <th>Receita Saúde</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pagamentos)): ?>
                    <?php foreach ($pagamentos as $pagamento): ?>
                        <tr>
                            <td><?php echo formatDate($pagamento['data_pagamento']); ?></td>
                            <td><?php echo htmlspecialchars($pagamento['forma_pagamento']); ?></td>
                            <td><?php echo htmlspecialchars($pagamento['tipo_pagamento'] ?? 'Particular'); ?></td>
                            <td>
                                <strong><?php echo formatCurrency($pagamento['valor']); ?></strong>
                                <?php if (!empty($pagamento['valor_intermediado'])): ?>
                                    <br><small>Intermediado: <?php echo formatCurrency($pagamento['valor_intermediado']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($pagamento['recibo_receita_saude'] ?? 'N�o'); ?></td>
                            <td>
                                <?php if (!empty($pagamento['observacoes_pagamento'])): ?>
                                    <small title="<?php echo htmlspecialchars($pagamento['observacoes_pagamento']); ?>">??</small><br>
                                <?php endif; ?>
                                <form action="payment_delete.php" method="post" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                    <input type="hidden" name="patient_id" value="<?php echo $paciente['id']; ?>">
                                    <input type="hidden" name="payment_id" value="<?php echo $pagamento['id']; ?>">
                                    <button class="btn" type="submit" onclick="return confirm('Tem certeza que deseja excluir este pagamento?');">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6">Nenhum pagamento encontrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- Upload de Arquivos -->
<section class="payment-info">
    <h2>Arquivos do Paciente</h2>
    <div class="pagamento-area">
        <h3>Adicionar Novo Arquivo</h3>
        <form action="file_upload.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <input type="hidden" name="patient_id" value="<?php echo $paciente['id']; ?>">
            <input type="file" name="arquivo" required>
            <button type="submit" class="btn">Enviar Arquivo</button>
        </form>
    </div>
    <h3>Arquivos Existentes</h3>
    <table class="payment-info">
        <tbody>
            <?php if (!empty($arquivos)): ?>
                <?php foreach ($arquivos as $arquivo): ?>
                    <tr>
                        <td>
                            <a href="<?php echo htmlspecialchars($arquivo['arquivo_path']); ?>" target="_blank">
                                <?php echo htmlspecialchars($arquivo['arquivo_nome']); ?>
                            </a>
                        </td>
                        <td>
                            <form action="file_delete.php" method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="patient_id" value="<?php echo $paciente['id']; ?>">
                                <input type="hidden" name="file_id" value="<?php echo $arquivo['id']; ?>">
                                <button class="btn" type="submit" onclick="return confirm('Tem certeza que deseja excluir este arquivo?');">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="2">Nenhum arquivo disponível.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<!-- Evolu��es -->
<section class="evolucao-container">
    <h2>Evoluções do Paciente</h2>
    <div class="nova-evolucao">
        <h3>Adicionar Nova Evolução</h3>
        <?php if (isset($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            <textarea name="conteudo" placeholder="Escreva a evolução do paciente aqui..." required></textarea>
            <button type="submit" class="btn">Salvar Evolução</button>
        </form>
    </div>
</section>

<!-- Navegação Inferior -->
<nav class="bottom-nav">
    <ul class="nav-links">
        <li><a href="dashboard.php">Voltar</a></li>
        <li><a href="evolution_list.php?patient_id=<?php echo $paciente['id']; ?>">Ver Evoluções</a></li>
        <li><a href="patient_delete.php?id=<?php echo $paciente['id']; ?>">Excluir Paciente</a></li>
        <li><a href="patient_edit.php?id=<?php echo $paciente['id']; ?>">Editar Paciente</a></li>
        <li><a href="payment_list.php?patient_id=<?php echo $paciente['id']; ?>">Ver Pagamentos</a></li>
        <a class="btn" href="contrato_paciente.php?id=<?php echo $paciente['id']; ?>" target="_blank">Contrato de Serviços Psicológicos</a>
        <li>
            <form action="logout.php" method="post" style="display: inline;">
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                <button class="btt" type="submit">Sair</button>
            </form>
        </li>
    </ul>
</nav>
<script>
    $(document).ready(function() {
        $('h2').hide().fadeIn(1000);
    });
</script>
<?php require_once 'includes/footer.php'; ?>
</body>
</html>