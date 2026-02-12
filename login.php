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
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
        }

        .login-container {
            min-height: 100vh;
            display: flex;
            align-items: stretch;
            background: white;
        }

        /* Lado Esquerdo - Gradiente */
        .login-side-left {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 40px;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .login-side-left::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 500px;
            height: 500px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(20px); }
        }

        .login-side-left-content {
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .login-logo-large {
            width: 120px;
            height: 120px;
            margin: 0 auto 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 60px;
            backdrop-filter: blur(10px);
        }

        .login-side-left h2 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 16px;
            line-height: 1.2;
        }

        .login-side-left p {
            font-size: 16px;
            opacity: 1;
            line-height: 1.6;
            max-width: 300px;
            color: #ffffff;
            font-weight: 500;
        }

        /* Lado Direito - Formulário */
        .login-side-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background: white;
        }

        .login-form-wrapper {
            width: 100%;
            max-width: 400px;
        }

        .login-header {
            margin-bottom: 40px;
        }

        .login-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .login-header p {
            font-size: 14px;
            color: #666;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #1a1a1a;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            gap: 12px;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 14px;
            color: #1a1a1a;
        }

        .checkbox-label input[type="checkbox"] {
            cursor: pointer;
            width: 18px;
            height: 18px;
        }

        .forgot-password {
            color: #667eea;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s ease;
        }

        .forgot-password:hover {
            color: #764ba2;
        }

        .btn-login {
            width: 100%;
            padding: 14px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .login-footer {
            text-align: center;
            margin-top: 24px;
            font-size: 14px;
            color: #666;
        }

        .login-footer a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-footer a:hover {
            color: #764ba2;
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border: 1px solid #fcc;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        /* Responsivo */
        @media (max-width: 1024px) {
            .login-side-left {
                padding: 40px 30px;
            }

            .login-side-left h2 {
                font-size: 28px;
            }

            .login-side-right {
                padding: 30px;
            }
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .login-side-left {
                padding: 40px 20px;
                min-height: 300px;
            }

            .login-side-left h2 {
                font-size: 24px;
            }

            .login-side-left p {
                font-size: 14px;
            }

            .login-logo-large {
                width: 80px;
                height: 80px;
                font-size: 40px;
                margin-bottom: 20px;
            }

            .login-side-right {
                padding: 20px;
            }

            .login-form-wrapper {
                max-width: 100%;
            }

            .login-header h1 {
                font-size: 24px;
            }

            .form-footer {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Lado Esquerdo - Gradiente -->
        <div class="login-side-left">
            <div class="login-side-left-content">
                <div class="login-logo-large">◆</div>
                <h2>SalesFlow</h2>
                <p>Gestão Comercial Inteligente. Acesse o portal com suas credenciais para gerenciar seus pedidos e parceiros.</p>
            </div>
        </div>

        <!-- Lado Direito - Formulário -->
        <div class="login-side-right">
            <div class="login-form-wrapper">
                <div class="login-header">
                    <h1>Acesso ao Portal</h1>
                    <p>Faça login para continuar</p>
                </div>

                <?php if ($erro): ?>
                    <div class="alert-error">
                        ❌ <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label">👤 Usuário ou E-mail</label>
                        <input type="email" name="email" class="form-input" required autofocus
                               placeholder="seu@email.com"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">🔒 Senha</label>
                        <input type="password" name="senha" class="form-input" required
                               placeholder="Sua senha">
                    </div>

                    <div class="form-footer">
                        <label class="checkbox-label">
                            <input type="checkbox" name="lembrar">
                            <span>Lembrar-me</span>
                        </label>
                        <a href="recuperar-senha.php" class="forgot-password">Esqueceu a senha?</a>
                    </div>

                    <button type="submit" class="btn-login">
                        Entrar
                    </button>

                    <div class="login-footer">
                        Não tem uma conta? <a href="cadastro.php">Cadastre-se grátis</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>

