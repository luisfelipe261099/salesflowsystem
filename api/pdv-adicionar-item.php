<?php
/**
 * API: Adicionar item à venda no PDV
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
    echo json_encode(['success' => false, 'error' => 'Não autenticado']);
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$data = json_decode(file_get_contents('php://input'), true);

// Validar dados
$required = ['venda_id', 'produto_id', 'quantidade', 'preco_unitario'];
foreach ($required as $field) {
    if (!isset($data[$field])) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => "Campo obrigatório: $field"]);
        exit;
    }
}

try {
    $pdvManager = new PDVManager();
    $desconto = isset($data['desconto']) ? $data['desconto'] : 0;
    
    $resultado = $pdvManager->adicionarItem(
        $data['venda_id'],
        $data['produto_id'],
        $data['quantidade'],
        $data['preco_unitario'],
        $desconto
    );
    
    echo json_encode($resultado);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

