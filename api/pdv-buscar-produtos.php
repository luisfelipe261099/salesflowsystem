<?php
/**
 * API: Buscar produtos para PDV
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/PDVManager.php';

header('Content-Type: application/json');

// Verificar sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Não autenticado']);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$termo = isset($_GET['termo']) ? trim($_GET['termo']) : '';

try {
    $pdvManager = new PDVManager();
    $produtos = $pdvManager->buscarProdutos($usuario_id, $termo, 50);

    // Se não retornar array, retornar array vazio
    if (!is_array($produtos)) {
        $produtos = [];
    }

    echo json_encode($produtos);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

