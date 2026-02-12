<?php
/**
 * Produtos
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Produtos';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];
$usuario_id = $_SESSION['usuario_id'];

$acao = $_GET['acao'] ?? 'listar';
$mensagem = '';
$erro = '';

// Deletar produto
if ($acao === 'deletar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $stmt = $db->prepare("UPDATE produtos SET ativo = FALSE WHERE id = :id AND empresa_id = :empresa_id");
        $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
        
        logAtividade($empresa_id, $usuario_id, 'deletar', 'produtos', "Produto #$id desativado");
        
        $mensagem = 'Produto desativado com sucesso!';
        $acao = 'listar';
    } catch(PDOException $e) {
        $erro = 'Erro ao desativar produto: ' . $e->getMessage();
    }
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($acao, ['novo', 'editar'])) {
    try {
        $dados = [
            'codigo' => $_POST['codigo'],
            'nome' => $_POST['nome'],
            'descricao' => $_POST['descricao'] ?? null,
            'categoria_id' => !empty($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : null,
            'unidade_medida' => $_POST['unidade'],
            'preco_custo' => (float)$_POST['preco_custo'],
            'preco_venda' => (float)$_POST['preco_venda'],
            'estoque_atual' => (float)$_POST['estoque_atual'],
            'estoque_minimo' => (float)$_POST['estoque_minimo'],
            'observacoes' => $_POST['observacoes'] ?? null
        ];

        if ($acao === 'novo') {
            $sql = "INSERT INTO produtos (empresa_id, codigo, nome, descricao, categoria_id, unidade_medida,
                    preco_custo, preco_venda, estoque_atual, estoque_minimo, observacoes)
                    VALUES (:empresa_id, :codigo, :nome, :descricao, :categoria_id, :unidade_medida,
                    :preco_custo, :preco_venda, :estoque_atual, :estoque_minimo, :observacoes)";
            
            $stmt = $db->prepare($sql);
            $stmt->execute(array_merge([':empresa_id' => $empresa_id], $dados));
            
            logAtividade($empresa_id, $usuario_id, 'criar', 'produtos', "Produto {$dados['nome']} criado");
            
            $mensagem = 'Produto cadastrado com sucesso!';
        } else {
            $id = (int)$_POST['id'];
            
            $sql = "UPDATE produtos SET codigo = :codigo, nome = :nome, descricao = :descricao,
                    categoria_id = :categoria_id, unidade_medida = :unidade_medida, preco_custo = :preco_custo,
                    preco_venda = :preco_venda, estoque_atual = :estoque_atual, estoque_minimo = :estoque_minimo,
                    observacoes = :observacoes
                    WHERE id = :id AND empresa_id = :empresa_id";
            
            $stmt = $db->prepare($sql);
            $stmt->execute(array_merge($dados, [':id' => $id, ':empresa_id' => $empresa_id]));
            
            logAtividade($empresa_id, $usuario_id, 'editar', 'produtos', "Produto {$dados['nome']} editado");
            
            $mensagem = 'Produto atualizado com sucesso!';
        }
        
        $acao = 'listar';
    } catch(PDOException $e) {
        $erro = 'Erro ao salvar produto: ' . $e->getMessage();
    }
}

// Listar produtos
if ($acao === 'listar') {
    $busca = $_GET['busca'] ?? '';
    $categoria_filtro = $_GET['categoria'] ?? '';
    
    $sql = "SELECT p.*, c.nome as categoria_nome
            FROM produtos p
            LEFT JOIN categorias c ON p.categoria_id = c.id
            WHERE p.empresa_id = :empresa_id AND p.ativo = TRUE";
    
    $params = [':empresa_id' => $empresa_id];
    
    if ($busca) {
        $sql .= " AND (p.codigo LIKE :busca OR p.nome LIKE :busca OR p.descricao LIKE :busca)";
        $params[':busca'] = "%$busca%";
    }
    
    if ($categoria_filtro) {
        $sql .= " AND p.categoria_id = :categoria";
        $params[':categoria'] = $categoria_filtro;
    }
    
    $sql .= " ORDER BY p.nome ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $produtos = $stmt->fetchAll();
    
    // Buscar categorias para filtro
    $stmt = $db->prepare("SELECT * FROM categorias WHERE empresa_id = :empresa_id AND ativo = TRUE ORDER BY nome");
    $stmt->execute([':empresa_id' => $empresa_id]);
    $categorias = $stmt->fetchAll();
}

// Buscar produto para edição
$produto = null;
if ($acao === 'editar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM produtos WHERE id = :id AND empresa_id = :empresa_id");
    $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
    $produto = $stmt->fetch();
    
    if (!$produto) {
        header('Location: produtos.php');
        exit;
    }
}

// Buscar categorias para formulário
if ($acao === 'novo' || $acao === 'editar') {
    $stmt = $db->prepare("SELECT * FROM categorias WHERE empresa_id = :empresa_id AND ativo = TRUE ORDER BY nome");
    $stmt->execute([':empresa_id' => $empresa_id]);
    $categorias = $stmt->fetchAll();
}
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success" style="margin-bottom: 20px;">
        ✅ <?php echo htmlspecialchars($mensagem); ?>
    </div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-error" style="margin-bottom: 20px;">
        ❌ <?php echo htmlspecialchars($erro); ?>
    </div>
<?php endif; ?>

<?php if ($acao === 'listar'): ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Produtos</h1>
        <p class="page-subtitle">Gerencie seu catálogo de produtos</p>
    </div>
    <div class="page-actions">
        <a href="produtos.php?acao=novo" class="btn btn-primary">
            <span class="icon">➕</span>
            Novo Produto
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" action="">
            <div class="filters-grid">
                <input type="search" name="busca" placeholder="Buscar por código, nome ou descrição..." 
                       class="form-input" value="<?php echo htmlspecialchars($busca); ?>">
                
                <select name="categoria" class="form-input">
                    <option value="">Todas as categorias</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $categoria_filtro == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nome']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                
                <div>
                    <button type="submit" class="btn btn-secondary">Filtrar</button>
                    <a href="produtos.php" class="btn btn-outline">Limpar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Lista de Produtos -->
<div class="card">
    <div class="card-body">
        <?php if (empty($produtos)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📦</div>
                <div class="empty-state-title">Nenhum produto encontrado</div>
                <div class="empty-state-description">
                    <?php if ($busca || $categoria_filtro): ?>
                        Tente ajustar os filtros de busca
                    <?php else: ?>
                        Cadastre seu primeiro produto para começar
                    <?php endif; ?>
                </div>
                <a href="produtos.php?acao=novo" class="btn btn-primary">Cadastrar Produto</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Nome</th>
                            <th>Categoria</th>
                            <th>Unidade</th>
                            <th>Preço Custo</th>
                            <th>Preço Venda</th>
                            <th>Estoque</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($produtos as $prod): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($prod['codigo']); ?></strong></td>
                            <td><?php echo htmlspecialchars($prod['nome']); ?></td>
                            <td><?php echo htmlspecialchars($prod['categoria_nome'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($prod['unidade_medida'] ?? 'UN'); ?></td>
                            <td><?php echo formatarMoeda($prod['preco_custo']); ?></td>
                            <td><strong><?php echo formatarMoeda($prod['preco_venda']); ?></strong></td>
                            <td>
                                <?php 
                                $estoque_baixo = $prod['estoque_atual'] <= $prod['estoque_minimo'];
                                $class = $estoque_baixo ? 'badge-danger' : 'badge-success';
                                ?>
                                <span class="badge <?php echo $class; ?>">
                                    <?php echo number_format($prod['estoque_atual'], 2, ',', '.'); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($estoque_baixo): ?>
                                    <span class="badge badge-warning">⚠️ Estoque Baixo</span>
                                <?php else: ?>
                                    <span class="badge badge-success">✓ OK</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="produtos.php?acao=editar&id=<?php echo $prod['id']; ?>" 
                                       class="btn btn-sm btn-outline" title="Editar">
                                        ✏️
                                    </a>
                                    <a href="produtos.php?acao=deletar&id=<?php echo $prod['id']; ?>" 
                                       class="btn btn-sm btn-danger" title="Desativar"
                                       onclick="return confirm('Tem certeza que deseja desativar este produto?')">
                                        🗑️
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php elseif ($acao === 'novo' || $acao === 'editar'): ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?php echo $acao === 'novo' ? 'Novo Produto' : 'Editar Produto'; ?></h1>
        <p class="page-subtitle">Preencha os dados do produto</p>
    </div>
</div>

<form method="POST" action="">
    <?php if ($produto): ?>
        <input type="hidden" name="id" value="<?php echo $produto['id']; ?>">
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Informações do Produto</h3>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Código *</label>
                    <input type="text" name="codigo" class="form-input" required
                           value="<?php echo htmlspecialchars($produto['codigo'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nome *</label>
                    <input type="text" name="nome" class="form-input" required
                           value="<?php echo htmlspecialchars($produto['nome'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Descrição</label>
                <textarea name="descricao" class="form-input" rows="3"><?php echo htmlspecialchars($produto['descricao'] ?? ''); ?></textarea>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Categoria</label>
                    <select name="categoria_id" class="form-input">
                        <option value="">Sem categoria</option>
                        <?php foreach ($categorias as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"
                                <?php echo ($produto && $produto['categoria_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['nome']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Unidade *</label>
                    <select name="unidade" class="form-input" required>
                        <option value="">Selecione...</option>
                        <?php
                        $unidades = ['UN' => 'Unidade', 'CX' => 'Caixa', 'PC' => 'Peça', 'KG' => 'Quilograma',
                                     'L' => 'Litro', 'M' => 'Metro', 'M2' => 'Metro Quadrado', 'M3' => 'Metro Cúbico'];
                        foreach ($unidades as $sigla => $nome) {
                            $selected = ($produto && $produto['unidade_medida'] === $sigla) ? 'selected' : '';
                            echo "<option value='$sigla' $selected>$sigla - $nome</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Preço de Custo *</label>
                    <input type="number" name="preco_custo" class="form-input" required step="0.01" min="0"
                           value="<?php echo $produto['preco_custo'] ?? '0'; ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Preço de Venda *</label>
                    <input type="number" name="preco_venda" class="form-input" required step="0.01" min="0"
                           value="<?php echo $produto['preco_venda'] ?? '0'; ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Estoque Atual *</label>
                    <input type="number" name="estoque_atual" class="form-input" required step="0.001" min="0"
                           value="<?php echo $produto['estoque_atual'] ?? '0'; ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Estoque Mínimo *</label>
                    <input type="number" name="estoque_minimo" class="form-input" required step="0.001" min="0"
                           value="<?php echo $produto['estoque_minimo'] ?? '0'; ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea name="observacoes" class="form-input" rows="4"><?php echo htmlspecialchars($produto['observacoes'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>
    
    <div class="form-actions" style="margin-top: 24px;">
        <button type="submit" class="btn btn-primary">Salvar Produto</button>
        <a href="produtos.php" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

