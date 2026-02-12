<?php
/**
 * Página de Seleção de Planos
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/PlanoManager.php';

$planoManager = new PlanoManager();
$planos = $planoManager->getTodosPlanos();

$page_title = 'Escolha seu Plano';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - SalesFlow</title>
    <link rel="stylesheet" href="<?php echo APP_URL; ?>assets/css/design-system.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>assets/css/components.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        
        .planos-container {
            max-width: 1200px;
            width: 100%;
        }
        
        .planos-header {
            text-align: center;
            color: white;
            margin-bottom: 48px;
        }
        
        .planos-header h1 {
            font-size: 48px;
            font-weight: 700;
            margin-bottom: 16px;
        }
        
        .planos-header p {
            font-size: 20px;
            opacity: 0.9;
        }
        
        .planos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 32px;
            margin-bottom: 32px;
        }
        
        .plano-card {
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .plano-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.4);
        }
        
        .plano-card.destaque {
            border: 3px solid #007AFF;
            transform: scale(1.05);
        }
        
        .plano-card.destaque::before {
            content: '⭐ MAIS POPULAR';
            position: absolute;
            top: 20px;
            right: -35px;
            background: #007AFF;
            color: white;
            padding: 8px 40px;
            font-size: 12px;
            font-weight: 700;
            transform: rotate(45deg);
        }
        
        .plano-nome {
            font-size: 28px;
            font-weight: 700;
            color: #1d1d1f;
            margin-bottom: 8px;
        }
        
        .plano-descricao {
            color: #666;
            font-size: 15px;
            margin-bottom: 24px;
            min-height: 40px;
        }
        
        .plano-preco {
            margin-bottom: 32px;
        }
        
        .preco-valor {
            font-size: 56px;
            font-weight: 700;
            color: #007AFF;
            line-height: 1;
        }
        
        .preco-periodo {
            color: #666;
            font-size: 18px;
        }
        
        .plano-recursos {
            list-style: none;
            padding: 0;
            margin: 0 0 32px 0;
        }
        
        .plano-recursos li {
            padding: 12px 0;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 15px;
            color: #1d1d1f;
        }
        
        .plano-recursos li:last-child {
            border-bottom: none;
        }
        
        .plano-recursos li::before {
            content: '✓';
            color: #34C759;
            font-weight: 700;
            font-size: 20px;
        }
        
        .plano-recursos li.nao-incluso::before {
            content: '✗';
            color: #FF3B30;
        }
        
        .btn-selecionar {
            width: 100%;
            padding: 16px;
            background: #007AFF;
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.3s;
        }
        
        .btn-selecionar:hover {
            background: #0051D5;
        }
        
        .plano-card.destaque .btn-selecionar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        
        .plano-card.destaque .btn-selecionar:hover {
            background: linear-gradient(135deg, #5568d3 0%, #653a8b 100%);
        }
        
        .voltar-link {
            text-align: center;
            margin-top: 32px;
        }
        
        .voltar-link a {
            color: white;
            text-decoration: none;
            font-size: 16px;
            opacity: 0.9;
            transition: opacity 0.3s;
        }
        
        .voltar-link a:hover {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .planos-header h1 {
                font-size: 32px;
            }
            
            .planos-grid {
                grid-template-columns: 1fr;
            }
            
            .plano-card.destaque {
                transform: scale(1);
            }
        }
    </style>
</head>
<body>
    <div class="planos-container">
        <div class="planos-header">
            <h1>💎 Escolha seu Plano</h1>
            <p>Selecione o plano ideal para o seu negócio</p>
        </div>
        
        <div class="planos-grid">
            <?php foreach ($planos as $index => $plano): 
                $recursos = json_decode($plano['recursos'], true);
                $destaque = $plano['id'] == 2; // Plano Simples em destaque
            ?>
            <div class="plano-card <?php echo $destaque ? 'destaque' : ''; ?>">
                <div class="plano-nome"><?php echo htmlspecialchars($plano['nome']); ?></div>
                <div class="plano-descricao"><?php echo htmlspecialchars($plano['descricao']); ?></div>
                
                <div class="plano-preco">
                    <div class="preco-valor">R$ <?php echo number_format($plano['preco_mensal'], 2, ',', '.'); ?></div>
                    <div class="preco-periodo">por mês</div>
                </div>
                
                <ul class="plano-recursos">
                    <li><?php echo $plano['max_usuarios'] == 1 ? '1 vendedor' : "Até {$plano['max_usuarios']} vendedores"; ?></li>
                    <li>Produtos ilimitados</li>
                    <li>Clientes ilimitados</li>
                    <li>Vendas ilimitadas</li>
                    <li>Orçamentos ilimitados</li>
                    
                    <?php if ($recursos['pdf_personalizado']): ?>
                    <li>PDF personalizado</li>
                    <?php endif; ?>
                    
                    <?php if ($recursos['chatbot_whatsapp']): ?>
                    <li>Chatbot WhatsApp</li>
                    <?php else: ?>
                    <li class="nao-incluso">Chatbot WhatsApp</li>
                    <?php endif; ?>
                    
                    <?php if ($recursos['area_administrativa']): ?>
                    <li>Área administrativa</li>
                    <?php else: ?>
                    <li class="nao-incluso">Área administrativa</li>
                    <?php endif; ?>
                    
                    <?php if ($recursos['comissoes']): ?>
                    <li>Gestão de comissões</li>
                    <?php else: ?>
                    <li class="nao-incluso">Gestão de comissões</li>
                    <?php endif; ?>
                    
                    <?php if (isset($recursos['dashboard_gerencial']) && $recursos['dashboard_gerencial']): ?>
                    <li>Dashboard gerencial</li>
                    <?php endif; ?>
                    
                    <?php if (isset($recursos['api']) && $recursos['api']): ?>
                    <li>API para integrações</li>
                    <?php endif; ?>
                    
                    <li>Suporte: <?php echo ucfirst(str_replace('_', ' ', $recursos['suporte'])); ?></li>
                </ul>
                
                <a href="<?php echo APP_URL; ?>register.php?plano=<?php echo $plano['id']; ?>" class="btn-selecionar">
                    Escolher <?php echo $plano['nome']; ?>
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        
        <div class="voltar-link">
            <a href="<?php echo APP_URL; ?>login.php">← Voltar para o login</a>
        </div>
    </div>
</body>
</html>

