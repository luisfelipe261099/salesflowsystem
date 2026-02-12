<?php
/**
 * Gerenciamento de Sessão
 * SalesFlow - Sistema de Gestão Comercial
 */

// Iniciar sessão se ainda não foi iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';

/**
 * Verificar se usuário está logado
 */
function verificarLogin() {
    if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['empresa_id'])) {
        header('Location: ' . APP_URL . 'login.php');
        exit;
    }

    // Verificar se trial expirou
    if (isset($_SESSION['empresa_status']) && $_SESSION['empresa_status'] === 'trial') {
        if (isset($_SESSION['data_fim_trial']) && strtotime($_SESSION['data_fim_trial']) < time()) {
            // Trial expirado
            header('Location: ' . APP_URL . 'trial-expirado.php');
            exit;
        }
    }

    // Verificar se está aguardando aprovação
    if (isset($_SESSION['empresa_status']) && $_SESSION['empresa_status'] === 'aguardando_aprovacao') {
        header('Location: ' . APP_URL . 'aguardando-aprovacao.php');
        exit;
    }

    return true;
}

/**
 * Verificar se é admin do sistema
 */
function verificarAdmin() {
    verificarLogin();

    if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
        header('Location: ' . APP_URL . 'dashboard.php');
        exit;
    }

    return true;
}

/**
 * Obter dados do usuário logado
 */
function getUsuarioLogado() {
    if (!isset($_SESSION['usuario_id'])) {
        return null;
    }
    
    try {
        $db = getDB();
        $sql = "SELECT u.*, e.razao_social as empresa_nome, e.status as empresa_status, e.logo_url as empresa_logo
                FROM usuarios u
                INNER JOIN empresas e ON u.empresa_id = e.id
                WHERE u.id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $_SESSION['usuario_id']]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Erro ao buscar usuário: " . $e->getMessage());
        return null;
    }
}

/**
 * Obter dados da empresa logada
 */
function getEmpresaLogada() {
    if (!isset($_SESSION['empresa_id'])) {
        return null;
    }
    
    try {
        $db = getDB();
        $sql = "SELECT e.*, p.nome as plano_nome, p.preco_mensal as plano_preco
                FROM empresas e
                LEFT JOIN planos p ON e.plano_id = p.id
                WHERE e.id = :id";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $_SESSION['empresa_id']]);
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Erro ao buscar empresa: " . $e->getMessage());
        return null;
    }
}

/**
 * Verificar permissão
 */
function verificarPermissao($permissao) {
    verificarLogin();
    
    // Admin do sistema tem todas as permissões
    if ($_SESSION['usuario_tipo'] === 'admin_sistema') {
        return true;
    }
    
    // Admin da empresa tem todas as permissões da empresa
    if ($_SESSION['usuario_tipo'] === 'admin_empresa') {
        return true;
    }
    
    // Verificar permissões específicas do usuário
    try {
        $db = getDB();
        $sql = "SELECT permissoes FROM usuarios WHERE id = :id";
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $_SESSION['usuario_id']]);
        $usuario = $stmt->fetch();
        
        if ($usuario && !empty($usuario['permissoes'])) {
            $permissoes = json_decode($usuario['permissoes'], true);
            return in_array($permissao, $permissoes);
        }
        
        return false;
    } catch(PDOException $e) {
        error_log("Erro ao verificar permissão: " . $e->getMessage());
        return false;
    }
}

/**
 * Calcular dias restantes do trial
 */
function getDiasRestantesTrial() {
    if (!isset($_SESSION['data_fim_trial'])) {
        return 0;
    }
    
    $fim_trial = strtotime($_SESSION['data_fim_trial']);
    $agora = time();
    $diferenca = $fim_trial - $agora;
    
    return max(0, ceil($diferenca / 86400)); // 86400 segundos = 1 dia
}

/**
 * Exibir alerta de trial
 */
function exibirAlertaTrial() {
    if (isset($_SESSION['empresa_status']) && $_SESSION['empresa_status'] === 'trial') {
        $dias_restantes = getDiasRestantesTrial();
        
        if ($dias_restantes <= 1) {
            echo '<div class="alert alert-warning" style="margin: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px;">';
            echo '<strong>⚠️ Atenção!</strong> Seu período de teste expira em ' . $dias_restantes . ' dia(s). ';
            echo 'Após o término, sua conta ficará aguardando aprovação do administrador.';
            echo '</div>';
        }
    }
}

/**
 * Gerar token CSRF
 */
function gerarCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verificar token CSRF
 */
function verificarCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || $token !== $_SESSION['csrf_token']) {
        return false;
    }
    return true;
}

/**
 * Limpar sessão
 */
function limparSessao() {
    session_unset();
    session_destroy();
}

