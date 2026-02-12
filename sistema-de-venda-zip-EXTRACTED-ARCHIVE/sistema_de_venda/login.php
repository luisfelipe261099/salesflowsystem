<?php
/**
 * Página de Login
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';

// Se já estiver logado, redirecionar para dashboard
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['usuario_id'])) {
    if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin_sistema') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: cliente/dashboard.php');
    }
    exit;
}

$erro = '';
$sucesso = $_GET['sucesso'] ?? '';

// Processar login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $lembrar = isset($_POST['lembrar']);

    $auth = new Auth();
    $resultado = $auth->login($email, $senha, $lembrar);

    if ($resultado['success']) {
        if (isset($_SESSION['tipo_usuario']) && $_SESSION['tipo_usuario'] === 'admin_sistema') {
            header('Location: admin/dashboard.php');
        } else {
            header('Location: cliente/dashboard.php');
        }
        exit;
    } else {
        $erro = $resultado['error'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="theme-color" content="#007AFF">
    <title>Login - SalesFlow</title>
    <link rel="stylesheet" href="assets/css/design-system.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/mobile-enhancements.css">
    <style>
        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: var(--spacing-4);
        }
        
        .login-box {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-2xl);
            padding: var(--spacing-8);
            width: 100%;
            max-width: 420px;
        }
        
        .login-header {
            text-align: center;
            margin-bottom: var(--spacing-6);
        }
        
        .login-logo {
            width: 64px;
            height: 64px;
            margin: 0 auto var(--spacing-4);
        }
        
        .form-group {
            margin-bottom: var(--spacing-4);
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: var(--spacing-2);
            color: var(--color-text-primary);
        }
        
        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--color-border);
            border-radius: var(--radius-lg);
            font-size: 16px;
            transition: var(--transition-base);
        }
        
        .form-input:focus {
            outline: none;
            border-color: var(--color-primary);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
        }
        
        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: var(--spacing-4);
        }
        
        .checkbox-label {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            cursor: pointer;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            padding: var(--spacing-3);
            border-radius: var(--radius-lg);
            margin-bottom: var(--spacing-4);
        }
        
        @media (max-width: 768px) {
            .login-box {
                padding: var(--spacing-4);
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-box">
            <div class="login-header">
                <div class="login-logo">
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
                <h1 style="font-size: 28px; margin-bottom: 8px;">Bem-vindo de volta</h1>
                <p style="color: var(--color-text-secondary);">Faça login para continuar</p>
            </div>

            <?php if ($erro): ?>
                <div class="alert-error">
                    ❌ <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" required autofocus 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Senha</label>
                    <input type="password" name="senha" class="form-input" required>
                </div>

                <div class="form-footer">
                    <label class="checkbox-label">
                        <input type="checkbox" name="lembrar">
                        <span>Lembrar-me</span>
                    </label>
                    <a href="recuperar-senha.php" style="color: var(--color-primary); font-size: 14px;">Esqueceu a senha?</a>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    Entrar
                </button>

                <p style="text-align: center; margin-top: 24px; color: var(--color-text-secondary);">
                    Não tem uma conta? <a href="cadastro.php" style="color: var(--color-primary); font-weight: 600;">Cadastre-se grátis</a>
                </p>
            </form>
        </div>
    </div>
</body>
</html>

