<?php
/**
 * Teste - Verificar SQL do relatórios
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];

$data_inicio = date('Y-m-01');
$data_fim = date('Y-m-t');

echo "<h1>Teste de SQL - Relatórios</h1>";
echo "<pre>";

echo "=== SQL 1: Vendas por Usuário ===\n";
$sql1 = "
    SELECT 
        u.nome,
        COUNT(v.id) as total_vendas,
        SUM(v.total) as valor_total
    FROM vendas v
    INNER JOIN usuarios u ON v.usuario_id = u.id
    WHERE v.empresa_id = :empresa_id
    AND v.status = 'pago'
    AND v.data_venda BETWEEN :data_inicio AND :data_fim
    GROUP BY u.id, u.nome
    ORDER BY valor_total DESC
";

echo "SQL:\n" . $sql1 . "\n\n";

try {
    $stmt = $db->prepare($sql1);
    $stmt->execute([
        ':empresa_id' => $empresa_id,
        ':data_inicio' => $data_inicio,
        ':data_fim' => $data_fim
    ]);
    $vendas_por_usuario = $stmt->fetchAll();
    
    echo "✅ SQL executado com sucesso!\n";
    echo "Resultados: " . count($vendas_por_usuario) . " linhas\n\n";
    
    if (!empty($vendas_por_usuario)) {
        print_r($vendas_por_usuario);
    } else {
        echo "Nenhum resultado (normal se não houver vendas)\n";
    }
    
} catch(PDOException $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "\n\n=== Verificar estrutura da tabela vendas ===\n";
try {
    $stmt = $db->query("DESCRIBE vendas");
    $colunas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Colunas da tabela 'vendas':\n";
    foreach ($colunas as $col) {
        echo "  - " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }
    
} catch(PDOException $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "</pre>";

echo "<h2>Ações:</h2>";
echo '<a href="relatorios.php">Ir para Relatórios</a><br>';
echo '<a href="dashboard.php">Voltar ao Dashboard</a>';
?>

