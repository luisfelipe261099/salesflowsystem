<?php
/**
 * Teste simples de URL
 */

// Simular a lógica do header.php
$script_name = $_SERVER['SCRIPT_NAME'];
echo "<h1>Teste de URL</h1>";
echo "<pre>";
echo "SCRIPT_NAME: " . $script_name . "\n";
echo "dirname(SCRIPT_NAME): " . dirname($script_name) . "\n";
echo "trim(dirname(SCRIPT_NAME), '/'): " . trim(dirname($script_name), '/') . "\n";

$path_parts = explode('/', trim(dirname($script_name), '/'));
echo "\npath_parts após explode:\n";
print_r($path_parts);

echo "\nend(path_parts): " . end($path_parts) . "\n";

if (end($path_parts) === 'cliente' || end($path_parts) === 'admin') {
    array_pop($path_parts);
    echo "Removeu 'cliente' ou 'admin'\n";
}

echo "\npath_parts após remover cliente/admin:\n";
print_r($path_parts);

$base_dir = '/' . implode('/', $path_parts);
echo "\nbase_dir: " . $base_dir . "\n";

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];

$app_url = $protocol . '://' . $host . $base_dir . '/';
echo "\nAPP_URL: " . $app_url . "\n";

$nav_base = $app_url . 'cliente/';
echo "\nnav_base: " . $nav_base . "\n";

echo "\n\n=== TESTE DE LINKS ===\n";
echo "Dashboard: " . $nav_base . "dashboard.php\n";
echo "Vendas: " . $nav_base . "vendas.php\n";
echo "Orçamentos: " . $nav_base . "orcamentos.php\n";

echo "</pre>";

echo "<h2>Links Clicáveis:</h2>";
echo '<a href="' . $nav_base . 'dashboard.php">Dashboard</a><br>';
echo '<a href="' . $nav_base . 'vendas.php">Vendas</a><br>';
echo '<a href="' . $nav_base . 'orcamentos.php">Orçamentos</a><br>';
?>

