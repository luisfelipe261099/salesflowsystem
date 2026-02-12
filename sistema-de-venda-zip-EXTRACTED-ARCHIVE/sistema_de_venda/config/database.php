<?php
/**
 * Configuração do Banco de Dados
 * SalesFlow - Sistema de Gestão Comercial
 */

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'u182607388_salesflow_db');
define('DB_USER', 'u182607388_salesflow_db');
define('DB_PASS', 'T3cn0l0g1a@');
define('DB_CHARSET', 'utf8mb4');

// Configurações da aplicação
define('APP_NAME', 'SalesFlow');
define('APP_URL', 'https://wkprodutosdelimpeza.com.br/salesflow/');
define('APP_ENV', 'production'); // development, production

// Configurações de sessão
define('SESSION_LIFETIME', 7200); // 2 horas em segundos

// Configurações de trial
define('TRIAL_DAYS', 1); // 1 dia de teste gratuito

// Configurações de upload
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_UPLOAD_SIZE', 5242880); // 5MB em bytes

// Configurações de PDF
define('PDF_DIR', __DIR__ . '/../pdfs/');
define('PDF_LOGO_PATH', __DIR__ . '/../assets/images/logo.png');

// Configurações de email (para envio de PDFs)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'seu-email@gmail.com');
define('SMTP_PASS', 'sua-senha');
define('SMTP_FROM', 'noreply@salesflow.com');
define('SMTP_FROM_NAME', 'SalesFlow');

// Timezone
date_default_timezone_set('America/Sao_Paulo');

// Classe de conexão com banco de dados
class Database {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
            ];

            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch(PDOException $e) {
            // Em produção, não mostrar detalhes do erro
            if (APP_ENV === 'production') {
                error_log("Erro de conexão com banco de dados: " . $e->getMessage());
                die("Erro ao conectar ao banco de dados. Por favor, contate o administrador.");
            } else {
                die("Erro de conexão: " . $e->getMessage());
            }
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    // Prevenir clonagem
    private function __clone() {}
    
    // Prevenir deserialização
    public function __wakeup() {
        throw new Exception("Cannot unserialize singleton");
    }
}

// Função helper para obter conexão
function getDB() {
    return Database::getInstance()->getConnection();
}

// Função helper para log de atividades
function logAtividade($empresa_id, $usuario_id, $acao, $modulo, $descricao, $dados_antes = null, $dados_depois = null) {
    try {
        $db = getDB();
        $sql = "INSERT INTO logs_atividades (empresa_id, usuario_id, acao, modulo, descricao, dados_antes, dados_depois, ip_address, user_agent) 
                VALUES (:empresa_id, :usuario_id, :acao, :modulo, :descricao, :dados_antes, :dados_depois, :ip, :user_agent)";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':usuario_id' => $usuario_id,
            ':acao' => $acao,
            ':modulo' => $modulo,
            ':descricao' => $descricao,
            ':dados_antes' => $dados_antes ? json_encode($dados_antes) : null,
            ':dados_depois' => $dados_depois ? json_encode($dados_depois) : null,
            ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
        
        return true;
    } catch(PDOException $e) {
        error_log("Erro ao registrar log: " . $e->getMessage());
        return false;
    }
}

// Função helper para formatar moeda
function formatarMoeda($valor) {
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

// Função helper para formatar data
function formatarData($data, $formato = 'd/m/Y') {
    if (empty($data)) return '';
    $timestamp = is_numeric($data) ? $data : strtotime($data);
    return date($formato, $timestamp);
}

// Função helper para formatar CPF
function formatarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    if (strlen($cpf) != 11) return $cpf;
    return substr($cpf, 0, 3) . '.' . substr($cpf, 3, 3) . '.' . substr($cpf, 6, 3) . '-' . substr($cpf, 9, 2);
}

// Função helper para formatar CNPJ
function formatarCNPJ($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    if (strlen($cnpj) != 14) return $cnpj;
    return substr($cnpj, 0, 2) . '.' . substr($cnpj, 2, 3) . '.' . substr($cnpj, 5, 3) . '/' . substr($cnpj, 8, 4) . '-' . substr($cnpj, 12, 2);
}

// Função helper para validar CPF
function validarCPF($cpf) {
    $cpf = preg_replace('/[^0-9]/', '', $cpf);
    
    if (strlen($cpf) != 11 || preg_match('/(\d)\1{10}/', $cpf)) {
        return false;
    }
    
    for ($t = 9; $t < 11; $t++) {
        for ($d = 0, $c = 0; $c < $t; $c++) {
            $d += $cpf[$c] * (($t + 1) - $c);
        }
        $d = ((10 * $d) % 11) % 10;
        if ($cpf[$c] != $d) {
            return false;
        }
    }
    return true;
}

// Função helper para validar CNPJ
function validarCNPJ($cnpj) {
    $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
    
    if (strlen($cnpj) != 14 || preg_match('/(\d)\1{13}/', $cnpj)) {
        return false;
    }
    
    $tamanho = strlen($cnpj) - 2;
    $numeros = substr($cnpj, 0, $tamanho);
    $digitos = substr($cnpj, $tamanho);
    $soma = 0;
    $pos = $tamanho - 7;
    
    for ($i = $tamanho; $i >= 1; $i--) {
        $soma += $numeros[$tamanho - $i] * $pos--;
        if ($pos < 2) $pos = 9;
    }
    
    $resultado = $soma % 11 < 2 ? 0 : 11 - $soma % 11;
    if ($resultado != $digitos[0]) return false;
    
    $tamanho = $tamanho + 1;
    $numeros = substr($cnpj, 0, $tamanho);
    $soma = 0;
    $pos = $tamanho - 7;
    
    for ($i = $tamanho; $i >= 1; $i--) {
        $soma += $numeros[$tamanho - $i] * $pos--;
        if ($pos < 2) $pos = 9;
    }
    
    $resultado = $soma % 11 < 2 ? 0 : 11 - $soma % 11;
    if ($resultado != $digitos[1]) return false;
    
    return true;
}

// Função helper para validar email
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Função helper para gerar hash de senha
function hashSenha($senha) {
    return password_hash($senha, PASSWORD_BCRYPT, ['cost' => 10]);
}

// Função helper para verificar senha
function verificarSenha($senha, $hash) {
    return password_verify($senha, $hash);
}

// Função helper para gerar token aleatório
function gerarToken($length = 32) {
    return bin2hex(random_bytes($length));
}

// Função helper para sanitizar string
function sanitizar($string) {
    return htmlspecialchars(strip_tags(trim($string)), ENT_QUOTES, 'UTF-8');
}

// Função helper para verificar se está em trial
function verificarTrial($empresa_id) {
    try {
        $db = getDB();
        $sql = "SELECT status, data_inicio_trial, data_fim_trial FROM empresas WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $empresa_id]);
        $empresa = $stmt->fetch();
        
        if (!$empresa) return false;
        
        if ($empresa['status'] === 'trial') {
            $fim_trial = strtotime($empresa['data_fim_trial']);
            $agora = time();
            
            if ($agora > $fim_trial) {
                // Trial expirado
                $sql = "UPDATE empresas SET status = 'aguardando_aprovacao' WHERE id = :id";
                $stmt = $db->prepare($sql);
                $stmt->execute([':id' => $empresa_id]);
                return false;
            }
            return true;
        }
        
        return $empresa['status'] === 'ativo';
    } catch(PDOException $e) {
        error_log("Erro ao verificar trial: " . $e->getMessage());
        return false;
    }
}

// Criar diretórios necessários se não existirem
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!file_exists(PDF_DIR)) {
    mkdir(PDF_DIR, 0755, true);
}

