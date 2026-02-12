<?php
/**
 * Produtos
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Produtos';
require_once __DIR__ . '/../includes/header.php';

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
            'preco_custo' => !empty($_POST['preco_custo']) ? (float)$_POST['preco_custo'] : 0,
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

                <div style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-secondary" style="flex: 1;">🔍 Filtrar</button>
                    <a href="produtos.php" class="btn btn-outline" style="flex: 1;">✖️ Limpar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<style>
.filters-grid {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 12px;
    align-items: center;
}

@media (max-width: 768px) {
    .filters-grid {
        grid-template-columns: 1fr;
    }
}
</style>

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
                            <td data-label="Código"><strong><?php echo htmlspecialchars($prod['codigo']); ?></strong></td>
                            <td data-label="Nome"><?php echo htmlspecialchars($prod['nome']); ?></td>
                            <td data-label="Categoria"><?php echo htmlspecialchars($prod['categoria_nome'] ?? '-'); ?></td>
                            <td data-label="Unidade"><?php echo htmlspecialchars($prod['unidade_medida'] ?? 'UN'); ?></td>
                            <td data-label="Preço Custo"><?php echo formatarMoeda($prod['preco_custo']); ?></td>
                            <td data-label="Preço Venda"><strong><?php echo formatarMoeda($prod['preco_venda']); ?></strong></td>
                            <td data-label="Estoque">
                                <?php
                                $estoque_baixo = $prod['estoque_atual'] <= $prod['estoque_minimo'];
                                $class = $estoque_baixo ? 'badge-danger' : 'badge-success';
                                ?>
                                <span class="badge <?php echo $class; ?>">
                                    <?php echo number_format($prod['estoque_atual'], 2, ',', '.'); ?>
                                </span>
                            </td>
                            <td data-label="Status">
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
                                        ✏️ Editar
                                    </a>
                                    <a href="produtos.php?acao=deletar&id=<?php echo $prod['id']; ?>"
                                       class="btn btn-sm btn-danger" title="Desativar"
                                       onclick="return confirm('Tem certeza que deseja desativar este produto?')">
                                        🗑️ Deletar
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

    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">📦 Informações Básicas</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-2 gap-4">
                <div class="form-group">
                    <label class="form-label">Código *</label>
                    <input type="text" name="codigo" class="form-input" required placeholder="Ex: PROD001"
                           value="<?php echo htmlspecialchars($produto['codigo'] ?? ''); ?>">
                    <small style="color: #666; font-size: 13px;">Código único do produto</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Unidade de Medida *</label>
                    <select name="unidade" class="form-input" required>
                        <option value="">Selecione...</option>
                        <?php
                        $unidades = [
                            'UN' => '📦 Unidade',
                            'CX' => '📦 Caixa',
                            'PC' => '🔧 Peça',
                            'KG' => '⚖️ Quilograma',
                            'L' => '🧴 Litro',
                            'M' => '📏 Metro',
                            'M2' => '📐 Metro Quadrado',
                            'M3' => '📦 Metro Cúbico'
                        ];
                        foreach ($unidades as $sigla => $nome) {
                            $selected = ($produto && $produto['unidade_medida'] === $sigla) ? 'selected' : '';
                            echo "<option value='$sigla' $selected>$nome</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Nome do Produto *</label>
                <input type="text" name="nome" class="form-input" required placeholder="Ex: Desinfetante Pinho 5L"
                       value="<?php echo htmlspecialchars($produto['nome'] ?? ''); ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Descrição</label>
                <textarea name="descricao" class="form-input" rows="3" placeholder="Descrição detalhada do produto..."><?php echo htmlspecialchars($produto['descricao'] ?? ''); ?></textarea>
            </div>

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
        </div>
    </div>

    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">💰 Preços</h3>
        </div>
        <div class="card-body">
                <div class="form-group">
                    <label class="form-label">💵 Preço de Custo</label>
                    <div style="position: relative;">
                        <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #666; font-weight: 600;">R$</span>
                        <input type="number" name="preco_custo" class="form-input" step="0.01" min="0"
                               style="padding-left: 40px;" placeholder="0,00"
                               value="<?php echo $produto['preco_custo'] ?? ''; ?>" onchange="calcularMargem()">
                    </div>
                    <small style="color: #666; font-size: 13px;">Opcional - Quanto você paga pelo produto</small>
                </div>

                <div class="form-group">
                    <label class="form-label">💰 Preço de Venda *</label>
                    <div style="position: relative;">
                        <span style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #666; font-weight: 600;">R$</span>
                        <input type="number" name="preco_venda" class="form-input" required step="0.01" min="0.01"
                               style="padding-left: 40px;" placeholder="0,00"
                               value="<?php echo $produto['preco_venda'] ?? ''; ?>" onchange="calcularMargem()">
                    </div>
                    <small style="color: #666; font-size: 13px;">Obrigatório - Quanto você vende o produto</small>
                </div>
            </div>

            <div id="margemLucro" style="padding: 16px; background: #f0f9ff; border-radius: 12px; border: 2px solid #0ea5e9; display: none; margin-top: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-weight: 600; color: #0369a1;">📊 Margem de Lucro:</span>
                    <span id="margemValor" style="font-size: 20px; font-weight: 700; color: #0369a1;">0%</span>
                </div>
            </div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">📊 Estoque</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-2 gap-4">
                <div class="form-group">
                    <label class="form-label">Estoque Atual *</label>
                    <input type="number" name="estoque_atual" class="form-input" required step="0.001" min="0"
                           placeholder="0" value="<?php echo $produto['estoque_atual'] ?? '0'; ?>">
                    <small style="color: #666; font-size: 13px;">Quantidade disponível</small>
                </div>

                <div class="form-group">
                    <label class="form-label">Estoque Mínimo *</label>
                    <input type="number" name="estoque_minimo" class="form-input" required step="0.001" min="0"
                           placeholder="0" value="<?php echo $produto['estoque_minimo'] ?? '0'; ?>">
                    <small style="color: #666; font-size: 13px;">Alerta quando atingir este valor</small>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea name="observacoes" class="form-input" rows="3" placeholder="Informações adicionais..."><?php echo htmlspecialchars($produto['observacoes'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body" style="display: flex; gap: 12px; justify-content: flex-end;">
            <a href="produtos.php" class="btn btn-outline">Cancelar</a>
            <button type="submit" class="btn btn-primary">💾 Salvar Produto</button>
        </div>
    </div>
</form>

<script>
function calcularMargem() {
    const custo = parseFloat(document.querySelector('[name="preco_custo"]').value) || 0;
    const venda = parseFloat(document.querySelector('[name="preco_venda"]').value) || 0;

    if (custo > 0 && venda > 0) {
        const margem = ((venda - custo) / custo * 100).toFixed(2);
        const margemDiv = document.getElementById('margemLucro');
        const margemValor = document.getElementById('margemValor');

        margemDiv.style.display = 'block';
        margemValor.textContent = margem + '%';

        if (margem < 10) {
            margemDiv.style.background = '#fee2e2';
            margemDiv.style.borderColor = '#ef4444';
            margemValor.style.color = '#dc2626';
        } else if (margem < 30) {
            margemDiv.style.background = '#fef3c7';
            margemDiv.style.borderColor = '#f59e0b';
            margemValor.style.color = '#d97706';
        } else {
            margemDiv.style.background = '#d1fae5';
            margemDiv.style.borderColor = '#10b981';
            margemValor.style.color = '#059669';
        }
    }
}

document.addEventListener('DOMContentLoaded', calcularMargem);
</script>

<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

