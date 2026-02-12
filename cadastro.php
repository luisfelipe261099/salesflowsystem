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

    // DEBUG: Log dos dados recebidos
    error_log("DEBUG CADASTRO - Dados recebidos: " . json_encode($dados));

    $resultado = $auth->registrar($dados);

    // DEBUG: Log do resultado
    error_log("DEBUG CADASTRO - Resultado: " . json_encode($resultado));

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
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: #007AFF;
            --primary-dark: #0051D5;
            --secondary: #5856D6;
            --success: #34C759;
            --danger: #FF3B30;
            --warning: #FF9500;
            --light: #F5F5F7;
            --dark: #1d1d1f;
            --text-primary: #1d1d1f;
            --text-secondary: #86868b;
            --border: #e5e5e7;
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 20px;
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.08);
            --shadow-md: 0 4px 16px rgba(0, 0, 0, 0.12);
            --shadow-lg: 0 8px 32px rgba(0, 0, 0, 0.16);
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: white;
            min-height: 100vh;
            display: flex;
            align-items: stretch;
            margin: 0;
            padding: 0;
        }

        .cadastro-wrapper {
            width: 100%;
            display: block;
            position: relative;
        }

        /* Lado Esquerdo - Gradiente */
        .cadastro-side-left {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 40px;
            color: white;
            position: fixed;
            left: 0;
            top: 0;
            height: 100vh;
            width: 50%;
            overflow: hidden;
        }

        .cadastro-side-left::before {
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

        .cadastro-side-left-content {
            position: relative;
            z-index: 1;
            text-align: center;
        }

        .cadastro-logo-large {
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

        .cadastro-side-left h2 {
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 16px;
            line-height: 1.2;
        }

        .cadastro-side-left p {
            font-size: 16px;
            opacity: 1;
            line-height: 1.6;
            max-width: 300px;
            color: #ffffff;
            font-weight: 500;
        }

        /* Lado Direito - Formulário */
        .cadastro-side-right {
            flex: 1;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 60px 40px;
            background: white;
            overflow-y: auto;
            margin-left: 50%;
            min-height: 100vh;
        }

        .cadastro-container {
            width: 100%;
            max-width: 400px;
        }

        .cadastro-header {
            margin-bottom: 40px;
        }

        .cadastro-header h1 {
            font-size: 28px;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .cadastro-header p {
            font-size: 14px;
            color: #666;
            margin: 0;
        }

        .cadastro-body {
            padding: 0;
        }

        .plan-info {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(120, 75, 162, 0.1) 100%);
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 20px;
            border: 1.5px solid rgba(102, 126, 234, 0.2);
        }

        .plan-info-title {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .plan-info-value {
            font-size: 18px;
            font-weight: 700;
            color: #1a1a1a;
        }

        .plan-info-price {
            font-size: 14px;
            color: #667eea;
            margin-top: 4px;
            font-weight: 600;
        }

        .plan-selector {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.08) 0%, rgba(120, 75, 162, 0.08) 100%);
            border: 1.5px solid rgba(102, 126, 234, 0.3);
            border-radius: var(--radius-md);
            padding: 16px;
            margin-bottom: 20px;
        }

        .plan-selector-label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .plan-selector-input {
            width: 100%;
            padding: 12px 14px;
            border: 1.5px solid rgba(102, 126, 234, 0.4);
            border-radius: var(--radius-md);
            font-size: 14px;
            font-family: inherit;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #1a1a1a;
        }

        .plan-selector-input:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }

        .plan-selector-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.15);
        }

        .btn-change-plan {
            padding: 12px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .btn-change-plan:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .btn-change-plan:active {
            transform: translateY(0);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
            letter-spacing: -0.3px;
        }

        .form-input,
        .form-select {
            width: 100%;
            padding: 12px 16px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-md);
            font-size: 16px;
            font-family: inherit;
            transition: all 0.3s ease;
            background: white;
        }

        .form-input:focus,
        .form-select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(0, 122, 255, 0.1);
            background: white;
        }

        .form-input::placeholder {
            color: var(--text-secondary);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-row.full {
            grid-template-columns: 1fr;
        }

        .form-group small {
            display: block;
            font-size: 12px;
            color: var(--text-secondary);
            margin-top: 6px;
        }

        .radio-group {
            display: flex;
            gap: 16px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }

        .radio-label {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-size: 14px;
            color: var(--text-primary);
        }

        .radio-label input[type="radio"] {
            cursor: pointer;
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }

        .alert {
            padding: 16px;
            border-radius: var(--radius-md);
            margin-bottom: 20px;
            font-size: 14px;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .alert ul {
            margin: 8px 0 0 20px;
            padding: 0;
        }

        .alert li {
            margin-bottom: 4px;
        }

        .btn-submit {
            width: 100%;
            padding: 14px 24px;
            background: linear-gradient(135deg, #007AFF 0%, #5856D6 100%);
            color: white;
            border: none;
            border-radius: var(--radius-md);
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 24px;
            letter-spacing: -0.3px;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 122, 255, 0.3);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .cadastro-footer {
            text-align: center;
            padding: 24px;
            border-top: 1px solid var(--border);
            background: var(--light);
        }

        .cadastro-footer p {
            font-size: 14px;
            color: var(--text-secondary);
            margin: 0;
        }

        .cadastro-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .cadastro-footer a:hover {
            color: var(--primary-dark);
        }

        .change-plan {
            text-align: center;
            margin-bottom: 20px;
        }

        .change-plan a {
            font-size: 13px;
            color: var(--text-secondary);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .change-plan a:hover {
            color: var(--primary);
        }

        .section-divider {
            margin: 24px 0;
            padding: 24px 0;
            border-top: 1px solid var(--border);
        }

        .section-title {
            font-size: 13px;
            font-weight: 700;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 16px;
        }

        /* Responsividade */
        @media (max-width: 1024px) {
            .cadastro-side-left {
                padding: 40px 30px;
            }

            .cadastro-side-left h2 {
                font-size: 28px;
            }

            .cadastro-side-right {
                padding: 30px;
            }
        }

        @media (max-width: 768px) {
            .cadastro-side-left {
                position: relative;
                width: 100%;
                height: auto;
                padding: 40px 20px;
                min-height: 250px;
            }

            .cadastro-side-left h2 {
                font-size: 24px;
            }

            .cadastro-side-left p {
                font-size: 14px;
            }

            .cadastro-logo-large {
                width: 80px;
                height: 80px;
                font-size: 40px;
                margin-bottom: 20px;
            }

            .cadastro-side-right {
                margin-left: 0;
                padding: 20px;
                min-height: auto;
            }

            .cadastro-container {
                max-width: 100%;
            }

            .cadastro-header h1 {
                font-size: 24px;
            }

            .form-row {
                grid-template-columns: 1fr;
            }

            .radio-group {
                flex-direction: column;
                gap: 12px;
            }

            .cadastro-header h1 {
                font-size: 20px;
            }

            .plan-info {
                padding: 12px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 12px;
            }

            .cadastro-header {
                padding: 24px 16px;
            }

            .cadastro-body {
                padding: 20px 16px;
            }

            .cadastro-header h1 {
                font-size: 18px;
            }

            .cadastro-logo {
                width: 50px;
                height: 50px;
                font-size: 28px;
            }

            .form-input,
            .form-select {
                font-size: 16px;
                padding: 12px 14px;
            }

            .btn-submit {
                padding: 12px 20px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="cadastro-wrapper">
        <!-- Lado Esquerdo - Gradiente -->
        <div class="cadastro-side-left">
            <div class="cadastro-side-left-content">
                <div class="cadastro-logo-large">◆</div>
                <h2>SalesFlow</h2>
                <p>Gestão Comercial Inteligente. Comece seu trial gratuito de 1 dia e descubra como gerenciar seus pedidos e parceiros de forma eficiente.</p>
            </div>
        </div>

        <!-- Lado Direito - Formulário -->
        <div class="cadastro-side-right">
            <div class="cadastro-container">
                <div class="cadastro-header">
                    <h1>Cadastre-se</h1>
                    <p>Crie sua conta para começar</p>
                </div>

                <div class="cadastro-body">

                <!-- Informações do Plano -->
                <div class="plan-info">
                    <div class="plan-info-title">Plano Selecionado</div>
                    <div class="plan-info-value"><?php echo htmlspecialchars($plano_selecionado['nome']); ?></div>
                    <div class="plan-info-price">R$ <?php echo number_format($plano_selecionado['preco_mensal'], 2, ',', '.'); ?>/mês</div>
                </div>

                <!-- Seletor de Plano -->
                <div class="plan-selector">
                    <label class="plan-selector-label">Deseja mudar de plano?</label>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <select id="planoSelect" class="plan-selector-input" style="flex: 1;">
                            <option value="">Selecione um plano...</option>
                            <?php
                            $planos = $planoManager->getTodosPlanos();
                            foreach ($planos as $p):
                                $selected = ($p['id'] == $plano_id) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $p['id']; ?>" <?php echo $selected; ?>>
                                    <?php echo htmlspecialchars($p['nome']); ?> - R$ <?php echo number_format($p['preco_mensal'], 2, ',', '.'); ?>/mês
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="button" class="btn-change-plan" onclick="mudarPlano()">Mudar</button>
                    </div>
                </div>

                <div class="change-plan">
                    <a href="<?php echo APP_URL; ?>site-institucional.html">← Voltar aos planos</a>
                </div>

                <?php if ($sucesso): ?>
                    <div class="alert alert-success">
                        <strong>✅ Sucesso!</strong><br>
                        <?php echo htmlspecialchars($sucesso); ?>
                        <br><small>Redirecionando para o login...</small>
                    </div>
                <?php endif; ?>

                <?php if (is_array($erro) && !empty($erro)): ?>
                    <div class="alert alert-error">
                        <strong>❌ Erro no cadastro:</strong>
                        <ul>
                            <?php foreach ($erro as $campo => $mensagem): ?>
                                <li><?php echo htmlspecialchars($mensagem); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif (is_string($erro) && !empty($erro)): ?>
                    <div class="alert alert-error">
                        <strong>❌ Erro:</strong> <?php echo htmlspecialchars($erro); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" id="formCadastro">
                    <input type="hidden" name="plano_id" value="<?php echo $plano_id; ?>">

                    <!-- Seção: Dados Pessoais -->
                    <div class="section-title">Dados Pessoais</div>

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
                               placeholder="Seu nome completo"
                               value="<?php echo htmlspecialchars($_POST['nome_responsavel'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Email *</label>
                        <input type="email" name="email" class="form-input" required
                               placeholder="seu@email.com"
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                    </div>

                    <div class="form-group">
                        <label class="form-label">Senha *</label>
                        <input type="password" name="senha" class="form-input" required minlength="6"
                               placeholder="Mínimo 6 caracteres">
                        <small>🔒 Mínimo 6 caracteres para sua segurança</small>
                    </div>

                    <!-- Seção: Dados da Empresa/Negócio -->
                    <div class="section-divider"></div>
                    <div class="section-title">Dados da Empresa</div>

                    <div class="form-group">
                        <label class="form-label">
                            <?php echo ($plano_id == 2) ? 'Nome Completo *' : 'Razão Social / Nome Completo *'; ?>
                        </label>
                        <input type="text" name="razao_social" class="form-input" required
                               placeholder="<?php echo ($plano_id == 2) ? 'Seu nome completo' : 'Nome da empresa ou seu nome'; ?>"
                               value="<?php echo htmlspecialchars($_POST['razao_social'] ?? ''); ?>">
                    </div>

                    <div class="form-group" id="grupoNomeFantasia" <?php echo ($plano_id == 2) ? 'style="display: none;"' : ''; ?>>
                        <label class="form-label">Nome Fantasia</label>
                        <input type="text" name="nome_fantasia" class="form-input"
                               placeholder="Como sua empresa é conhecida"
                               value="<?php echo htmlspecialchars($_POST['nome_fantasia'] ?? ''); ?>">
                    </div>

                    <div class="form-row">
                        <div class="form-group" id="grupoCNPJ" <?php echo ($plano_id == 2) ? 'style="display: none;"' : ''; ?>>
                            <label class="form-label">CNPJ *</label>
                            <input type="text" name="cnpj" class="form-input" id="inputCNPJ"
                                   <?php echo ($plano_id != 2) ? 'required' : ''; ?>
                                   placeholder="00.000.000/0000-00"
                                   value="<?php echo htmlspecialchars($_POST['cnpj'] ?? ''); ?>">
                        </div>

                        <div class="form-group" id="grupoCPF" <?php echo ($plano_id != 2) ? 'style="display: none;"' : ''; ?>>
                            <label class="form-label">CPF *</label>
                            <input type="text" name="cpf" class="form-input" id="inputCPF"
                                   <?php echo ($plano_id == 2) ? 'required' : ''; ?>
                                   placeholder="000.000.000-00"
                                   value="<?php echo htmlspecialchars($_POST['cpf'] ?? ''); ?>">
                        </div>
                    </div>

                    <!-- Seção: Contato -->
                    <div class="section-divider"></div>
                    <div class="section-title">Informações de Contato</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Telefone</label>
                            <input type="tel" name="telefone" class="form-input"
                                   placeholder="(11) 3000-0000"
                                   value="<?php echo htmlspecialchars($_POST['telefone'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Celular</label>
                            <input type="tel" name="celular" class="form-input"
                                   placeholder="(11) 99999-9999"
                                   value="<?php echo htmlspecialchars($_POST['celular'] ?? ''); ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn-submit">
                        🚀 Criar Conta Gratuita
                    </button>
                </form>
                </div>

                <div class="cadastro-footer">
                    <p>Já tem uma conta? <a href="login.php">Fazer login</a></p>
                    <p style="font-size: 12px; margin-top: 8px; color: var(--text-secondary);">
                        ✓ 1 dia de trial grátis • ✓ Sem cartão de crédito • ✓ Cancelar a qualquer momento
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Toggle entre Pessoa Jurídica e Física
        function toggleTipoPessoa() {
            const tipoPessoa = document.querySelector('input[name="tipo_pessoa"]:checked').value;
            const grupoCNPJ = document.getElementById('grupoCNPJ');
            const grupoCPF = document.getElementById('grupoCPF');
            const grupoNomeFantasia = document.getElementById('grupoNomeFantasia');
            const inputCNPJ = document.getElementById('inputCNPJ');
            const inputCPF = document.getElementById('inputCPF');

            if (tipoPessoa === 'juridica') {
                // Mostrar CNPJ, esconder CPF
                grupoCNPJ.style.display = 'block';
                grupoCPF.style.display = 'none';
                grupoNomeFantasia.style.display = 'block';

                // Configurar required (NÃO usar disabled para não impedir envio)
                inputCNPJ.required = true;
                inputCPF.required = false;
                inputCPF.value = ''; // Limpar valor do CPF
            } else {
                // Mostrar CPF, esconder CNPJ
                grupoCNPJ.style.display = 'none';
                grupoCPF.style.display = 'block';
                grupoNomeFantasia.style.display = 'none';

                // Configurar required (NÃO usar disabled para não impedir envio)
                inputCNPJ.required = false;
                inputCNPJ.value = ''; // Limpar valor do CNPJ
                inputCPF.required = true;
            }
        }

        // Validação do formulário
        document.getElementById('formCadastro').addEventListener('submit', function(e) {
            const email = document.querySelector('input[name="email"]').value;
            const senha = document.querySelector('input[name="senha"]').value;
            const tipoPessoa = document.querySelector('input[name="tipo_pessoa"]:checked').value;
            const inputCNPJ = document.getElementById('inputCNPJ');
            const inputCPF = document.getElementById('inputCPF');

            // Validar email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                alert('Por favor, insira um email válido');
                return false;
            }

            // Validar senha
            if (senha.length < 6) {
                e.preventDefault();
                alert('A senha deve ter no mínimo 6 caracteres');
                return false;
            }

            // Validar CNPJ ou CPF baseado no tipo de pessoa
            if (tipoPessoa === 'juridica') {
                const cnpj = inputCNPJ.value.replace(/\D/g, '');
                if (cnpj.length !== 14) {
                    e.preventDefault();
                    alert('Por favor, insira um CNPJ válido (14 dígitos)');
                    return false;
                }
            } else {
                const cpf = inputCPF.value.replace(/\D/g, '');
                if (cpf.length !== 11) {
                    e.preventDefault();
                    alert('Por favor, insira um CPF válido (11 dígitos)');
                    return false;
                }
            }
        });

        // Formatação de telefone
        function formatarTelefone(input) {
            let valor = input.value.replace(/\D/g, '');
            if (valor.length > 11) valor = valor.slice(0, 11);

            if (valor.length > 7) {
                valor = valor.slice(0, 5) + '-' + valor.slice(5);
            }
            if (valor.length > 5) {
                valor = '(' + valor.slice(0, 2) + ') ' + valor.slice(2);
            }

            input.value = valor;
        }

        // Formatação de CNPJ
        function formatarCNPJ(input) {
            let valor = input.value.replace(/\D/g, '');
            if (valor.length > 14) valor = valor.slice(0, 14);

            if (valor.length > 8) {
                valor = valor.slice(0, 2) + '.' + valor.slice(2, 5) + '.' + valor.slice(5, 8) + '/' + valor.slice(8);
            } else if (valor.length > 5) {
                valor = valor.slice(0, 2) + '.' + valor.slice(2, 5) + '.' + valor.slice(5);
            } else if (valor.length > 2) {
                valor = valor.slice(0, 2) + '.' + valor.slice(2);
            }

            input.value = valor;
        }

        // Formatação de CPF
        function formatarCPF(input) {
            let valor = input.value.replace(/\D/g, '');
            if (valor.length > 11) valor = valor.slice(0, 11);

            if (valor.length > 8) {
                valor = valor.slice(0, 3) + '.' + valor.slice(3, 6) + '.' + valor.slice(6, 9) + '-' + valor.slice(9);
            } else if (valor.length > 5) {
                valor = valor.slice(0, 3) + '.' + valor.slice(3, 6) + '.' + valor.slice(6);
            } else if (valor.length > 2) {
                valor = valor.slice(0, 3) + '.' + valor.slice(3);
            }

            input.value = valor;
        }

        // Função para mudar de plano
        function mudarPlano() {
            const planoSelect = document.getElementById('planoSelect');
            const planoId = planoSelect.value;

            if (planoId) {
                window.location.href = '?plano=' + planoId;
            } else {
                alert('Por favor, selecione um plano');
            }
        }

        // Adicionar listeners aos campos
        document.addEventListener('DOMContentLoaded', function() {
            const inputTelefone = document.querySelector('input[name="telefone"]');
            const inputCelular = document.querySelector('input[name="celular"]');
            const inputCNPJ = document.getElementById('inputCNPJ');
            const inputCPF = document.getElementById('inputCPF');

            if (inputTelefone) inputTelefone.addEventListener('input', function() { formatarTelefone(this); });
            if (inputCelular) inputCelular.addEventListener('input', function() { formatarTelefone(this); });
            if (inputCNPJ) inputCNPJ.addEventListener('input', function() { formatarCNPJ(this); });
            if (inputCPF) inputCPF.addEventListener('input', function() { formatarCPF(this); });

            // Inicializar toggle de tipo de pessoa
            const tipoPessoaRadios = document.querySelectorAll('input[name="tipo_pessoa"]');
            if (tipoPessoaRadios.length > 0) {
                toggleTipoPessoa(); // Inicializar com o valor padrão
            }
        });
    </script>
</body>
</html>

