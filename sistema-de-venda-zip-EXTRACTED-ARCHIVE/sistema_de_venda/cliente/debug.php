<?php
/**
 * Debug - Verificar variáveis de navegação
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

$usuario = getUsuarioLogado();
$empresa = getEmpresaLogada();
$pagina_atual = basename($_SERVER['PHP_SELF'], '.php');

// Detectar se está em subpasta (admin/ ou cliente/)
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$is_subdir = ($current_dir === 'cliente' || $current_dir === 'admin');
$base_path = $is_subdir ? '../' : '';

// Definir APP_URL se não estiver definido
if (!defined('APP_URL')) {
    // Detectar protocolo
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';

    // Pegar host
    $host = $_SERVER['HTTP_HOST'];

    // Pegar o diretório base do projeto
    $script_name = $_SERVER['SCRIPT_NAME'];
    // Ex: /sistema_de_venda/cliente/dashboard.php

    $path_parts = explode('/', trim(dirname($script_name), '/'));
    // Ex: ['sistema_de_venda', 'cliente']

    // Remover a pasta cliente/ ou admin/ se estiver nela
    if (end($path_parts) === 'cliente' || end($path_parts) === 'admin') {
        array_pop($path_parts);
    }
    // Ex: ['sistema_de_venda']

    $base_dir = '/' . implode('/', $path_parts);
    // Ex: /sistema_de_venda

    define('APP_URL', $protocol . '://' . $host . $base_dir . '/');
    // Ex: http://localhost/sistema_de_venda/
}

// Links de navegação sempre usam URL absoluta
$nav_base = APP_URL . 'cliente/';
// Ex: http://localhost/sistema_de_venda/cliente/
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug - Variáveis de Navegação</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            padding: 40px;
            background: #f5f5f7;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 32px;
            border-radius: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        h1 {
            color: #1d1d1f;
            margin-bottom: 24px;
        }
        .debug-item {
            margin-bottom: 16px;
            padding: 16px;
            background: #f5f5f7;
            border-radius: 8px;
        }
        .debug-label {
            font-weight: 600;
            color: #007AFF;
            margin-bottom: 4px;
        }
        .debug-value {
            font-family: 'Courier New', monospace;
            color: #1d1d1f;
            word-break: break-all;
        }
        .test-links {
            margin-top: 32px;
            padding-top: 32px;
            border-top: 1px solid #e5e5e7;
        }
        .test-link {
            display: block;
            padding: 12px 16px;
            margin-bottom: 8px;
            background: #007AFF;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: background 0.2s;
        }
        .test-link:hover {
            background: #0051D5;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Debug - Variáveis de Navegação</h1>
        
        <div class="debug-item">
            <div class="debug-label">$_SERVER['PHP_SELF']</div>
            <div class="debug-value"><?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$_SERVER['SCRIPT_NAME']</div>
            <div class="debug-value"><?php echo htmlspecialchars($_SERVER['SCRIPT_NAME']); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$_SERVER['REQUEST_URI']</div>
            <div class="debug-value"><?php echo htmlspecialchars($_SERVER['REQUEST_URI']); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$_SERVER['HTTP_HOST']</div>
            <div class="debug-value"><?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">dirname($_SERVER['PHP_SELF'])</div>
            <div class="debug-value"><?php echo htmlspecialchars(dirname($_SERVER['PHP_SELF'])); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">basename(dirname($_SERVER['PHP_SELF']))</div>
            <div class="debug-value"><?php echo htmlspecialchars(basename(dirname($_SERVER['PHP_SELF']))); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$current_dir</div>
            <div class="debug-value"><?php echo htmlspecialchars($current_dir); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$is_subdir</div>
            <div class="debug-value"><?php echo $is_subdir ? 'TRUE' : 'FALSE'; ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$base_path (para assets)</div>
            <div class="debug-value"><?php echo htmlspecialchars($base_path); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">APP_URL</div>
            <div class="debug-value"><?php echo htmlspecialchars(APP_URL); ?></div>
        </div>
        
        <div class="debug-item">
            <div class="debug-label">$nav_base (para links de navegação)</div>
            <div class="debug-value"><?php echo htmlspecialchars($nav_base); ?></div>
        </div>
        
        <div class="test-links">
            <h2>🔗 Testar Links</h2>
            <p>Clique nos links abaixo e veja se o URL fica correto:</p>
            
            <a href="<?php echo $nav_base; ?>dashboard.php" class="test-link">
                Dashboard → <?php echo htmlspecialchars($nav_base . 'dashboard.php'); ?>
            </a>
            
            <a href="<?php echo $nav_base; ?>orcamentos.php" class="test-link">
                Orçamentos → <?php echo htmlspecialchars($nav_base . 'orcamentos.php'); ?>
            </a>
            
            <a href="<?php echo $nav_base; ?>produtos.php" class="test-link">
                Produtos → <?php echo htmlspecialchars($nav_base . 'produtos.php'); ?>
            </a>
            
            <a href="<?php echo $nav_base; ?>clientes.php" class="test-link">
                Clientes → <?php echo htmlspecialchars($nav_base . 'clientes.php'); ?>
            </a>
        </div>
        
        <div style="margin-top: 32px; padding: 16px; background: #fff3cd; border-radius: 8px; border-left: 4px solid #ffc107;">
            <strong>⚠️ Importante:</strong> Todos os links devem começar com <code>http://localhost/sistema_de_venda/cliente/</code>
        </div>
    </div>
</body>
</html>

