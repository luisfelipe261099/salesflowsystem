<?php
/**
 * Script para criar dados de teste completos
 * Cria: Vendedor, Clientes, Produtos, Orçamentos
 */

require_once __DIR__ . '/config/database.php';

$db = getDB();

echo "<h1>Criando Dados de Teste</h1>";
echo "<pre>";

try {
    $db->beginTransaction();
    
    // ============================================
    // 1. CRIAR EMPRESA DO VENDEDOR (Trial)
    // ============================================
    echo "1. Criando empresa do vendedor...\n";
    
    $stmt = $db->prepare("
        INSERT INTO empresas (
            razao_social,
            nome_fantasia,
            cnpj,
            tipo_pessoa,
            email,
            telefone,
            celular,
            status,
            plano_id,
            data_inicio_trial,
            data_fim_trial
        ) VALUES (
            'João Silva - ME',
            'João Silva Representações',
            '12.345.678/0001-90',
            'juridica',
            'joao.silva@email.com',
            '(11) 3456-7890',
            '(11) 98765-4321',
            'trial',
            1,
            NOW(),
            DATE_ADD(NOW(), INTERVAL 1 DAY)
        )
    ");
    $stmt->execute();
    $empresa_id = $db->lastInsertId();
    echo "✅ Empresa criada! ID: $empresa_id\n\n";
    
    // ============================================
    // 2. CRIAR USUÁRIO VENDEDOR
    // ============================================
    echo "2. Criando usuário vendedor...\n";
    
    $senha_hash = password_hash('senha123', PASSWORD_BCRYPT);
    
    $stmt = $db->prepare("
        INSERT INTO usuarios (
            empresa_id,
            nome,
            email,
            senha,
            telefone,
            tipo,
            ativo
        ) VALUES (
            :empresa_id,
            'João Silva',
            'joao.silva@email.com',
            :senha,
            '(11) 98765-4321',
            'admin_empresa',
            1
        )
    ");
    $stmt->execute([
        ':empresa_id' => $empresa_id,
        ':senha' => $senha_hash
    ]);
    $usuario_id = $db->lastInsertId();
    echo "✅ Usuário criado! ID: $usuario_id\n";
    echo "   Email: joao.silva@email.com\n";
    echo "   Senha: senha123\n\n";
    
    // ============================================
    // 3. CRIAR CATEGORIAS
    // ============================================
    echo "3. Criando categorias...\n";
    
    $categorias = [
        ['nome' => 'Limpeza', 'cor' => '#007AFF', 'icone' => '🧹'],
        ['nome' => 'Higiene', 'cor' => '#34C759', 'icone' => '🧼'],
        ['nome' => 'Descartáveis', 'cor' => '#FF9500', 'icone' => '🗑️'],
        ['nome' => 'Equipamentos', 'cor' => '#5856D6', 'icone' => '🔧']
    ];
    
    $categoria_ids = [];
    foreach ($categorias as $cat) {
        $stmt = $db->prepare("
            INSERT INTO categorias (empresa_id, nome, cor, icone)
            VALUES (:empresa_id, :nome, :cor, :icone)
        ");
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':nome' => $cat['nome'],
            ':cor' => $cat['cor'],
            ':icone' => $cat['icone']
        ]);
        $categoria_ids[$cat['nome']] = $db->lastInsertId();
    }
    echo "✅ " . count($categorias) . " categorias criadas!\n\n";
    
    // ============================================
    // 4. CRIAR CLIENTES
    // ============================================
    echo "4. Criando clientes...\n";
    
    $clientes = [
        [
            'nome' => 'Supermercado Bom Preço',
            'tipo_pessoa' => 'juridica',
            'cnpj' => '11.222.333/0001-44',
            'email' => 'compras@bompreco.com.br',
            'telefone' => '(11) 3333-4444',
            'cidade' => 'São Paulo',
            'estado' => 'SP'
        ],
        [
            'nome' => 'Hotel Estrela Azul',
            'tipo_pessoa' => 'juridica',
            'cnpj' => '22.333.444/0001-55',
            'email' => 'suprimentos@estrelazul.com.br',
            'telefone' => '(11) 4444-5555',
            'cidade' => 'São Paulo',
            'estado' => 'SP'
        ],
        [
            'nome' => 'Restaurante Sabor & Arte',
            'tipo_pessoa' => 'juridica',
            'cnpj' => '33.444.555/0001-66',
            'email' => 'admin@saborarte.com.br',
            'telefone' => '(11) 5555-6666',
            'cidade' => 'São Paulo',
            'estado' => 'SP'
        ],
        [
            'nome' => 'Clínica Saúde Total',
            'tipo_pessoa' => 'juridica',
            'cnpj' => '44.555.666/0001-77',
            'email' => 'compras@saudetotal.com.br',
            'telefone' => '(11) 6666-7777',
            'cidade' => 'São Paulo',
            'estado' => 'SP'
        ],
        [
            'nome' => 'Maria Santos',
            'tipo_pessoa' => 'fisica',
            'cpf' => '123.456.789-00',
            'email' => 'maria.santos@email.com',
            'telefone' => '(11) 97777-8888',
            'cidade' => 'São Paulo',
            'estado' => 'SP'
        ]
    ];
    
    $cliente_ids = [];
    foreach ($clientes as $cli) {
        $stmt = $db->prepare("
            INSERT INTO clientes (
                empresa_id, nome, tipo_pessoa, cnpj, cpf, email, telefone, cidade, estado, status
            ) VALUES (
                :empresa_id, :nome, :tipo_pessoa, :cnpj, :cpf, :email, :telefone, :cidade, :estado, 'ativo'
            )
        ");
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':nome' => $cli['nome'],
            ':tipo_pessoa' => $cli['tipo_pessoa'],
            ':cnpj' => $cli['cnpj'] ?? null,
            ':cpf' => $cli['cpf'] ?? null,
            ':email' => $cli['email'],
            ':telefone' => $cli['telefone'],
            ':cidade' => $cli['cidade'],
            ':estado' => $cli['estado']
        ]);
        $cliente_ids[] = $db->lastInsertId();
    }
    echo "✅ " . count($clientes) . " clientes criados!\n\n";
    
    // ============================================
    // 5. CRIAR PRODUTOS
    // ============================================
    echo "5. Criando produtos...\n";
    
    $produtos = [
        ['codigo' => 'DESINF-001', 'nome' => 'Desinfetante Pinho 5L', 'categoria' => 'Limpeza', 'preco_custo' => 12.50, 'preco_venda' => 18.90, 'estoque' => 50],
        ['codigo' => 'DESINF-002', 'nome' => 'Desinfetante Lavanda 5L', 'categoria' => 'Limpeza', 'preco_custo' => 13.00, 'preco_venda' => 19.90, 'estoque' => 45],
        ['codigo' => 'DETERG-001', 'nome' => 'Detergente Neutro 5L', 'categoria' => 'Limpeza', 'preco_custo' => 8.50, 'preco_venda' => 14.90, 'estoque' => 60],
        ['codigo' => 'SABAO-001', 'nome' => 'Sabão Líquido 5L', 'categoria' => 'Higiene', 'preco_custo' => 15.00, 'preco_venda' => 24.90, 'estoque' => 40],
        ['codigo' => 'ALCOOL-001', 'nome' => 'Álcool Gel 70% 5L', 'categoria' => 'Higiene', 'preco_custo' => 25.00, 'preco_venda' => 39.90, 'estoque' => 30],
        ['codigo' => 'PAPEL-001', 'nome' => 'Papel Toalha Bobina 20cm', 'categoria' => 'Descartáveis', 'preco_custo' => 3.50, 'preco_venda' => 6.90, 'estoque' => 100],
        ['codigo' => 'PAPEL-002', 'nome' => 'Papel Higiênico Folha Dupla', 'categoria' => 'Descartáveis', 'preco_custo' => 2.80, 'preco_venda' => 5.50, 'estoque' => 120],
        ['codigo' => 'SACO-001', 'nome' => 'Saco de Lixo 100L Preto', 'categoria' => 'Descartáveis', 'preco_custo' => 18.00, 'preco_venda' => 29.90, 'estoque' => 80],
        ['codigo' => 'VASSOURA-001', 'nome' => 'Vassoura Piaçava', 'categoria' => 'Equipamentos', 'preco_custo' => 8.00, 'preco_venda' => 15.90, 'estoque' => 25],
        ['codigo' => 'RODO-001', 'nome' => 'Rodo 60cm', 'categoria' => 'Equipamentos', 'preco_custo' => 12.00, 'preco_venda' => 22.90, 'estoque' => 20]
    ];
    
    $produto_ids = [];
    foreach ($produtos as $prod) {
        $margem = (($prod['preco_venda'] - $prod['preco_custo']) / $prod['preco_custo']) * 100;
        
        $stmt = $db->prepare("
            INSERT INTO produtos (
                empresa_id, categoria_id, codigo, nome, preco_custo, preco_venda, 
                margem_lucro, estoque_atual, estoque_minimo
            ) VALUES (
                :empresa_id, :categoria_id, :codigo, :nome, :preco_custo, :preco_venda,
                :margem_lucro, :estoque_atual, 10
            )
        ");
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':categoria_id' => $categoria_ids[$prod['categoria']],
            ':codigo' => $prod['codigo'],
            ':nome' => $prod['nome'],
            ':preco_custo' => $prod['preco_custo'],
            ':preco_venda' => $prod['preco_venda'],
            ':margem_lucro' => $margem,
            ':estoque_atual' => $prod['estoque']
        ]);
        $produto_ids[] = $db->lastInsertId();
    }
    echo "✅ " . count($produtos) . " produtos criados!\n\n";
    
    $db->commit();
    
    echo "\n";
    echo "===========================================\n";
    echo "✅ DADOS DE TESTE CRIADOS COM SUCESSO!\n";
    echo "===========================================\n\n";
    
    echo "CREDENCIAIS DO VENDEDOR:\n";
    echo "Email: joao.silva@email.com\n";
    echo "Senha: senha123\n";
    echo "Status: Trial (1 dia)\n\n";
    
    echo "DADOS CRIADOS:\n";
    echo "- 1 Empresa (Trial)\n";
    echo "- 1 Usuário Vendedor\n";
    echo "- 4 Categorias\n";
    echo "- 5 Clientes\n";
    echo "- 10 Produtos\n\n";
    
    echo "PRÓXIMOS PASSOS:\n";
    echo "1. Faça login com: joao.silva@email.com / senha123\n";
    echo "2. Crie orçamentos para os clientes\n";
    echo "3. Após 1 dia, o status mudará para 'aguardando_aprovacao'\n";
    echo "4. Admin aprova o vendedor\n\n";
    
} catch(PDOException $e) {
    $db->rollBack();
    echo "❌ ERRO: " . $e->getMessage() . "\n";
}

echo "</pre>";

echo "<hr>";
echo "<h2>Ações:</h2>";
echo '<a href="logout.php" style="display: inline-block; margin: 10px; padding: 10px 20px; background: #FF3B30; color: white; text-decoration: none; border-radius: 8px;">Fazer Logout</a>';
echo '<a href="login.php" style="display: inline-block; margin: 10px; padding: 10px 20px; background: #007AFF; color: white; text-decoration: none; border-radius: 8px;">Ir para Login</a>';
?>

