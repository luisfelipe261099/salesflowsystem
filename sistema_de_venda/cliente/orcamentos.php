<?php
/**
 * Orçamentos
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../config/database.php';

verificarLogin();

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
    require_once __DIR__ . '/../classes/OrcamentoPDF.php';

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

// Converter orçamento em venda
if ($acao === 'converter_venda' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];

    try {
        $db->beginTransaction();

        // Buscar dados do orçamento
        $stmt = $db->prepare("SELECT * FROM orcamentos WHERE id = :id AND empresa_id = :empresa_id");
        $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
        $orcamento = $stmt->fetch();

        if (!$orcamento) {
            throw new Exception('Orçamento não encontrado');
        }

        if ($orcamento['status'] === 'convertido') {
            throw new Exception('Este orçamento já foi convertido em venda');
        }

        // Buscar itens do orçamento
        $stmt = $db->prepare("SELECT * FROM orcamento_itens WHERE orcamento_id = :orcamento_id ORDER BY id");
        $stmt->execute([':orcamento_id' => $id]);
        $itens = $stmt->fetchAll();

        if (empty($itens)) {
            throw new Exception('Orçamento sem itens');
        }

        // Gerar número da venda
        $stmt = $db->prepare("SELECT COUNT(*) FROM vendas WHERE empresa_id = :empresa_id");
        $stmt->execute([':empresa_id' => $empresa_id]);
        $count = $stmt->fetchColumn();
        $numero_venda = 'VND-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);

        // Criar venda
        $sql = "INSERT INTO vendas (empresa_id, usuario_id, cliente_id, orcamento_id, numero, data_venda,
                subtotal, desconto, total, forma_pagamento, parcelas, status, observacoes)
                VALUES (:empresa_id, :usuario_id, :cliente_id, :orcamento_id, :numero, :data_venda,
                :subtotal, :desconto, :total, :forma_pagamento, :parcelas, :status, :observacoes)";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':usuario_id' => $usuario_id,
            ':cliente_id' => $orcamento['cliente_id'],
            ':orcamento_id' => $id,
            ':numero' => $numero_venda,
            ':data_venda' => date('Y-m-d'),
            ':subtotal' => $orcamento['subtotal'],
            ':desconto' => $orcamento['desconto'],
            ':total' => $orcamento['total'],
            ':forma_pagamento' => 'dinheiro', // Padrão, pode ser alterado depois
            ':parcelas' => 1,
            ':status' => 'pendente',
            ':observacoes' => $orcamento['observacoes']
        ]);

        $venda_id = $db->lastInsertId();

        // Copiar itens do orçamento para a venda
        $sql_item = "INSERT INTO venda_itens (venda_id, produto_id, descricao, quantidade,
                     preco_unitario, desconto, subtotal)
                     VALUES (:venda_id, :produto_id, :descricao, :quantidade,
                     :preco_unitario, :desconto, :subtotal)";
        $stmt_item = $db->prepare($sql_item);

        foreach ($itens as $item) {
            $stmt_item->execute([
                ':venda_id' => $venda_id,
                ':produto_id' => $item['produto_id'],
                ':descricao' => $item['descricao'],
                ':quantidade' => $item['quantidade'],
                ':preco_unitario' => $item['preco_unitario'],
                ':desconto' => $item['desconto'],
                ':subtotal' => $item['subtotal']
            ]);

            // Atualizar estoque
            $stmt_estoque = $db->prepare("UPDATE produtos SET estoque_atual = estoque_atual - :quantidade
                                          WHERE id = :produto_id AND empresa_id = :empresa_id");
            $stmt_estoque->execute([
                ':quantidade' => $item['quantidade'],
                ':produto_id' => $item['produto_id'],
                ':empresa_id' => $empresa_id
            ]);
        }

        // Atualizar status do orçamento
        $stmt = $db->prepare("UPDATE orcamentos SET status = 'convertido', convertido_venda_id = :venda_id,
                             data_conversao = NOW() WHERE id = :id");
        $stmt->execute([':venda_id' => $venda_id, ':id' => $id]);

        $db->commit();

        $_SESSION['mensagem_sucesso'] = "Orçamento convertido em venda #$numero_venda com sucesso!";
        header('Location: vendas.php?acao=editar&id=' . $venda_id);
        exit;

    } catch (Exception $e) {
        $db->rollBack();
        $erro = 'Erro ao converter orçamento: ' . $e->getMessage();
        $acao = 'listar';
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

    // Incluir header para listagem
    $page_title = 'Orçamentos';
    require_once __DIR__ . '/../includes/header.php';
}

// Para ações novo/editar, incluir header depois de processar formulário
if ($acao === 'novo' || $acao === 'editar') {
    // O header será incluído mais abaixo, depois do processamento do formulário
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
                
                <div class="form-group" style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-secondary" style="flex: 1;">🔍 Filtrar</button>
                    <a href="orcamentos.php" class="btn btn-outline" style="flex: 1;">✖️ Limpar</a>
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
                            <td data-label="Número"><strong><?php echo htmlspecialchars($orc['numero']); ?></strong></td>
                            <td data-label="Cliente"><?php echo htmlspecialchars($orc['cliente_nome']); ?></td>
                            <td data-label="Vendedor"><?php echo htmlspecialchars($orc['vendedor_nome']); ?></td>
                            <td data-label="Emissão"><?php echo formatarData($orc['data_emissao']); ?></td>
                            <td data-label="Validade"><?php echo formatarData($orc['data_validade']); ?></td>
                            <td data-label="Valor"><strong><?php echo formatarMoeda($orc['total']); ?></strong></td>
                            <td data-label="Status">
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
                            <td data-label="PDF">
                                <?php if ($orc['pdf_gerado']): ?>
                                    <a href="<?php echo APP_URL; ?>pdfs/<?php echo htmlspecialchars($orc['pdf_url']); ?>"
                                       target="_blank" class="btn btn-sm btn-success">
                                        📄 Ver PDF
                                    </a>
                                <?php else: ?>
                                    <a href="orcamentos.php?acao=gerar_pdf&id=<?php echo $orc['id']; ?>"
                                       class="btn btn-sm btn-secondary">
                                        📄 Gerar
                                    </a>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-buttons" style="display: flex; gap: 4px; flex-wrap: wrap;">
                                    <?php if ($orc['status'] !== 'convertido'): ?>
                                        <a href="orcamentos.php?acao=converter_venda&id=<?php echo $orc['id']; ?>"
                                           class="btn btn-sm btn-success" title="Converter em Venda"
                                           onclick="return confirm('Deseja converter este orçamento em venda?')">
                                            🛒 Venda
                                        </a>
                                    <?php endif; ?>

                                    <a href="orcamentos.php?acao=editar&id=<?php echo $orc['id']; ?>"
                                       class="btn btn-sm btn-outline" title="Editar">
                                        ✏️ Editar
                                    </a>

                                    <?php if ($orc['status'] !== 'convertido'): ?>
                                        <a href="orcamentos.php?acao=deletar&id=<?php echo $orc['id']; ?>"
                                           class="btn btn-sm btn-danger" title="Deletar"
                                           onclick="return confirm('Tem certeza que deseja deletar este orçamento?')">
                                            🗑️ Deletar
                                        </a>
                                    <?php endif; ?>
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

<?php
require_once __DIR__ . '/../includes/footer.php';
endif; // fim do if listar
?>

<?php if ($acao === 'novo' || $acao === 'editar'): ?>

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
$itens_orcamento = [];
if ($acao === 'editar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM orcamentos WHERE id = :id AND empresa_id = :empresa_id");
    $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
    $orcamento = $stmt->fetch();

    if (!$orcamento) {
        header('Location: orcamentos.php');
        exit;
    }

    // Buscar itens do orçamento
    $stmt = $db->prepare("SELECT oi.*, p.codigo, p.nome as produto_nome
                          FROM orcamento_itens oi
                          INNER JOIN produtos p ON oi.produto_id = p.id
                          WHERE oi.orcamento_id = :orcamento_id
                          ORDER BY oi.id");
    $stmt->execute([':orcamento_id' => $id]);
    $itens_orcamento = $stmt->fetchAll();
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

// Incluir header DEPOIS de todos os redirects
$page_title = 'Orçamentos';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?php echo $acao === 'novo' ? 'Novo Orçamento' : 'Editar Orçamento'; ?></h1>
        <p class="page-subtitle">Preencha os dados do orçamento</p>
    </div>
</div>

<form method="POST" action="" id="formOrcamento">
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">Dados do Orçamento</h3>
        </div>
        <div class="card-body">
            <div class="form-group" style="position: relative;">
                <label class="form-label">🔍 Cliente * (digite para buscar)</label>
                        <input
                            type="text"
                            id="cliente-search"
                            class="form-input"
                            placeholder="Digite o nome do cliente..."
                            autocomplete="off"
                            value="<?php
                                if ($orcamento) {
                                    $clienteSelecionado = array_filter($clientes, fn($c) => $c['id'] == $orcamento['cliente_id']);
                                    if ($clienteSelecionado) {
                                        $c = reset($clienteSelecionado);
                                        echo htmlspecialchars($c['razao_social'] ?? $c['nome']);
                                    }
                                }
                            ?>"
                            oninput="filtrarClientes(this.value)"
                            onfocus="mostrarSugestoesClientes()"
                            required
                        >
                <input type="hidden" name="cliente_id" id="cliente_id" value="<?php echo $orcamento['cliente_id'] ?? ''; ?>" required>
                <div id="clientes-sugestoes" class="autocomplete-sugestoes" style="display: none;"></div>
            </div>

            <div class="grid grid-cols-2 gap-4">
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

    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">Itens do Orçamento</h3>
        </div>
        <div class="card-body">
            <div id="itensContainer"></div>

            <button type="button" class="btn btn-secondary" onclick="adicionarItem()" style="width: 100%; padding: 16px; font-size: 16px; font-weight: 600; margin-top: 16px;">
                ➕ Adicionar Produto
            </button>

            <div style="margin-top: 24px; padding-top: 24px; border-top: 2px solid var(--color-border);">
                <div style="display: flex; flex-direction: column; gap: 16px;">
                    <div class="total-row">
                        <span style="font-size: 16px;">Subtotal:</span>
                        <strong id="subtotalDisplay" style="font-size: 16px;">R$ 0,00</strong>
                    </div>
                    <div class="total-row">
                        <span style="font-size: 16px;">Desconto:</span>
                        <input type="number" name="desconto" id="desconto" class="form-input"
                               value="<?php echo $orcamento['desconto'] ?? 0; ?>" step="0.01" min="0" onchange="calcularTotais()"
                               style="max-width: 150px; text-align: right;">
                    </div>
                    <div class="total-row" style="font-size: 24px; color: var(--color-primary); padding-top: 16px; border-top: 2px solid var(--color-border);">
                        <span style="font-weight: 600;">Total:</span>
                        <strong id="totalDisplay">R$ 0,00</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <input type="hidden" name="itens_json" id="itensJson">

    <div class="card">
        <div class="card-body" style="display: flex; gap: 12px; justify-content: flex-end;">
            <a href="orcamentos.php" class="btn btn-outline">Cancelar</a>
            <button type="submit" class="btn btn-primary">💾 Salvar Orçamento</button>
        </div>
    </div>
</form>

<script>
const produtos = <?php echo json_encode($produtos); ?>;
const clientes = <?php echo json_encode($clientes); ?>;

// Carregar itens existentes se for edição
let itens = [];
<?php if ($acao === 'editar' && !empty($itens_orcamento)): ?>
let itemIdCounter = 1;
<?php foreach ($itens_orcamento as $item): ?>
itens.push({
    id: itemIdCounter++,
    produto_id: <?php echo $item['produto_id']; ?>,
    quantidade: <?php echo $item['quantidade']; ?>,
    preco_unitario: <?php echo $item['preco_unitario']; ?>,
    desconto: <?php echo $item['desconto']; ?>,
    subtotal: <?php echo $item['subtotal']; ?>
});
<?php endforeach; ?>
<?php endif; ?>

// ============================================
// AUTOCOMPLETE DE CLIENTES
// ============================================
function filtrarClientes(busca) {
    const sugestoesDiv = document.getElementById('clientes-sugestoes');

    if (!busca || busca.length < 2) {
        sugestoesDiv.style.display = 'none';
        return;
    }

    const buscaLower = busca.toLowerCase();
    const clientesFiltrados = clientes.filter(c => {
        const nome = (c.razao_social || c.nome || '').toLowerCase();
        return nome.includes(buscaLower);
    }).slice(0, 10);

    if (clientesFiltrados.length === 0) {
        sugestoesDiv.innerHTML = '<div style="padding: 12px; color: #999;">Nenhum cliente encontrado</div>';
        sugestoesDiv.style.display = 'block';
        return;
    }

    sugestoesDiv.innerHTML = clientesFiltrados.map(c => `
        <div class="autocomplete-item" onclick="selecionarCliente(${c.id}, '${(c.razao_social || c.nome).replace(/'/g, "\\'")}')">
            <div style="font-weight: 600; color: var(--color-primary);">${c.razao_social || c.nome}</div>
            ${c.email ? `<div style="font-size: 13px; color: #666;">📧 ${c.email}</div>` : ''}
        </div>
    `).join('');

    sugestoesDiv.style.display = 'block';
}

function mostrarSugestoesClientes() {
    const input = document.getElementById('cliente-search');
    if (input.value.length >= 2) {
        filtrarClientes(input.value);
    }
}

function selecionarCliente(clienteId, clienteNome) {
    document.getElementById('cliente-search').value = clienteNome;
    document.getElementById('cliente_id').value = clienteId;
    document.getElementById('clientes-sugestoes').style.display = 'none';
}

// ============================================
// ITENS DO ORÇAMENTO
// ============================================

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

    container.innerHTML = itens.map((item, index) => {
        const produtoSelecionado = produtos.find(p => p.id == item.produto_id);
        const produtoNome = produtoSelecionado ? `${produtoSelecionado.codigo} - ${produtoSelecionado.nome}` : '';

        return `
        <div class="item-row">
            <div style="display: grid; grid-template-columns: 2fr 0.8fr 1fr 1fr 1fr 60px; gap: 12px; align-items: flex-end;">
                <div class="form-group" style="position: relative; margin-bottom: 0;">
                    <label class="form-label">🔍 Produto</label>
                    <input
                        type="text"
                        class="form-input"
                        id="produto-input-${item.id}"
                        value="${produtoNome}"
                        placeholder="Digite código ou nome..."
                        autocomplete="off"
                        oninput="filtrarProdutos(${item.id}, this.value)"
                        onfocus="mostrarSugestoes(${item.id})"
                    >
                    <div id="sugestoes-${item.id}" class="autocomplete-sugestoes" style="display: none;"></div>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Qtd</label>
                    <input type="number" class="form-input" value="${item.quantidade}" min="0.001" step="0.001"
                           onchange="atualizarItem(${item.id}, 'quantidade', parseFloat(this.value))">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Preço Unit.</label>
                    <input type="number" class="form-input" value="${item.preco_unitario}" min="0" step="0.01"
                           onchange="atualizarItem(${item.id}, 'preco_unitario', parseFloat(this.value))">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Desconto</label>
                    <input type="number" class="form-input" value="${item.desconto}" min="0" step="0.01"
                           onchange="atualizarItem(${item.id}, 'desconto', parseFloat(this.value))">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Subtotal</label>
                    <input type="text" class="form-input" value="R$ ${item.subtotal.toFixed(2).replace('.', ',')}" readonly style="background: #f5f5f5; font-weight: bold;">
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label" style="opacity: 0;">X</label>
                    <button type="button" class="btn btn-danger" onclick="removerItem(${item.id})" style="width: 100%; height: 44px; padding: 0;">🗑️</button>
                </div>
            </div>
        </div>
        `;
    }).join('');

    calcularTotais();
}

function filtrarProdutos(itemId, busca) {
    const sugestoesDiv = document.getElementById(`sugestoes-${itemId}`);

    if (!busca || busca.length < 2) {
        sugestoesDiv.style.display = 'none';
        return;
    }

    const buscaLower = busca.toLowerCase();
    const produtosFiltrados = produtos.filter(p =>
        p.codigo.toLowerCase().includes(buscaLower) ||
        p.nome.toLowerCase().includes(buscaLower)
    ).slice(0, 10); // Limitar a 10 resultados

    if (produtosFiltrados.length === 0) {
        sugestoesDiv.innerHTML = '<div style="padding: 12px; color: #999;">Nenhum produto encontrado</div>';
        sugestoesDiv.style.display = 'block';
        return;
    }

    sugestoesDiv.innerHTML = produtosFiltrados.map(p => `
        <div class="autocomplete-item" onclick="selecionarProduto(${itemId}, ${p.id}, '${p.codigo} - ${p.nome}', ${p.preco_venda})">
            <div style="font-weight: 600; color: var(--color-primary);">${p.codigo}</div>
            <div style="font-size: 14px; color: #666;">${p.nome}</div>
            <div style="font-size: 13px; color: var(--color-success); font-weight: 600;">R$ ${p.preco_venda.toFixed(2).replace('.', ',')}</div>
        </div>
    `).join('');

    sugestoesDiv.style.display = 'block';
}

function mostrarSugestoes(itemId) {
    const input = document.getElementById(`produto-input-${itemId}`);
    if (input.value.length >= 2) {
        filtrarProdutos(itemId, input.value);
    }
}

function selecionarProduto(itemId, produtoId, produtoNome, preco) {
    const item = itens.find(i => i.id === itemId);
    if (item) {
        item.produto_id = produtoId;
        item.preco_unitario = preco;
        item.subtotal = (item.quantidade * item.preco_unitario) - item.desconto;
    }

    document.getElementById(`produto-input-${itemId}`).value = produtoNome;
    document.getElementById(`sugestoes-${itemId}`).style.display = 'none';

    renderizarItens();
}

// Fechar sugestões ao clicar fora
document.addEventListener('click', function(e) {
    if (!e.target.classList.contains('produto-autocomplete')) {
        document.querySelectorAll('.autocomplete-sugestoes').forEach(div => {
            div.style.display = 'none';
        });
    }
});

function calcularTotais() {
    const subtotal = itens.reduce((sum, item) => sum + item.subtotal, 0);
    const desconto = parseFloat(document.getElementById('desconto').value) || 0;
    const total = subtotal - desconto;

    document.getElementById('subtotalDisplay').textContent = 'R$ ' + subtotal.toFixed(2).replace('.', ',');
    document.getElementById('totalDisplay').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
    document.getElementById('itensJson').value = JSON.stringify(itens);
}

// Inicializar itens
<?php if ($acao === 'editar' && !empty($itens_orcamento)): ?>
// Se for edição e tiver itens, renderizar os itens carregados
renderizarItens();
<?php else: ?>
// Se for novo orçamento, adicionar primeiro item vazio
adicionarItem();
<?php endif; ?>
</script>

<?php endif; ?>

<style>
/* Autocomplete Styles */
.autocomplete-sugestoes {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 2px solid var(--color-primary);
    border-radius: var(--radius-lg);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    max-height: 400px;
    overflow-y: auto;
    z-index: 1000;
    margin-top: 4px;
}

.autocomplete-item {
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid var(--color-border);
    transition: var(--transition-base);
}

.autocomplete-item:last-child {
    border-bottom: none;
}

.autocomplete-item:hover {
    background: var(--color-background);
    transform: translateX(4px);
}

.item-row {
    margin-bottom: 16px;
    padding: 16px;
    background: var(--color-background);
    border-radius: var(--radius-lg);
    border: 2px solid var(--color-border);
}

.total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
}

/* Responsividade para itens do orçamento */
@media (max-width: 1024px) {
    .item-row > div {
        grid-template-columns: 1fr 1fr !important;
        gap: 12px !important;
    }

    .item-row .form-group:first-child {
        grid-column: span 2;
    }

    .item-row .form-group:last-child {
        grid-column: span 2;
    }
}

@media (max-width: 768px) {
    .item-row > div {
        grid-template-columns: 1fr !important;
    }

    .item-row .form-group:first-child,
    .item-row .form-group:last-child {
        grid-column: span 1;
    }

    .item-row .form-group:last-child button {
        width: 100%;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

