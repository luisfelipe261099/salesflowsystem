<?php
/**
 * Orçamentos
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Orçamentos';
require_once __DIR__ . '/includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];
$usuario_id = $_SESSION['usuario_id'];

// Processar ações
$acao = $_GET['acao'] ?? 'listar';
$mensagem = '';
$erro = '';

// Deletar orçamento
if ($acao === 'deletar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $stmt = $db->prepare("DELETE FROM orcamentos WHERE id = :id AND empresa_id = :empresa_id");
        $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
        
        logAtividade($empresa_id, $usuario_id, 'deletar', 'orcamentos', "Orçamento #$id deletado");
        
        $mensagem = 'Orçamento deletado com sucesso!';
        $acao = 'listar';
    } catch(PDOException $e) {
        $erro = 'Erro ao deletar orçamento: ' . $e->getMessage();
    }
}

// Gerar PDF
if ($acao === 'gerar_pdf' && isset($_GET['id'])) {
    require_once __DIR__ . '/classes/OrcamentoPDF.php';
    
    $id = (int)$_GET['id'];
    $pdf = new OrcamentoPDF();
    $resultado = $pdf->gerarPDF($id);
    
    if ($resultado['success']) {
        $mensagem = 'PDF gerado com sucesso!';
        header('Location: ' . $resultado['url']);
        exit;
    } else {
        $erro = $resultado['error'];
    }
}

// Listar orçamentos
if ($acao === 'listar') {
    $filtro_status = $_GET['status'] ?? '';
    $busca = $_GET['busca'] ?? '';
    
    $sql = "SELECT o.*, c.nome as cliente_nome, u.nome as vendedor_nome
            FROM orcamentos o
            INNER JOIN clientes c ON o.cliente_id = c.id
            INNER JOIN usuarios u ON o.usuario_id = u.id
            WHERE o.empresa_id = :empresa_id";
    
    $params = [':empresa_id' => $empresa_id];
    
    if ($filtro_status) {
        $sql .= " AND o.status = :status";
        $params[':status'] = $filtro_status;
    }
    
    if ($busca) {
        $sql .= " AND (o.numero LIKE :busca OR c.nome LIKE :busca)";
        $params[':busca'] = "%$busca%";
    }
    
    $sql .= " ORDER BY o.created_at DESC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $orcamentos = $stmt->fetchAll();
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
        <h1 class="page-title">Orçamentos</h1>
        <p class="page-subtitle">Gerencie seus orçamentos</p>
    </div>
    <div class="page-actions">
        <a href="orcamentos.php?acao=novo" class="btn btn-primary">
            <span class="icon">➕</span>
            Novo Orçamento
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" action="" class="filters-form">
            <div class="filters-grid">
                <div class="form-group">
                    <input type="search" name="busca" placeholder="Buscar por número ou cliente..." 
                           class="form-input" value="<?php echo htmlspecialchars($busca); ?>">
                </div>
                
                <div class="form-group">
                    <select name="status" class="form-input">
                        <option value="">Todos os status</option>
                        <option value="pendente" <?php echo $filtro_status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="aprovado" <?php echo $filtro_status === 'aprovado' ? 'selected' : ''; ?>>Aprovado</option>
                        <option value="convertido" <?php echo $filtro_status === 'convertido' ? 'selected' : ''; ?>>Convertido</option>
                        <option value="rejeitado" <?php echo $filtro_status === 'rejeitado' ? 'selected' : ''; ?>>Rejeitado</option>
                        <option value="expirado" <?php echo $filtro_status === 'expirado' ? 'selected' : ''; ?>>Expirado</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-secondary">Filtrar</button>
                    <a href="orcamentos.php" class="btn btn-outline">Limpar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Lista de Orçamentos -->
<div class="card">
    <div class="card-body">
        <?php if (empty($orcamentos)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📋</div>
                <div class="empty-state-title">Nenhum orçamento encontrado</div>
                <div class="empty-state-description">
                    <?php if ($busca || $filtro_status): ?>
                        Tente ajustar os filtros de busca
                    <?php else: ?>
                        Crie seu primeiro orçamento para começar
                    <?php endif; ?>
                </div>
                <a href="orcamentos.php?acao=novo" class="btn btn-primary">Criar Orçamento</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Cliente</th>
                            <th>Vendedor</th>
                            <th>Emissão</th>
                            <th>Validade</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>PDF</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orcamentos as $orc): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($orc['numero']); ?></strong></td>
                            <td><?php echo htmlspecialchars($orc['cliente_nome']); ?></td>
                            <td><?php echo htmlspecialchars($orc['vendedor_nome']); ?></td>
                            <td><?php echo formatarData($orc['data_emissao']); ?></td>
                            <td><?php echo formatarData($orc['data_validade']); ?></td>
                            <td><strong><?php echo formatarMoeda($orc['total']); ?></strong></td>
                            <td>
                                <?php
                                $status_classes = [
                                    'pendente' => 'badge-warning',
                                    'aprovado' => 'badge-success',
                                    'rejeitado' => 'badge-danger',
                                    'convertido' => 'badge-primary',
                                    'expirado' => 'badge-secondary'
                                ];
                                $status_labels = [
                                    'pendente' => 'Pendente',
                                    'aprovado' => 'Aprovado',
                                    'rejeitado' => 'Rejeitado',
                                    'convertido' => 'Convertido',
                                    'expirado' => 'Expirado'
                                ];
                                $class = $status_classes[$orc['status']] ?? 'badge-secondary';
                                $label = $status_labels[$orc['status']] ?? $orc['status'];
                                ?>
                                <span class="badge <?php echo $class; ?>"><?php echo $label; ?></span>
                            </td>
                            <td>
                                <?php if ($orc['pdf_gerado']): ?>
                                    <a href="pdfs/<?php echo htmlspecialchars($orc['pdf_url']); ?>" 
                                       target="_blank" class="btn btn-sm btn-success">
                                        📄 Ver PDF
                                    </a>
                                <?php else: ?>
                                    <a href="orcamentos.php?acao=gerar_pdf&id=<?php echo $orc['id']; ?>" 
                                       class="btn btn-sm btn-secondary">
                                        Gerar PDF
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <a href="orcamentos.php?acao=editar&id=<?php echo $orc['id']; ?>" 
                                       class="btn btn-sm btn-outline" title="Editar">
                                        ✏️
                                    </a>
                                    <a href="orcamentos.php?acao=deletar&id=<?php echo $orc['id']; ?>" 
                                       class="btn btn-sm btn-danger" title="Deletar"
                                       onclick="return confirm('Tem certeza que deseja deletar este orçamento?')">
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

<?php
// Buscar clientes
$stmt = $db->prepare("SELECT id, nome, razao_social FROM clientes WHERE empresa_id = :empresa_id AND ativo = TRUE ORDER BY nome");
$stmt->execute([':empresa_id' => $empresa_id]);
$clientes = $stmt->fetchAll();

// Buscar produtos
$stmt = $db->prepare("SELECT id, codigo, nome, preco_venda FROM produtos WHERE empresa_id = :empresa_id AND ativo = TRUE ORDER BY nome");
$stmt->execute([':empresa_id' => $empresa_id]);
$produtos = $stmt->fetchAll();

// Se for edição, buscar dados do orçamento
$orcamento = null;
if ($acao === 'editar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM orcamentos WHERE id = :id AND empresa_id = :empresa_id");
    $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
    $orcamento = $stmt->fetch();
    
    if (!$orcamento) {
        header('Location: orcamentos.php');
        exit;
    }
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        
        $cliente_id = (int)$_POST['cliente_id'];
        $data_emissao = $_POST['data_emissao'];
        $data_validade = $_POST['data_validade'];
        $observacoes = $_POST['observacoes'] ?? '';
        $condicoes_pagamento = $_POST['condicoes_pagamento'] ?? '';
        $prazo_entrega = $_POST['prazo_entrega'] ?? '';
        
        // Calcular totais
        $subtotal = 0;
        $itens = json_decode($_POST['itens_json'], true);
        
        foreach ($itens as $item) {
            $subtotal += $item['subtotal'];
        }
        
        $desconto = (float)($_POST['desconto'] ?? 0);
        $total = $subtotal - $desconto;
        
        if ($acao === 'novo') {
            // Gerar número do orçamento
            $stmt = $db->prepare("SELECT COUNT(*) FROM orcamentos WHERE empresa_id = :empresa_id");
            $stmt->execute([':empresa_id' => $empresa_id]);
            $count = $stmt->fetchColumn();
            $numero = 'ORC-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);
            
            // Inserir orçamento
            $sql = "INSERT INTO orcamentos (empresa_id, usuario_id, cliente_id, numero, data_emissao, data_validade, 
                    subtotal, desconto, total, observacoes, condicoes_pagamento, prazo_entrega)
                    VALUES (:empresa_id, :usuario_id, :cliente_id, :numero, :data_emissao, :data_validade,
                    :subtotal, :desconto, :total, :observacoes, :condicoes_pagamento, :prazo_entrega)";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':empresa_id' => $empresa_id,
                ':usuario_id' => $usuario_id,
                ':cliente_id' => $cliente_id,
                ':numero' => $numero,
                ':data_emissao' => $data_emissao,
                ':data_validade' => $data_validade,
                ':subtotal' => $subtotal,
                ':desconto' => $desconto,
                ':total' => $total,
                ':observacoes' => $observacoes,
                ':condicoes_pagamento' => $condicoes_pagamento,
                ':prazo_entrega' => $prazo_entrega
            ]);
            
            $orcamento_id = $db->lastInsertId();
            
            logAtividade($empresa_id, $usuario_id, 'criar', 'orcamentos', "Orçamento $numero criado");
        } else {
            // Atualizar orçamento
            $orcamento_id = $orcamento['id'];
            
            $sql = "UPDATE orcamentos SET cliente_id = :cliente_id, data_emissao = :data_emissao, 
                    data_validade = :data_validade, subtotal = :subtotal, desconto = :desconto, total = :total,
                    observacoes = :observacoes, condicoes_pagamento = :condicoes_pagamento, prazo_entrega = :prazo_entrega
                    WHERE id = :id AND empresa_id = :empresa_id";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':cliente_id' => $cliente_id,
                ':data_emissao' => $data_emissao,
                ':data_validade' => $data_validade,
                ':subtotal' => $subtotal,
                ':desconto' => $desconto,
                ':total' => $total,
                ':observacoes' => $observacoes,
                ':condicoes_pagamento' => $condicoes_pagamento,
                ':prazo_entrega' => $prazo_entrega,
                ':id' => $orcamento_id,
                ':empresa_id' => $empresa_id
            ]);
            
            // Deletar itens antigos
            $stmt = $db->prepare("DELETE FROM orcamento_itens WHERE orcamento_id = :id");
            $stmt->execute([':id' => $orcamento_id]);
            
            logAtividade($empresa_id, $usuario_id, 'editar', 'orcamentos', "Orçamento #{$orcamento['numero']} editado");
        }
        
        // Inserir itens
        $sql = "INSERT INTO orcamento_itens (orcamento_id, produto_id, descricao, quantidade, preco_unitario, desconto, subtotal, ordem)
                VALUES (:orcamento_id, :produto_id, :descricao, :quantidade, :preco_unitario, :desconto, :subtotal, :ordem)";
        
        $stmt = $db->prepare($sql);
        
        foreach ($itens as $index => $item) {
            $stmt->execute([
                ':orcamento_id' => $orcamento_id,
                ':produto_id' => $item['produto_id'],
                ':descricao' => $item['descricao'],
                ':quantidade' => $item['quantidade'],
                ':preco_unitario' => $item['preco_unitario'],
                ':desconto' => $item['desconto'],
                ':subtotal' => $item['subtotal'],
                ':ordem' => $index
            ]);
        }
        
        $db->commit();
        
        header('Location: orcamentos.php?mensagem=sucesso');
        exit;
        
    } catch(PDOException $e) {
        $db->rollBack();
        $erro = 'Erro ao salvar orçamento: ' . $e->getMessage();
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?php echo $acao === 'novo' ? 'Novo Orçamento' : 'Editar Orçamento'; ?></h1>
        <p class="page-subtitle">Preencha os dados do orçamento</p>
    </div>
</div>

<form method="POST" action="" id="formOrcamento">
    <div class="form-grid">
        <div class="form-col-2">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Dados do Orçamento</h3>
                </div>
                <div class="card-body">
                    <div class="form-group">
                        <label class="form-label">Cliente *</label>
                        <select name="cliente_id" class="form-input" required>
                            <option value="">Selecione um cliente</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?php echo $cliente['id']; ?>"
                                    <?php echo ($orcamento && $orcamento['cliente_id'] == $cliente['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cliente['razao_social'] ?? $cliente['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Data de Emissão *</label>
                            <input type="date" name="data_emissao" class="form-input" required
                                   value="<?php echo $orcamento['data_emissao'] ?? date('Y-m-d'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Data de Validade *</label>
                            <input type="date" name="data_validade" class="form-input" required
                                   value="<?php echo $orcamento['data_validade'] ?? date('Y-m-d', strtotime('+30 days')); ?>">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Condições de Pagamento</label>
                        <textarea name="condicoes_pagamento" class="form-input" rows="3"><?php echo htmlspecialchars($orcamento['condicoes_pagamento'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Prazo de Entrega</label>
                        <input type="text" name="prazo_entrega" class="form-input" 
                               value="<?php echo htmlspecialchars($orcamento['prazo_entrega'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Observações</label>
                        <textarea name="observacoes" class="form-input" rows="4"><?php echo htmlspecialchars($orcamento['observacoes'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="form-col-2">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Itens do Orçamento</h3>
                </div>
                <div class="card-body">
                    <div id="itensContainer"></div>
                    
                    <button type="button" class="btn btn-secondary" onclick="adicionarItem()">
                        ➕ Adicionar Item
                    </button>
                    
                    <div style="margin-top: 24px; padding-top: 24px; border-top: 2px solid var(--color-border);">
                        <div class="totais-grid">
                            <div class="total-row">
                                <span>Subtotal:</span>
                                <strong id="subtotalDisplay">R$ 0,00</strong>
                            </div>
                            <div class="total-row">
                                <span>Desconto:</span>
                                <input type="number" name="desconto" id="desconto" class="form-input" 
                                       value="0" step="0.01" min="0" onchange="calcularTotais()" 
                                       style="max-width: 150px; text-align: right;">
                            </div>
                            <div class="total-row" style="font-size: 20px; color: var(--color-primary);">
                                <span>Total:</span>
                                <strong id="totalDisplay">R$ 0,00</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <input type="hidden" name="itens_json" id="itensJson">
    
    <div class="form-actions">
        <button type="submit" class="btn btn-primary">Salvar Orçamento</button>
        <a href="orcamentos.php" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<script>
const produtos = <?php echo json_encode($produtos); ?>;
let itens = [];

function adicionarItem() {
    const item = {
        id: Date.now(),
        produto_id: '',
        descricao: '',
        quantidade: 1,
        preco_unitario: 0,
        desconto: 0,
        subtotal: 0
    };
    
    itens.push(item);
    renderizarItens();
}

function removerItem(id) {
    itens = itens.filter(item => item.id !== id);
    renderizarItens();
}

function atualizarItem(id, campo, valor) {
    const item = itens.find(i => i.id === id);
    if (!item) return;
    
    item[campo] = valor;
    
    if (campo === 'produto_id') {
        const produto = produtos.find(p => p.id == valor);
        if (produto) {
            item.descricao = produto.nome;
            item.preco_unitario = parseFloat(produto.preco_venda);
        }
    }
    
    item.subtotal = (item.quantidade * item.preco_unitario) - item.desconto;
    
    renderizarItens();
}

function renderizarItens() {
    const container = document.getElementById('itensContainer');
    
    container.innerHTML = itens.map(item => `
        <div class="item-row" style="margin-bottom: 16px; padding: 16px; background: var(--color-background); border-radius: var(--radius-lg);">
            <div class="form-row">
                <div class="form-group" style="flex: 2;">
                    <label class="form-label">Produto</label>
                    <select class="form-input" onchange="atualizarItem(${item.id}, 'produto_id', this.value)">
                        <option value="">Selecione...</option>
                        ${produtos.map(p => `
                            <option value="${p.id}" ${p.id == item.produto_id ? 'selected' : ''}>
                                ${p.codigo} - ${p.nome}
                            </option>
                        `).join('')}
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Qtd</label>
                    <input type="number" class="form-input" value="${item.quantidade}" min="0.001" step="0.001"
                           onchange="atualizarItem(${item.id}, 'quantidade', parseFloat(this.value))">
                </div>
                <div class="form-group">
                    <label class="form-label">Preço Unit.</label>
                    <input type="number" class="form-input" value="${item.preco_unitario}" min="0" step="0.01"
                           onchange="atualizarItem(${item.id}, 'preco_unitario', parseFloat(this.value))">
                </div>
                <div class="form-group">
                    <label class="form-label">Desconto</label>
                    <input type="number" class="form-input" value="${item.desconto}" min="0" step="0.01"
                           onchange="atualizarItem(${item.id}, 'desconto', parseFloat(this.value))">
                </div>
                <div class="form-group">
                    <label class="form-label">Subtotal</label>
                    <input type="text" class="form-input" value="R$ ${item.subtotal.toFixed(2)}" readonly>
                </div>
                <div class="form-group" style="display: flex; align-items: flex-end;">
                    <button type="button" class="btn btn-danger btn-sm" onclick="removerItem(${item.id})">🗑️</button>
                </div>
            </div>
        </div>
    `).join('');
    
    calcularTotais();
}

function calcularTotais() {
    const subtotal = itens.reduce((sum, item) => sum + item.subtotal, 0);
    const desconto = parseFloat(document.getElementById('desconto').value) || 0;
    const total = subtotal - desconto;
    
    document.getElementById('subtotalDisplay').textContent = 'R$ ' + subtotal.toFixed(2).replace('.', ',');
    document.getElementById('totalDisplay').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
    document.getElementById('itensJson').value = JSON.stringify(itens);
}

// Adicionar primeiro item automaticamente
adicionarItem();
</script>

<?php endif; ?>

<style>
.filters-grid {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: var(--spacing-4);
}

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--spacing-6);
    margin-bottom: var(--spacing-6);
}

.form-col-2 {
    grid-column: span 1;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: var(--spacing-4);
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

.form-actions {
    display: flex;
    gap: var(--spacing-3);
    justify-content: flex-end;
}

.totais-grid {
    display: flex;
    flex-direction: column;
    gap: var(--spacing-3);
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.action-buttons {
    display: flex;
    gap: var(--spacing-2);
}

.alert {
    padding: var(--spacing-4);
    border-radius: var(--radius-lg);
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

@media (max-width: 1024px) {
    .filters-grid,
    .form-grid {
        grid-template-columns: 1fr;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

