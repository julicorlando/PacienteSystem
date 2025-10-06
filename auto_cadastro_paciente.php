<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/functions.php';
$db = db();

$errors = [];
$success = '';

// Captura usuario_id do GET
$usuario_id = intval($_GET['usuario_id'] ?? 0);
if (!$usuario_id) {
    die("Link inválido, peça ao profissional um novo link.");
}

// Recupera dados do profissional
$stmtUser = $db->prepare("SELECT first_name, crp FROM users WHERE id = ?");
$stmtUser->execute([$usuario_id]);
$profissional = $stmtUser->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Campos do formulário
    $fields = [
        'nome', 'endereco', 'data_nascimento', 'cpf', 'sexo', 'telefone', 'telefone_alternativo',
        'email', 'estado_civil', 'filhos', 'filhos_quantidade', 'menor_tutelado',
        'responsavel_nome', 'responsavel_cpf', 'responsavel_endereco',
        'responsavel_telefone', 'responsavel_email', 'responsavel_parentesco',
        'motivo_procura_terapia', 'escolaridade', 'trabalha_no_momento', 'profissao',
        'toma_algum_medicamento', 'qual_medicamento', 'disponibilidade', 'rede_de_apoio',
        'contato_de_emergencia'
    ];

    // Sanitiza os dados recebidos
    $data = [];
    foreach ($fields as $field) $data[$field] = sanitize($_POST[$field] ?? '');

    // Validações
    $required_fields = ['nome', 'sexo', 'estado_civil', 'cpf', 'telefone', 'endereco', 'email', 'motivo_procura_terapia'];
    $errors = array_merge($errors, validateRequired($required_fields, $data));
    if (!empty($data['cpf']) && !validateCPF($data['cpf'])) $errors[] = 'CPF inválido.';
    if (!empty($data['telefone']) && !validatePhone($data['telefone'])) $errors[] = 'WhatsApp inválido.';
    if (!empty($data['email']) && !validateEmail($data['email'])) $errors[] = 'Email inválido.';
    if ($data['filhos'] === 'Sim' && empty($data['filhos_quantidade'])) $errors[] = 'Informe a quantidade de filhos.';
    if ($data['menor_tutelado'] === 'Sim') {
        $required_responsavel = ['responsavel_nome', 'responsavel_cpf', 'responsavel_telefone', 'responsavel_parentesco', 'responsavel_endereco', 'responsavel_email'];
        foreach ($required_responsavel as $field) {
            if (empty($data[$field])) $errors[] = 'Se menor/tutelado, todos os dados do responsável são obrigatórios.';
        }
        if (!empty($data['responsavel_cpf']) && !validateCPF($data['responsavel_cpf'])) $errors[] = 'CPF do responsável inválido.';
    }
    if ($data['toma_algum_medicamento'] === 'Sim' && empty($data['qual_medicamento'])) $errors[] = 'Informe qual medicamento está utilizando.';

    // Verifica duplicidade de CPF
    $stmtCpf = $db->prepare("SELECT id FROM pacientes WHERE cpf = ?");
    $stmtCpf->execute([$data['cpf']]);
    $existing = $stmtCpf->fetch(PDO::FETCH_ASSOC);
    if ($existing) $errors[] = 'CPF já cadastrado.';

    if (empty($errors)) {
        try {
            $sql = "INSERT INTO pacientes (
                usuario_id, nome, endereco, data_nascimento, cpf, sexo, telefone, telefone_alternativo,
                email, estado_civil, filhos, filhos_quantidade, menor_tutelado,
                responsavel_nome, responsavel_cpf, responsavel_endereco,
                responsavel_telefone, responsavel_email, responsavel_parentesco,
                motivo_procura_terapia, escolaridade, trabalha_no_momento, profissao,
                toma_algum_medicamento, qual_medicamento, disponibilidade, rede_de_apoio,
                contato_de_emergencia, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())";

            $params = [
                $usuario_id,
                $data['nome'], $data['endereco'], $data['data_nascimento'], $data['cpf'], $data['sexo'], $data['telefone'], $data['telefone_alternativo'],
                $data['email'], $data['estado_civil'], $data['filhos'], $data['filhos_quantidade'], $data['menor_tutelado'],
                $data['responsavel_nome'], $data['responsavel_cpf'], $data['responsavel_endereco'],
                $data['responsavel_telefone'], $data['responsavel_email'], $data['responsavel_parentesco'],
                $data['motivo_procura_terapia'], $data['escolaridade'], $data['trabalha_no_momento'], $data['profissao'],
                $data['toma_algum_medicamento'], $data['qual_medicamento'], $data['disponibilidade'], $data['rede_de_apoio'],
                $data['contato_de_emergencia']
            ];

            if (substr_count($sql, '?') !== count($params)) {
                throw new Exception('Número de parâmetros não bate com o SQL: '.substr_count($sql, '?').' interrogações, '.count($params).' parâmetros.');
            }

            $stmtInsert = $db->prepare($sql);
            $stmtInsert->execute($params);

            $success = 'Cadastro realizado com sucesso!';
            $data = [];
        } catch (Exception $e) {
            $errors[] = 'Erro ao cadastrar paciente: ' . $e->getMessage();
        }
    }
}

$options = getSelectOptions();
$page_title = 'Auto Cadastro de Paciente';
$css_files = ['cadastropacientes.css'];
$js_files = ['form-validation.js'];
$show_nav = false;

require_once 'includes/header.php';
?>

<style>
.form-cadastro { max-width: 600px; margin: 30px auto; background: #fff; padding: 30px 16px; border-radius: 12px; box-shadow: 0 2px 16px rgba(0,0,0,0.07); display: flex; flex-direction: column; gap: 18px; }
.form-cadastro label { font-weight: 500; margin-bottom: 3px; color: #1976d2; }
.form-cadastro input[type="text"], .form-cadastro input[type="email"], .form-cadastro input[type="date"], .form-cadastro input[type="number"], .form-cadastro select { width: 100%; padding: 9px 12px; border: 1px solid #bdbdbd; border-radius: 6px; font-size: 16px; margin-top: 2px; background: #f8fafd; transition: border 0.2s; }
.form-cadastro input:focus, .form-cadastro select:focus { border-color: #1976d2; outline: none; }
.form-cadastro h3 { font-size: 1.08em; color: #444; margin: 14px 0 8px 0; }
.form-cadastro button { background: linear-gradient(90deg,#1976d2 70%,#64b5f6 100%); color: #fff; border: none; padding: 10px 0; border-radius: 8px; font-size: 18px; font-weight: bold; margin-top: 10px; cursor: pointer; transition: background .2s; box-shadow: 0 2px 8px rgba(25,118,210,0.08); }
.form-cadastro button:hover { background: linear-gradient(90deg,#1565c0 60%,#1976d2 100%); }
@media (max-width: 700px) { .form-cadastro { max-width: 98vw; padding: 20px 6vw; } }
.error-messages p, .success { margin: 0 0 10px 0; padding: 8px 14px; border-radius: 4px; }
.error-messages p { background: #ffebee; color: #d32f2f; }
.success { background: #e3fcec; color: #388e3c; }
.profissional-topo { background: #e3f2fd; border-radius: 8px; padding: 10px 16px; margin-bottom: 16px; font-weight: 500; color: #1565c0; display: flex; gap: 18px; align-items: center; }
.profissional-topo span { font-size: 1.1em; }
</style>

<h1 style="text-align:center;color:#1976d2;margin-top:32px;">Auto Cadastro de Paciente</h1>

<?php if (!empty($errors)): ?>
    <div class="error-messages">
        <?php foreach ($errors as $error): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php if ($success): ?><p class="success"><?php echo htmlspecialchars($success); ?></p><?php endif; ?>

<main>
    <form method="post" class="form-cadastro" autocomplete="off">
        <div class="profissional-topo">
            <span>
                <b><?php echo htmlspecialchars($profissional['first_name'] ?? '-'); ?></b>
                (CRP: <b><?php echo htmlspecialchars($profissional['crp'] ?? '-'); ?></b>)
                está solicitando seu cadastro.
            </span>
        </div>

        <label for="id_nome">Nome:</label>
        <input type="text" name="nome" id="id_nome" required maxlength="100" value="<?php echo htmlspecialchars($data['nome'] ?? ''); ?>">

        <label for="id_endereco">Endereço:</label>
        <input type="text" name="endereco" id="id_endereco" required maxlength="255" value="<?php echo htmlspecialchars($data['endereco'] ?? ''); ?>">

        <label for="id_data_nascimento">Data de nascimento:</label>
        <input type="date" name="data_nascimento" id="id_data_nascimento" value="<?php echo htmlspecialchars($data['data_nascimento'] ?? ''); ?>">

        <label for="id_cpf">CPF:</label>
        <input type="text" name="cpf" id="id_cpf" required maxlength="11" value="<?php echo htmlspecialchars($data['cpf'] ?? ''); ?>">

        <label for="id_sexo">Sexo:</label>
        <?php echo generateSelect('sexo', $options['sexo'], $data['sexo'] ?? '', 'id="id_sexo" required'); ?>

        <label for="id_telefone">WhatsApp:</label>
        <input type="text" name="telefone" id="id_telefone" required maxlength="15" value="<?php echo htmlspecialchars($data['telefone'] ?? ''); ?>">

        <label for="id_telefone_alternativo">Outro telefone:</label>
        <input type="text" name="telefone_alternativo" id="id_telefone_alternativo" maxlength="15" value="<?php echo htmlspecialchars($data['telefone_alternativo'] ?? ''); ?>">

        <label for="id_email">Email:</label>
        <input type="email" name="email" id="id_email" required value="<?php echo htmlspecialchars($data['email'] ?? ''); ?>">

        <label for="id_estado_civil">Estado Civil:</label>
        <?php echo generateSelect('estado_civil', $options['estado_civil'], $data['estado_civil'] ?? '', 'id="id_estado_civil" required'); ?>

        <label for="id_filhos">Possui filhos?</label>
        <select name="filhos" id="id_filhos" required onchange="toggleFilhos()">
            <option value="">Selecione</option>
            <option value="Sim" <?php if (($data['filhos'] ?? '') === 'Sim') echo 'selected'; ?>>Sim</option>
            <option value="Não" <?php if (($data['filhos'] ?? '') === 'Não') echo 'selected'; ?>>Não</option>
        </select>
        <div id="campo_quantidade_filhos" style="display:<?php echo ($data['filhos'] ?? '') === 'Sim' ? 'block' : 'none'; ?>;">
            <label for="id_filhos_quantidade">Quantidade de Filhos:</label>
            <input type="number" name="filhos_quantidade" id="id_filhos_quantidade" min="1" value="<?php echo htmlspecialchars($data['filhos_quantidade'] ?? ''); ?>">
        </div>

        <label for="id_menor_tutelado">Menor tutelado?</label>
        <select name="menor_tutelado" id="id_menor_tutelado" required onchange="toggleResponsavel()">
            <option value="">Selecione</option>
            <option value="Sim" <?php if (($data['menor_tutelado'] ?? '') === 'Sim') echo 'selected'; ?>>Sim</option>
            <option value="Não" <?php if (($data['menor_tutelado'] ?? '') === 'Não') echo 'selected'; ?>>Não</option>
        </select>

        <div id="responsavel_section" style="display:<?php echo ($data['menor_tutelado'] ?? '') === 'Sim' ? 'block' : 'none'; ?>;">
            <h3>Dados do Responsável</h3>
            <label for="id_responsavel_nome">Nome do responsável:</label>
            <input type="text" name="responsavel_nome" id="id_responsavel_nome" maxlength="100" value="<?php echo htmlspecialchars($data['responsavel_nome'] ?? ''); ?>">
            <label for="id_responsavel_cpf">CPF do responsável:</label>
            <input type="text" name="responsavel_cpf" id="id_responsavel_cpf" maxlength="11" value="<?php echo htmlspecialchars($data['responsavel_cpf'] ?? ''); ?>">
            <label for="id_responsavel_endereco">Endereço do responsável:</label>
            <input type="text" name="responsavel_endereco" id="id_responsavel_endereco" maxlength="255" value="<?php echo htmlspecialchars($data['responsavel_endereco'] ?? ''); ?>">
            <label for="id_responsavel_telefone">WhatsApp do responsável:</label>
            <input type="text" name="responsavel_telefone" id="id_responsavel_telefone" maxlength="15" value="<?php echo htmlspecialchars($data['responsavel_telefone'] ?? ''); ?>">
            <label for="id_responsavel_email">Email do responsável:</label>
            <input type="email" name="responsavel_email" id="id_responsavel_email" maxlength="255" value="<?php echo htmlspecialchars($data['responsavel_email'] ?? ''); ?>">
            <label for="id_responsavel_parentesco">Grau de parentesco do responsável:</label>
            <?php echo generateSelect('responsavel_parentesco', $options['parentesco'], $data['responsavel_parentesco'] ?? '', 'id="id_responsavel_parentesco"'); ?>
        </div>

        <label for="id_motivo_procura_terapia">Motivo de estar procurando terapia:</label>
        <input type="text" name="motivo_procura_terapia" id="id_motivo_procura_terapia" maxlength="500" required value="<?php echo htmlspecialchars($data['motivo_procura_terapia'] ?? ''); ?>">

        <label for="id_escolaridade">Escolaridade:</label>
        <?php echo generateSelect('escolaridade', $options['escolaridade'], $data['escolaridade'] ?? '', 'id="id_escolaridade" required'); ?>

        <label for="id_trabalha_no_momento">Trabalha no momento:</label>
        <?php echo generateSelect('trabalha_no_momento', $options['sim_nao'], $data['trabalha_no_momento'] ?? '', 'id="id_trabalha_no_momento" required'); ?>

        <label for="id_profissao">Profissão:</label>
        <input type="text" name="profissao" id="id_profissao" maxlength="50" value="<?php echo htmlspecialchars($data['profissao'] ?? ''); ?>">

        <label for="id_toma_algum_medicamento">Toma algum medicamento?</label>
        <select name="toma_algum_medicamento" id="id_toma_algum_medicamento" required onchange="toggleMedicamento()">
            <option value="">Selecione</option>
            <option value="Sim" <?php if (($data['toma_algum_medicamento'] ?? '') === 'Sim') echo 'selected'; ?>>Sim</option>
            <option value="Não" <?php if (($data['toma_algum_medicamento'] ?? '') === 'Não') echo 'selected'; ?>>Não</option>
        </select>
        <div id="campo_qual_medicamento" style="display:<?php echo ($data['toma_algum_medicamento'] ?? '') === 'Sim' ? 'block' : 'none'; ?>;">
            <label for="id_qual_medicamento">Qual medicamento:</label>
            <input type="text" name="qual_medicamento" id="id_qual_medicamento" maxlength="100" value="<?php echo htmlspecialchars($data['qual_medicamento'] ?? ''); ?>">
        </div>

        <label for="id_disponibilidade">Disponibilidade/Horário:</label>
        <input type="text" name="disponibilidade" id="id_disponibilidade" maxlength="100" value="<?php echo htmlspecialchars($data['disponibilidade'] ?? ''); ?>">

        <label for="id_rede_de_apoio">Rede de apoio:</label>
        <input type="text" name="rede_de_apoio" id="id_rede_de_apoio" maxlength="255" value="<?php echo htmlspecialchars($data['rede_de_apoio'] ?? ''); ?>">

        <label for="id_contato_de_emergencia">Contato de emergência:</label>
        <input type="text" name="contato_de_emergencia" id="id_contato_de_emergencia" maxlength="100" value="<?php echo htmlspecialchars($data['contato_de_emergencia'] ?? ''); ?>">

        <button type="submit" class="btn-primary">Cadastrar</button>
    </form>
</main>

<script>
function toggleFilhos() {
    var filhos = document.getElementById('id_filhos').value;
    document.getElementById('campo_quantidade_filhos').style.display = (filhos === 'Sim') ? 'block' : 'none';
}
function toggleResponsavel() {
    var menor = document.getElementById('id_menor_tutelado').value;
    document.getElementById('responsavel_section').style.display = (menor === 'Sim') ? 'block' : 'none';
}
function toggleMedicamento() {
    var toma = document.getElementById('id_toma_algum_medicamento').value;
    document.getElementById('campo_qual_medicamento').style.display = (toma === 'Sim') ? 'block' : 'none';
}
</script>

<?php require_once 'includes/footer.php'; ?>