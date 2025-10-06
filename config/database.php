<?php
/**
 * Database Configuration
 * Sistema de Pacientes - PHP Migration
 */

// Database configuration from Django settings
define('DB_HOST', 'localhost');
define('DB_NAME', 'josdevco_db_saude');
define('DB_USER', 'josdevco_db_saude');
define('DB_PASS', 'Bento121021@');
define('DB_PORT', '3306');
define('DB_CHARSET', 'utf8mb4');

// Application configuration
define('APP_NAME', 'Sistema de Pacientes');
define('APP_URL', '');
define('MEDIA_PATH', 'media/');
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour

/**
 * Database Connection Class
 */
class Database {
    private $connection;
    private static $instance = null;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    public function prepare($sql) {
        return $this->connection->prepare($sql);
    }
    
    public function execute($sql, $params = []) {
        $stmt = $this->connection->prepare($sql);
        return $stmt->execute($params);
    }
    
    public function fetch($sql, $params = []) {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }
    
    public function fetchAll($sql, $params = []) {
        $stmt = $this->connection->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
}

// Helper function to get database instance
function getDB() {
    return Database::getInstance();
}
/**
 * Altera a senha de um usuário cadastrado
 * @param PDO $db Conexão PDO do banco
 * @param int $userId ID do usuário
 * @param string $newPassword Nova senha em texto puro
 * @return bool|string true se sucesso, mensagem de erro se falhar
 */
function alterarSenhaUsuario($db, $userId, $newPassword) {
    if (strlen($newPassword) < 8) {
        return "A senha deve ter pelo menos 8 caracteres.";
    }
    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    try {
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash, $userId]);
        return true;
    } catch (Exception $e) {
        return "Erro ao alterar senha: " . $e->getMessage();
    }
}
?>