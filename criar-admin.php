<?php
/**
 * Script para criar usuário Admin do Sistema
 */

require_once __DIR__ . '/config/database.php';

$db = getDB();

echo "<h1>Criar Usuário Admin do Sistema</h1>";
echo "<pre>";

try {
    // Verificar se já existe empresa admin
    $stmt = $db->query("SELECT id FROM empresas WHERE id = 1");
    $empresa_admin = $stmt->fetch();
    
    if (!$empresa_admin) {
        echo "Criando empresa administrativa...\n";
        $stmt = $db->prepare("
            INSERT INTO empresas (
                id,
                razao_social,
                nome_fantasia,
                cnpj,
                email,
                status,
                plano_id,
                data_inicio_trial,
                data_fim_trial
            ) VALUES (
                1,
                'SalesFlow Administração',
                'SalesFlow Admin',
                '00000000000000',
                'admin@salesflow.com',
                'ativo',
                NULL,
                NOW(),
                DATE_ADD(NOW(), INTERVAL 999 YEAR)
            )
        ");
        $stmt->execute();
        echo "✅ Empresa administrativa criada!\n\n";
    } else {
        echo "✅ Empresa administrativa já existe (ID: 1)\n\n";
    }
    
    // Verificar se já existe usuário admin
    $stmt = $db->query("SELECT id, email FROM usuarios WHERE tipo = 'admin_sistema' LIMIT 1");
    $admin_existente = $stmt->fetch();
    
    if ($admin_existente) {
        echo "⚠️ Já existe um usuário admin do sistema!\n";
        echo "Email: " . $admin_existente['email'] . "\n";
        echo "ID: " . $admin_existente['id'] . "\n\n";
        
        echo "Deseja resetar a senha? (Será definida como 'admin123')\n";
        echo "<a href='?resetar=1' style='display: inline-block; margin-top: 10px; padding: 10px 20px; background: #007AFF; color: white; text-decoration: none; border-radius: 8px;'>Resetar Senha</a>\n";
        
        if (isset($_GET['resetar'])) {
            $senha_hash = password_hash('admin123', PASSWORD_BCRYPT);
            $stmt = $db->prepare("UPDATE usuarios SET senha = :senha WHERE id = :id");
            $stmt->execute([
                ':senha' => $senha_hash,
                ':id' => $admin_existente['id']
            ]);
            
            echo "\n✅ Senha resetada com sucesso!\n";
            echo "Email: admin@salesflow.com\n";
            echo "Senha: admin123\n";
        }
        
    } else {
        echo "Criando usuário Admin do Sistema...\n";
        
        $senha_hash = password_hash('admin123', PASSWORD_BCRYPT);
        
        $stmt = $db->prepare("
            INSERT INTO usuarios (
                empresa_id,
                nome,
                email,
                senha,
                tipo,
                telefone,
                ativo
            ) VALUES (
                1,
                'Administrador do Sistema',
                'admin@salesflow.com',
                :senha,
                'admin_sistema',
                '(00) 00000-0000',
                1
            )
        ");
        
        $stmt->execute([':senha' => $senha_hash]);
        
        echo "✅ Usuário Admin criado com sucesso!\n\n";
        echo "===========================================\n";
        echo "CREDENCIAIS DE ACESSO:\n";
        echo "===========================================\n";
        echo "Email: admin@salesflow.com\n";
        echo "Senha: admin123\n";
        echo "===========================================\n\n";
        echo "Acesse: http://localhost/sistema_de_venda/login.php\n";
    }
    
} catch(PDOException $e) {
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "</pre>";

echo "<hr>";
echo "<h2>Ações:</h2>";
echo '<a href="login.php" style="display: inline-block; margin: 10px; padding: 10px 20px; background: #007AFF; color: white; text-decoration: none; border-radius: 8px;">Ir para Login</a>';
echo '<a href="admin/dashboard.php" style="display: inline-block; margin: 10px; padding: 10px 20px; background: #34C759; color: white; text-decoration: none; border-radius: 8px;">Painel Admin</a>';
?>

