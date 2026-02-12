<?php
/**
 * Página de Cadastro
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/Auth.php';
require_once __DIR__ . '/classes/PlanoManager.php';

// Se já estiver logado, redirecionar para dashboard
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_SESSION['usuario_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Obter plano selecionado da URL
$plano_id = isset($_GET['plano']) ? (int)$_GET['plano'] : 2; // Padrão: Plano Simples

$planoManager = new PlanoManager();
$plano_selecionado = $planoManager->getPlano($plano_id);

if (!$plano_selecionado) {
    header('Location: planos.php');
    exit;
}

$erro = '';
$sucesso = '';

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $auth = new Auth();

    $dados = [
        'nome_responsavel' => $_POST['nome_responsavel'] ?? '',
        'email' => $_POST['email'] ?? '',
        'senha' => $_POST['senha'] ?? '',
        'tipo_pessoa' => $_POST['tipo_pessoa'] ?? 'fisica',
        'tipo_conta' => $_POST['tipo_conta'] ?? 'vendedor_autonomo',
        'plano_id' => $_POST['plano_id'] ?? $plano_id,
        'razao_social' => $_POST['razao_social'] ?? '',
        'nome_fantasia' => $_POST['nome_fantasia'] ?? '',
        'cnpj' => $_POST['cnpj'] ?? '',
        'cpf' => $_POST['cpf'] ?? '',
        'telefone' => $_POST['telefone'] ?? '',
        'celular' => $_POST['celular'] ?? '',
        'cep' => $_POST['cep'] ?? '',
        'logradouro' => $_POST['logradouro'] ?? '',
        'numero' => $_POST['numero'] ?? '',
        'complemento' => $_POST['complemento'] ?? '',
        'bairro' => $_POST['bairro'] ?? '',
        'cidade' => $_POST['cidade'] ?? '',
        'estado' => $_POST['estado'] ?? ''
    ];

    $resultado = $auth->registrar($dados);

    if ($resultado['success']) {
        $sucesso = $resultado['message'];
        // Redirecionar para login após 3 segundos
        header("refresh:3;url=login.php");
    } else {
        $erro = $resultado['errors'];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="theme-color" content="#007AFF">
    <title>Cadastro - SalesFlow</title>
    
    <link rel="stylesheet" href="assets/css/design-system.css">
    <link rel="stylesheet" href="assets/css/layout.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/mobile-enhancements.css">
    
    <style>
        .cadastro-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: var(--spacing-4);
        }
        
        .cadastro-box {
            background: white;
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-2xl);
            padding: var(--spacing-8);
            width: 100%;
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .cadastro-header {
            text-align: center;
            margin-bottom: var(--spacing-6);
        }
        
        .cadastro-logo {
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
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: var(--spacing-4);
        }
        
        .radio-group {
            display: flex;
            gap: var(--spacing-4);
            margin-bottom: var(--spacing-4);
        }
        
        .radio-label {
            display: flex;
            align-items: center;
            gap: var(--spacing-2);
            cursor: pointer;
        }
        
        .alert {
            padding: var(--spacing-4);
            border-radius: var(--radius-lg);
            margin-bottom: var(--spacing-4);
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .cadastro-box {
                padding: var(--spacing-4);
            }
        }
    </style>
</head>
<body>
    <div class="cadastro-container">
        <div class="cadastro-box">
            <div class="cadastro-header">
                <div class="cadastro-logo">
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
                <h1 style="font-size: 28px; margin-bottom: 8px;">Cadastre-se no SalesFlow</h1>
                <p style="color: var(--color-text-secondary);">
                    Plano: <strong><?php echo htmlspecialchars($plano_selecionado['nome']); ?></strong> -
                    R$ <?php echo number_format($plano_selecionado['preco_mensal'], 2, ',', '.'); ?>/mês
                </p>
                <p style="color: var(--color-text-secondary); font-size: 14px;">
                    <a href="<?php echo APP_URL; ?>planos.php" style="color: var(--color-primary);">← Trocar plano</a>
                </p>
            </div>

            <?php if ($sucesso): ?>
                <div class="alert alert-success">
                    ✅ <?php echo htmlspecialchars($sucesso); ?>
                    <br><small>Redirecionando para o login...</small>
                </div>
            <?php endif; ?>

            <?php if (is_array($erro) && !empty($erro)): ?>
                <div class="alert alert-error">
                    <strong>Erro no cadastro:</strong>
                    <ul style="margin: 8px 0 0 20px;">
                        <?php foreach ($erro as $campo => $mensagem): ?>
                            <li><?php echo htmlspecialchars($mensagem); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php elseif (is_string($erro) && !empty($erro)): ?>
                <div class="alert alert-error">
                    ❌ <?php echo htmlspecialchars($erro); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="formCadastro">
                <input type="hidden" name="plano_id" value="<?php echo $plano_id; ?>">

                <?php if ($plano_id == 2): // Plano Simples - apenas vendedor autônomo ?>
                <input type="hidden" name="tipo_conta" value="vendedor_autonomo">
                <input type="hidden" name="tipo_pessoa" value="fisica">

                <?php else: // Business ou Premium - empresa ?>
                <input type="hidden" name="tipo_conta" value="empresa">

                <div class="form-group">
                    <label class="form-label">Tipo de Pessoa</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="tipo_pessoa" value="juridica" checked onchange="toggleTipoPessoa()">
                            <span>Pessoa Jurídica (CNPJ)</span>
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="tipo_pessoa" value="fisica" onchange="toggleTipoPessoa()">
                            <span>Pessoa Física (CPF)</span>
                        </label>
                    </div>
                </div>
                <?php endif; ?>

                <div class="form-group">
                    <label class="form-label">Nome do Responsável *</label>
                    <input type="text" name="nome_responsavel" class="form-input" required 
                           value="<?php echo htmlspecialchars($_POST['nome_responsavel'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-input" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Senha *</label>
                    <input type="password" name="senha" class="form-input" required minlength="6">
                    <small style="color: var(--color-text-secondary);">Mínimo 6 caracteres</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Razão Social / Nome Completo *</label>
                    <input type="text" name="razao_social" class="form-input" required 
                           value="<?php echo htmlspecialchars($_POST['razao_social'] ?? ''); ?>">
                </div>

                <div class="form-group" id="grupoNomeFantasia">
                    <label class="form-label">Nome Fantasia</label>
                    <input type="text" name="nome_fantasia" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['nome_fantasia'] ?? ''); ?>">
                </div>

                <div class="form-row">
                    <div class="form-group" id="grupoCNPJ">
                        <label class="form-label">CNPJ *</label>
                        <input type="text" name="cnpj" class="form-input" id="inputCNPJ" 
                               value="<?php echo htmlspecialchars($_POST['cnpj'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group" id="grupoCPF" style="display: none;">
                        <label class="form-label">CPF *</label>
                        <input type="text" name="cpf" class="form-input" id="inputCPF" 
                               value="<?php echo htmlspecialchars($_POST['cpf'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Telefone</label>
                        <input type="tel" name="telefone" class="form-input" 
                               value="<?php echo htmlspecialchars($_POST['telefone'] ?? ''); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Celular</label>
                    <input type="tel" name="celular" class="form-input" 
                           value="<?php echo htmlspecialchars($_POST['celular'] ?? ''); ?>">
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 24px;">
                    🚀 Criar Conta Gratuita
                </button>

                <p style="text-align: center; margin-top: 24px; color: var(--color-text-secondary);">
                    Já tem uma conta? <a href="login.php" style="color: var(--color-primary); font-weight: 600;">Fazer login</a>
                </p>
            </form>
        </div>
    </div>

    <script>
        function toggleTipoPessoa() {
            const tipoPessoa = document.querySelector('input[name="tipo_pessoa"]:checked').value;
            const grupoCNPJ = document.getElementById('grupoCNPJ');
            const grupoCPF = document.getElementById('grupoCPF');
            const grupoNomeFantasia = document.getElementById('grupoNomeFantasia');
            const inputCNPJ = document.getElementById('inputCNPJ');
            const inputCPF = document.getElementById('inputCPF');
            
            if (tipoPessoa === 'juridica') {
                grupoCNPJ.style.display = 'block';
                grupoCPF.style.display = 'none';
                grupoNomeFantasia.style.display = 'block';
                inputCNPJ.required = true;
                inputCPF.required = false;
            } else {
                grupoCNPJ.style.display = 'none';
                grupoCPF.style.display = 'block';
                grupoNomeFantasia.style.display = 'none';
                inputCNPJ.required = false;
                inputCPF.required = true;
            }
        }
    </script>
</body>
</html>

