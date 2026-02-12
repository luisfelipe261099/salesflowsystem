<?php
/**
 * Index - SalesFlow
 * Página inicial com redirecionamento inteligente
 */

session_start();

// Se já estiver logado, redireciona para o dashboard
if (isset($_SESSION['usuario_id']) && isset($_SESSION['empresa_id'])) {
    // Verificar se é admin do sistema
    if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin_sistema') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: cliente/dashboard.php');
    }
    exit;
}

// Se não estiver logado, redireciona para login
header('Location: login.php');
exit;

