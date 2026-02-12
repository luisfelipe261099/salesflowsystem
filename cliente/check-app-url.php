<?php
/**
 * Verificar qual APP_URL está sendo usado
 */

require_once __DIR__ . '/../config/database.php';

echo "<h1>Verificação de APP_URL</h1>";
echo "<pre>";
echo "APP_URL definido em config/database.php:\n";
echo APP_URL . "\n\n";

echo "Último caractere: '" . substr(APP_URL, -1) . "'\n";
echo "Tem barra no final? " . (substr(APP_URL, -1) === '/' ? 'SIM ✅' : 'NÃO ❌') . "\n\n";

echo "Teste de concatenação:\n";
echo "APP_URL . 'cliente/' = " . APP_URL . "cliente/\n";
echo "APP_URL . 'cliente/vendas.php' = " . APP_URL . "cliente/vendas.php\n";

echo "</pre>";

echo "<h2>Links de Teste:</h2>";
echo '<a href="' . APP_URL . 'cliente/dashboard.php">Dashboard</a><br>';
echo '<a href="' . APP_URL . 'cliente/vendas.php">Vendas</a><br>';
echo '<a href="' . APP_URL . 'cliente/orcamentos.php">Orçamentos</a><br>';

echo "<h2>Inspeção do Arquivo config/database.php:</h2>";
echo "<pre>";
$config_content = file_get_contents(__DIR__ . '/../config/database.php');
$lines = explode("\n", $config_content);
foreach ($lines as $num => $line) {
    if (strpos($line, 'APP_URL') !== false) {
        echo "Linha " . ($num + 1) . ": " . htmlspecialchars($line) . "\n";
    }
}
echo "</pre>";
?>

