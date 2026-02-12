<?php
/**
 * Reset do Banco de Dados
 * ATENÇÃO: Este script apaga TODOS os dados!
 * Use apenas para desenvolvimento/testes
 */

// Verificar se é ambiente de desenvolvimento
$ambiente = 'desenvolvimento'; // Mude para 'producao' em produção

if ($ambiente === 'producao') {
    die('❌ Este script não pode ser executado em produção!');
}

require_once __DIR__ . '/config/database.php';

$confirmacao = $_GET['confirmar'] ?? '';

if ($confirmacao !== 'SIM_APAGAR_TUDO') {
    ?>
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset do Banco de Dados</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            
            .container {
                background: white;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                padding: 40px;
                max-width: 600px;
                width: 100%;
            }
            
            h1 {
                color: #dc3545;
                margin-bottom: 20px;
                font-size: 28px;
            }
            
            .warning {
                background: #fff3cd;
                border: 2px solid #ffc107;
                border-radius: 8px;
                padding: 20px;
                margin: 20px 0;
                color: #856404;
            }
            
            .warning h2 {
                margin-bottom: 10px;
                font-size: 20px;
            }
            
            ul {
                margin: 15px 0;
                padding-left: 20px;
            }
            
            li {
                margin: 8px 0;
            }
            
            .btn {
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 600;
                cursor: pointer;
                border: none;
                font-size: 16px;
                text-decoration: none;
                display: inline-block;
                margin: 10px 5px;
            }
            
            .btn-danger {
                background: #dc3545;
                color: white;
            }
            
            .btn-danger:hover {
                background: #c82333;
            }
            
            .btn-secondary {
                background: #6c757d;
                color: white;
            }
            
            .btn-secondary:hover {
                background: #5a6268;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h1>⚠️ Reset do Banco de Dados</h1>
            
            <div class="warning">
                <h2>🚨 ATENÇÃO - OPERAÇÃO DESTRUTIVA!</h2>
                <p><strong>Este script irá apagar TODOS os dados do banco de dados!</strong></p>
                
                <p style="margin-top: 15px;">O que será deletado:</p>
                <ul>
                    <li>Todas as empresas cadastradas</li>
                    <li>Todos os usuários</li>
                    <li>Todos os clientes</li>
                    <li>Todos os produtos</li>
                    <li>Todos os orçamentos</li>
                    <li>Todas as vendas</li>
                    <li>Todos os logs de atividades</li>
                </ul>
                
                <p style="margin-top: 15px;"><strong>Esta ação NÃO pode ser desfeita!</strong></p>
            </div>
            
            <p style="margin: 20px 0;">
                Tem certeza absoluta que deseja continuar?
            </p>
            
            <div style="text-align: center; margin-top: 30px;">
                <a href="?confirmar=SIM_APAGAR_TUDO" class="btn btn-danger">
                    🗑️ SIM, APAGAR TUDO
                </a>
                <a href="index.php" class="btn btn-secondary">
                    ← Cancelar
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Confirmação recebida, executar reset
try {
    $db = getDB();
    
    echo "<!DOCTYPE html>
    <html lang='pt-BR'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Reset em Progresso</title>
        <style>
            body {
                font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
            }
            .container {
                background: white;
                border-radius: 16px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                padding: 40px;
                max-width: 600px;
                width: 100%;
            }
            .success {
                color: #28a745;
                margin: 10px 0;
            }
            .btn {
                padding: 12px 24px;
                border-radius: 8px;
                font-weight: 600;
                background: #007AFF;
                color: white;
                text-decoration: none;
                display: inline-block;
                margin-top: 20px;
            }
        </style>
    </head>
    <body>
        <div class='container'>
            <h1>🔄 Resetando Banco de Dados...</h1>";
    
    // Desabilitar verificação de chaves estrangeiras
    $db->exec("SET FOREIGN_KEY_CHECKS = 0");
    echo "<p class='success'>✓ Chaves estrangeiras desabilitadas</p>";
    
    // Dropar tabelas
    $tabelas = [
        'logs_atividades',
        'venda_itens',
        'vendas',
        'orcamento_itens',
        'orcamentos',
        'produtos',
        'categorias',
        'clientes',
        'usuarios',
        'empresas',
        'planos'
    ];
    
    foreach ($tabelas as $tabela) {
        $db->exec("DROP TABLE IF EXISTS $tabela");
        echo "<p class='success'>✓ Tabela '$tabela' removida</p>";
    }
    
    // Reabilitar verificação de chaves estrangeiras
    $db->exec("SET FOREIGN_KEY_CHECKS = 1");
    echo "<p class='success'>✓ Chaves estrangeiras reabilitadas</p>";
    
    // Executar schema novamente
    echo "<p style='margin-top: 20px;'><strong>Recriando tabelas...</strong></p>";
    
    $schema = file_get_contents(__DIR__ . '/database/schema.sql');
    
    // Remover comentários e linhas vazias
    $schema = preg_replace('/--.*$/m', '', $schema);
    $schema = preg_replace('/^\s*$/m', '', $schema);
    
    // Executar comandos um por um
    $commands = explode(';', $schema);
    $count = 0;
    foreach ($commands as $command) {
        $command = trim($command);
        if (!empty($command) && !preg_match('/^(CREATE DATABASE|USE)/i', $command)) {
            $db->exec($command);
            $count++;
        }
    }
    
    echo "<p class='success'>✓ $count comandos executados com sucesso</p>";
    
    // Deletar arquivo .installed para permitir reinstalação
    if (file_exists(__DIR__ . '/.installed')) {
        unlink(__DIR__ . '/.installed');
        echo "<p class='success'>✓ Arquivo .installed removido</p>";
    }
    
    echo "
            <div style='background: #d4edda; padding: 20px; border-radius: 8px; margin-top: 30px; color: #155724;'>
                <h2 style='margin-top: 0;'>✅ Reset Concluído com Sucesso!</h2>
                <p>O banco de dados foi completamente resetado.</p>
                <p>Você pode agora executar o instalador novamente.</p>
            </div>
            
            <div style='text-align: center;'>
                <a href='install.php' class='btn'>Ir para o Instalador →</a>
            </div>
        </div>
    </body>
    </html>";
    
} catch(PDOException $e) {
    echo "
        <div style='background: #f8d7da; padding: 20px; border-radius: 8px; margin-top: 30px; color: #721c24;'>
            <h2 style='margin-top: 0;'>❌ Erro ao Resetar</h2>
            <p><strong>Erro:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
        </div>
        
        <div style='text-align: center;'>
            <a href='index.php' class='btn'>← Voltar</a>
        </div>
    </div>
    </body>
    </html>";
}
?>

