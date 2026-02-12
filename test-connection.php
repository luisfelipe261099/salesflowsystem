<?php
/**
 * Teste de Conexão com Banco de Dados
 * SalesFlow - Sistema de Gestão Comercial
 */

// Configurações do banco de dados
$db_host = 'localhost';
$db_name = 'u182607388_salesflow_db';
$db_user = 'u182607388_salesflow_db';
$db_pass = 'T3cn0l0g1a@';
$db_charset = 'utf8mb4';

echo "<h1>🔌 Teste de Conexão - SalesFlow</h1>";
echo "<hr>";

// Teste 1: Verificar extensão PDO
echo "<h2>1️⃣ Verificando extensão PDO MySQL</h2>";
if (extension_loaded('pdo_mysql')) {
    echo "✅ <strong style='color: green;'>PDO MySQL está instalado</strong><br>";
} else {
    echo "❌ <strong style='color: red;'>PDO MySQL NÃO está instalado</strong><br>";
    die("Por favor, instale a extensão PDO MySQL");
}
echo "<br>";

// Teste 2: Tentar conexão
echo "<h2>2️⃣ Testando conexão com banco de dados</h2>";
echo "<strong>Host:</strong> $db_host<br>";
echo "<strong>Database:</strong> $db_name<br>";
echo "<strong>User:</strong> $db_user<br>";
echo "<strong>Password:</strong> " . str_repeat('*', strlen($db_pass)) . "<br>";
echo "<br>";

try {
    $dsn = "mysql:host=$db_host;dbname=$db_name;charset=$db_charset";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
    ];
    
    $conn = new PDO($dsn, $db_user, $db_pass, $options);
    
    echo "✅ <strong style='color: green;'>CONEXÃO ESTABELECIDA COM SUCESSO!</strong><br>";
    echo "<br>";
    
    // Teste 3: Verificar versão do MySQL
    echo "<h2>3️⃣ Informações do Servidor MySQL</h2>";
    $version = $conn->query('SELECT VERSION()')->fetchColumn();
    echo "<strong>Versão MySQL:</strong> $version<br>";
    echo "<br>";
    
    // Teste 4: Listar tabelas
    echo "<h2>4️⃣ Tabelas no banco de dados</h2>";
    $stmt = $conn->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (count($tables) > 0) {
        echo "✅ <strong style='color: green;'>Encontradas " . count($tables) . " tabelas:</strong><br>";
        echo "<ul>";
        foreach ($tables as $table) {
            echo "<li>$table</li>";
        }
        echo "</ul>";
    } else {
        echo "⚠️ <strong style='color: orange;'>Nenhuma tabela encontrada no banco de dados</strong><br>";
        echo "<p>Você precisa importar o arquivo <code>salesflow_db.sql</code></p>";
    }
    echo "<br>";
    
    // Teste 5: Verificar tabelas principais
    echo "<h2>5️⃣ Verificando tabelas principais</h2>";
    $required_tables = ['empresas', 'usuarios', 'clientes', 'produtos', 'vendas', 'orcamentos'];
    $missing_tables = [];
    
    foreach ($required_tables as $table) {
        if (in_array($table, $tables)) {
            echo "✅ Tabela <strong>$table</strong> existe<br>";
        } else {
            echo "❌ Tabela <strong style='color: red;'>$table</strong> NÃO existe<br>";
            $missing_tables[] = $table;
        }
    }
    
    if (count($missing_tables) > 0) {
        echo "<br>";
        echo "⚠️ <strong style='color: orange;'>ATENÇÃO: Faltam " . count($missing_tables) . " tabelas!</strong><br>";
        echo "<p>Por favor, importe o arquivo SQL completo no phpMyAdmin</p>";
    } else {
        echo "<br>";
        echo "✅ <strong style='color: green;'>Todas as tabelas principais estão presentes!</strong><br>";
    }
    echo "<br>";
    
    // Teste 6: Contar registros
    if (count($missing_tables) === 0) {
        echo "<h2>6️⃣ Contagem de registros</h2>";
        
        foreach ($required_tables as $table) {
            try {
                $stmt = $conn->query("SELECT COUNT(*) FROM $table");
                $count = $stmt->fetchColumn();
                echo "📊 Tabela <strong>$table</strong>: $count registro(s)<br>";
            } catch (PDOException $e) {
                echo "❌ Erro ao contar registros de <strong>$table</strong>: " . $e->getMessage() . "<br>";
            }
        }
    }
    
    echo "<br>";
    echo "<hr>";
    echo "<h2>✅ RESUMO</h2>";
    echo "<p style='color: green; font-size: 18px;'><strong>Conexão com banco de dados está funcionando perfeitamente!</strong></p>";
    echo "<p>Você pode acessar o sistema em: <a href='index.php'>index.php</a></p>";
    
} catch(PDOException $e) {
    echo "❌ <strong style='color: red;'>ERRO DE CONEXÃO!</strong><br>";
    echo "<br>";
    echo "<strong>Mensagem de erro:</strong><br>";
    echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px; color: red;'>";
    echo $e->getMessage();
    echo "</pre>";
    echo "<br>";
    echo "<h3>Possíveis soluções:</h3>";
    echo "<ol>";
    echo "<li>Verifique se o banco de dados <strong>$db_name</strong> foi criado no phpMyAdmin</li>";
    echo "<li>Verifique se o usuário <strong>$db_user</strong> tem permissões corretas</li>";
    echo "<li>Verifique se a senha está correta</li>";
    echo "<li>Verifique se o MySQL está rodando</li>";
    echo "</ol>";
}

echo "<br>";
echo "<hr>";
echo "<p style='color: #666; font-size: 12px;'>Teste realizado em: " . date('d/m/Y H:i:s') . "</p>";
echo "<p style='color: #666; font-size: 12px;'><strong>IMPORTANTE:</strong> Delete este arquivo após o teste por segurança!</p>";
?>

<style>
body {
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    max-width: 900px;
    margin: 40px auto;
    padding: 20px;
    background: #f5f5f5;
}

h1 {
    color: #007AFF;
    border-bottom: 3px solid #007AFF;
    padding-bottom: 10px;
}

h2 {
    color: #333;
    margin-top: 30px;
    background: white;
    padding: 10px 15px;
    border-radius: 5px;
    border-left: 4px solid #007AFF;
}

ul {
    background: white;
    padding: 20px 40px;
    border-radius: 5px;
}

li {
    padding: 5px 0;
}

hr {
    border: none;
    border-top: 2px solid #ddd;
    margin: 30px 0;
}
</style>

