<?php
/**
 * Logout
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Log de atividade antes de destruir a sessão
if (isset($_SESSION['empresa_id']) && isset($_SESSION['usuario_id'])) {
    logAtividade($_SESSION['empresa_id'], $_SESSION['usuario_id'], 'logout', 'auth', 'Logout realizado');
}

$auth = new Auth();
$auth->logout();

header('Location: login.php');
exit;

