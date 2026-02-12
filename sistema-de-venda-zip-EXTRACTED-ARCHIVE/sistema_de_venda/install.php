<?php
/**
 * Instalador do SalesFlow
 * Execute este arquivo apenas uma vez para configurar o sistema
 */

// Verificar se já foi instalado
if (file_exists(__DIR__ . '/.installed')) {
    die('❌ O sistema já foi instalado! Delete o arquivo .installed para reinstalar.');
}

$erro = '';
$sucesso = '';
$step = $_GET['step'] ?? 1;

// Step 1: Verificar requisitos
if ($step == 1) {
    $requisitos = [
        'PHP >= 7.4' => version_compare(PHP_VERSION, '7.4.0', '>='),
        'PDO Extension' => extension_loaded('pdo'),
        'PDO MySQL' => extension_loaded('pdo_mysql'),
        'JSON Extension' => extension_loaded('json'),
        'MBString Extension' => extension_loaded('mbstring')
    ];
    
    $todos_ok = !in_array(false, $requisitos);
}

// Step 2: Configurar banco de dados
if ($step == 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = $_POST['db_host'];
    $db_name = $_POST['db_name'];
    $db_user = $_POST['db_user'];
    $db_pass = $_POST['db_pass'];
    $limpar_dados = isset($_POST['limpar_dados']);

    try {
        // Testar conexão
        $dsn = "mysql:host=$db_host;charset=utf8mb4";
        $pdo = new PDO($dsn, $db_user, $db_pass);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Criar banco de dados
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name`");

        // Se marcou para limpar dados, executar reset primeiro
        if ($limpar_dados) {
            $reset = file_get_contents(__DIR__ . '/database/reset.sql');
            // Remover comentários e linhas vazias
            $reset = preg_replace('/--.*$/m', '', $reset);
            $reset = preg_replace('/^\s*$/m', '', $reset);

            // Executar comandos um por um
            $commands = explode(';', $reset);
            foreach ($commands as $command) {
                $command = trim($command);
                if (!empty($command)) {
                    $pdo->exec($command);
                }
            }
        }

        // Executar schema
        $schema = file_get_contents(__DIR__ . '/database/schema.sql');

        // Remover comentários e linhas vazias
        $schema = preg_replace('/--.*$/m', '', $schema);
        $schema = preg_replace('/^\s*$/m', '', $schema);

        // Executar comandos um por um
        $commands = explode(';', $schema);
        foreach ($commands as $command) {
            $command = trim($command);
            if (!empty($command) && !preg_match('/^(CREATE DATABASE|USE)/i', $command)) {
                try {
                    $pdo->exec($command);
                } catch(PDOException $e) {
                    // Ignorar erros de tabela já existe se não marcou para limpar
                    if ($limpar_dados || strpos($e->getMessage(), '1050') === false) {
                        throw $e;
                    }
                }
            }
        }

        // Atualizar config/database.php
        $config_content = file_get_contents(__DIR__ . '/config/database.php');
        $config_content = preg_replace("/define\('DB_HOST', '.*?'\);/", "define('DB_HOST', '$db_host');", $config_content);
        $config_content = preg_replace("/define\('DB_NAME', '.*?'\);/", "define('DB_NAME', '$db_name');", $config_content);
        $config_content = preg_replace("/define\('DB_USER', '.*?'\);/", "define('DB_USER', '$db_user');", $config_content);
        $config_content = preg_replace("/define\('DB_PASS', '.*?'\);/", "define('DB_PASS', '$db_pass');", $config_content);
        file_put_contents(__DIR__ . '/config/database.php', $config_content);

        $sucesso = 'Banco de dados configurado com sucesso!';
        $step = 3;
    } catch(PDOException $e) {
        $erro = 'Erro ao configurar banco de dados: ' . $e->getMessage();
    }
}

// Step 3: Finalizar
if ($step == 3 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Criar arquivo de instalação concluída
    file_put_contents(__DIR__ . '/.installed', date('Y-m-d H:i:s'));
    
    // Criar diretórios
    @mkdir(__DIR__ . '/uploads', 0755, true);
    @mkdir(__DIR__ . '/pdfs', 0755, true);
    
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação - SalesFlow</title>
    <link rel="stylesheet" href="assets/css/design-system.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .install-container {
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 600px;
            width: 100%;
        }
        
        .install-header {
            text-align: center;
            margin-bottom: 32px;
        }
        
        .install-logo {
            width: 64px;
            height: 64px;
            margin: 0 auto 16px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #007AFF;
        }
        
        .btn {
            padding: 12px 24px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-size: 16px;
        }
        
        .btn-primary {
            background: #007AFF;
            color: white;
        }
        
        .btn-primary:hover {
            background: #0051D5;
        }
        
        .alert {
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        .requisito {
            display: flex;
            justify-content: space-between;
            padding: 12px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .requisito:last-child {
            border-bottom: none;
        }
        
        .status-ok {
            color: #28a745;
            font-weight: bold;
        }
        
        .status-erro {
            color: #dc3545;
            font-weight: bold;
        }
        
        .steps {
            display: flex;
            justify-content: center;
            gap: 16px;
            margin-bottom: 32px;
        }
        
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .step.active {
            background: #007AFF;
            color: white;
        }
        
        .step.completed {
            background: #28a745;
            color: white;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-header">
            <div class="install-logo">
                <svg width="64" height="64" viewBox="0 0 64 64" fill="none">
                    <rect width="64" height="64" rx="16" fill="url(#gradient)"/>
                    <path d="M16 24L32 16L48 24V40L32 48L16 40V24Z" stroke="white" stroke-width="3" fill="none"/>
                    <defs>
                        <linearGradient id="gradient" x1="0" y1="0" x2="64" y2="64">
                            <stop offset="0%" stop-color="#007AFF"/>
                            <stop offset="100%" stop-color="#5856D6"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            <h1 style="font-size: 28px; margin-bottom: 8px;">Instalação do SalesFlow</h1>
            <p style="color: #666;">Configure seu sistema de gestão comercial</p>
        </div>
        
        <div class="steps">
            <div class="step <?php echo $step >= 1 ? 'active' : ''; ?> <?php echo $step > 1 ? 'completed' : ''; ?>">1</div>
            <div class="step <?php echo $step >= 2 ? 'active' : ''; ?> <?php echo $step > 2 ? 'completed' : ''; ?>">2</div>
            <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
        </div>
        
        <?php if ($erro): ?>
            <div class="alert alert-error">
                ❌ <?php echo htmlspecialchars($erro); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($sucesso): ?>
            <div class="alert alert-success">
                ✅ <?php echo htmlspecialchars($sucesso); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($step == 1): ?>
            <h2 style="margin-bottom: 20px;">Passo 1: Verificar Requisitos</h2>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                <?php foreach ($requisitos as $nome => $status): ?>
                    <div class="requisito">
                        <span><?php echo $nome; ?></span>
                        <span class="<?php echo $status ? 'status-ok' : 'status-erro'; ?>">
                            <?php echo $status ? '✓ OK' : '✗ Erro'; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <?php if ($todos_ok): ?>
                <p style="color: #28a745; margin-bottom: 20px;">
                    ✓ Todos os requisitos foram atendidos!
                </p>
                <a href="?step=2" class="btn btn-primary" style="width: 100%; text-align: center; display: block; text-decoration: none;">
                    Próximo Passo →
                </a>
            <?php else: ?>
                <p style="color: #dc3545;">
                    ✗ Alguns requisitos não foram atendidos. Por favor, instale as extensões necessárias.
                </p>
            <?php endif; ?>
            
        <?php elseif ($step == 2): ?>
            <h2 style="margin-bottom: 20px;">Passo 2: Configurar Banco de Dados</h2>
            
            <form method="POST" action="?step=2">
                <div class="form-group">
                    <label class="form-label">Host do Banco de Dados</label>
                    <input type="text" name="db_host" class="form-input" value="localhost" required>
                    <small style="color: #666;">Geralmente é "localhost"</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nome do Banco de Dados</label>
                    <input type="text" name="db_name" class="form-input" value="salesflow_db" required>
                    <small style="color: #666;">O banco será criado automaticamente</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Usuário do Banco de Dados</label>
                    <input type="text" name="db_user" class="form-input" value="root" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Senha do Banco de Dados</label>
                    <input type="password" name="db_pass" class="form-input">
                    <small style="color: #666;">Deixe em branco se não houver senha</small>
                </div>

                <div class="form-group" style="background: #fff3cd; padding: 16px; border-radius: 8px; border: 1px solid #ffc107;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" name="limpar_dados" id="limpar_dados">
                        <span style="font-weight: 600; color: #856404;">
                            ⚠️ Limpar dados existentes (apaga todas as tabelas e dados)
                        </span>
                    </label>
                    <small style="color: #856404; display: block; margin-top: 8px;">
                        Marque esta opção se você já tem um banco de dados instalado e quer reinstalar do zero.
                        <strong>ATENÇÃO: Todos os dados serão perdidos!</strong>
                    </small>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Configurar Banco de Dados
                </button>
            </form>
            
        <?php elseif ($step == 3): ?>
            <h2 style="margin-bottom: 20px;">Passo 3: Finalizar Instalação</h2>
            
            <div style="background: #d4edda; padding: 20px; border-radius: 8px; margin-bottom: 20px; color: #155724;">
                <h3 style="margin-top: 0;">✓ Instalação Concluída!</h3>
                <p>O banco de dados foi configurado com sucesso.</p>
                
                <h4 style="margin-top: 20px;">Credenciais do Administrador:</h4>
                <ul>
                    <li><strong>Email:</strong> admin@salesflow.com</li>
                    <li><strong>Senha:</strong> password</li>
                </ul>
                
                <p style="margin-top: 20px; color: #856404; background: #fff3cd; padding: 12px; border-radius: 4px;">
                    ⚠️ <strong>Importante:</strong> Altere a senha do administrador após o primeiro login!
                </p>
            </div>
            
            <form method="POST" action="?step=3">
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Ir para o Login →
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

