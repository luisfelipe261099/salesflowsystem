<?php
/**
 * Vendas - Gestão de Vendas
 */

$page_title = 'Vendas';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];
$usuario_id = $_SESSION['usuario_id'];

$acao = $_GET['acao'] ?? 'listar';
$mensagem = '';
$erro = '';

// Processar criação/edição de vendas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($acao, ['novo', 'editar'])) {
    try {
        $db->beginTransaction();

        // Validar dados básicos
        if (empty($_POST['cliente_id']) || empty($_POST['data_venda']) || empty($_POST['forma_pagamento'])) {
            throw new Exception('Preencha todos os campos obrigatórios');
        }

        if (empty($_POST['itens']) || !is_array($_POST['itens'])) {
            throw new Exception('Adicione pelo menos um produto à venda');
        }

        // Calcular totais
        $subtotal = 0;
        $itens = [];

        foreach ($_POST['itens'] as $item) {
            if (empty($item['produto_id']) || empty($item['quantidade']) || empty($item['preco_unitario'])) {
                continue;
            }

            $quantidade = (float)$item['quantidade'];
            $preco = (float)$item['preco_unitario'];
            $desconto = (float)($item['desconto'] ?? 0);
            $item_subtotal = ($quantidade * $preco) - $desconto;

            $subtotal += $item_subtotal;

            $itens[] = [
                'produto_id' => (int)$item['produto_id'],
                'descricao' => $item['descricao'],
                'quantidade' => $quantidade,
                'preco_unitario' => $preco,
                'desconto' => $desconto,
                'subtotal' => $item_subtotal
            ];
        }

        if (empty($itens)) {
            throw new Exception('Adicione pelo menos um produto válido à venda');
        }

        $desconto_geral = (float)($_POST['desconto'] ?? 0);
        $total = $subtotal - $desconto_geral;

        if ($total <= 0) {
            throw new Exception('O valor total da venda deve ser maior que zero');
        }

        if ($acao === 'novo') {
            // Gerar número da venda
            $stmt = $db->prepare("SELECT COUNT(*) FROM vendas WHERE empresa_id = :empresa_id");
            $stmt->execute([':empresa_id' => $empresa_id]);
            $count = $stmt->fetchColumn();
            $numero = 'VND-' . str_pad($count + 1, 6, '0', STR_PAD_LEFT);

            // Inserir venda
            $sql = "INSERT INTO vendas (empresa_id, usuario_id, cliente_id, numero, data_venda,
                    subtotal, desconto, total, forma_pagamento, parcelas, status, observacoes)
                    VALUES (:empresa_id, :usuario_id, :cliente_id, :numero, :data_venda,
                    :subtotal, :desconto, :total, :forma_pagamento, :parcelas, :status, :observacoes)";

            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':empresa_id' => $empresa_id,
                ':usuario_id' => $usuario_id,
                ':cliente_id' => (int)$_POST['cliente_id'],
                ':numero' => $numero,
                ':data_venda' => $_POST['data_venda'],
                ':subtotal' => $subtotal,
                ':desconto' => $desconto_geral,
                ':total' => $total,
                ':forma_pagamento' => $_POST['forma_pagamento'],
                ':parcelas' => (int)($_POST['parcelas'] ?? 1),
                ':status' => $_POST['status'] ?? 'pendente',
                ':observacoes' => $_POST['observacoes'] ?? null
            ]);

            $venda_id = $db->lastInsertId();

            // Inserir itens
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

            $db->commit();
            $_SESSION['mensagem_sucesso'] = 'Venda registrada com sucesso!';
            header('Location: vendas.php');
            exit;

        } else {
            // Editar venda existente
            $venda_id = (int)$_POST['id'];

            // Verificar se a venda pertence à empresa
            $stmt = $db->prepare("SELECT id FROM vendas WHERE id = :id AND empresa_id = :empresa_id");
            $stmt->execute([':id' => $venda_id, ':empresa_id' => $empresa_id]);
            if (!$stmt->fetch()) {
                throw new Exception('Venda não encontrada');
            }

            // Restaurar estoque dos itens antigos
            $stmt = $db->prepare("SELECT produto_id, quantidade FROM venda_itens WHERE venda_id = :venda_id");
            $stmt->execute([':venda_id' => $venda_id]);
            $itens_antigos = $stmt->fetchAll();

            foreach ($itens_antigos as $item_antigo) {
                $stmt_estoque = $db->prepare("UPDATE produtos SET estoque_atual = estoque_atual + :quantidade
                                              WHERE id = :produto_id AND empresa_id = :empresa_id");
                $stmt_estoque->execute([
                    ':quantidade' => $item_antigo['quantidade'],
                    ':produto_id' => $item_antigo['produto_id'],
                    ':empresa_id' => $empresa_id
                ]);
            }

            // Atualizar venda
            $sql = "UPDATE vendas SET cliente_id = :cliente_id, data_venda = :data_venda,
                    subtotal = :subtotal, desconto = :desconto, total = :total,
                    forma_pagamento = :forma_pagamento, parcelas = :parcelas,
                    status = :status, observacoes = :observacoes
                    WHERE id = :id AND empresa_id = :empresa_id";

            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':id' => $venda_id,
                ':empresa_id' => $empresa_id,
                ':cliente_id' => (int)$_POST['cliente_id'],
                ':data_venda' => $_POST['data_venda'],
                ':subtotal' => $subtotal,
                ':desconto' => $desconto_geral,
                ':total' => $total,
                ':forma_pagamento' => $_POST['forma_pagamento'],
                ':parcelas' => (int)($_POST['parcelas'] ?? 1),
                ':status' => $_POST['status'] ?? 'pendente',
                ':observacoes' => $_POST['observacoes'] ?? null
            ]);

            // Deletar itens antigos
            $stmt = $db->prepare("DELETE FROM venda_itens WHERE venda_id = :venda_id");
            $stmt->execute([':venda_id' => $venda_id]);

            // Inserir novos itens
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

            $db->commit();
            $_SESSION['mensagem_sucesso'] = 'Venda atualizada com sucesso!';
            header('Location: vendas.php');
            exit;
        }

    } catch (Exception $e) {
        $db->rollBack();
        $erro = $e->getMessage();
    }
}

// Carregar dados para edição
$venda = null;
$itens_venda = [];
if ($acao === 'editar' && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM vendas WHERE id = :id AND empresa_id = :empresa_id");
    $stmt->execute([':id' => (int)$_GET['id'], ':empresa_id' => $empresa_id]);
    $venda = $stmt->fetch();

    if ($venda) {
        // Buscar itens da venda
        $stmt = $db->prepare("SELECT vi.*, p.codigo, p.nome as produto_nome
                             FROM venda_itens vi
                             INNER JOIN produtos p ON vi.produto_id = p.id
                             WHERE vi.venda_id = :venda_id
                             ORDER BY vi.id");
        $stmt->execute([':venda_id' => $venda['id']]);
        $itens_venda = $stmt->fetchAll();
    }
}

// Buscar clientes para o autocomplete
$clientes = [];
if ($acao === 'novo' || $acao === 'editar') {
    $stmt = $db->prepare("SELECT id, nome, email, telefone FROM clientes
                          WHERE empresa_id = :empresa_id AND ativo = 1
                          ORDER BY nome LIMIT 100");
    $stmt->execute([':empresa_id' => $empresa_id]);
    $clientes = $stmt->fetchAll();
}

// Buscar produtos para o autocomplete
$produtos = [];
if ($acao === 'novo' || $acao === 'editar') {
    $stmt = $db->prepare("SELECT id, codigo, nome, preco_venda, estoque_atual, unidade_medida
                          FROM produtos
                          WHERE empresa_id = :empresa_id AND ativo = 1
                          ORDER BY nome LIMIT 200");
    $stmt->execute([':empresa_id' => $empresa_id]);
    $produtos = $stmt->fetchAll();
}

// Listar vendas
if ($acao === 'listar') {
    $busca = $_GET['busca'] ?? '';
    $filtro_status = $_GET['status'] ?? '';

    $sql = "SELECT v.*, c.nome as cliente_nome, u.nome as usuario_nome
            FROM vendas v
            INNER JOIN clientes c ON v.cliente_id = c.id
            INNER JOIN usuarios u ON v.usuario_id = u.id
            WHERE v.empresa_id = :empresa_id";

    $params = [':empresa_id' => $empresa_id];

    if ($busca) {
        $sql .= " AND (c.nome LIKE :busca OR v.numero LIKE :busca)";
        $params[':busca'] = "%$busca%";
    }

    if ($filtro_status) {
        $sql .= " AND v.status = :status";
        $params[':status'] = $filtro_status;
    }

    $sql .= " ORDER BY v.created_at DESC LIMIT 50";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $vendas = $stmt->fetchAll();
}

// Exibir mensagem de sessão
if (isset($_SESSION['mensagem_sucesso'])) {
    $mensagem = $_SESSION['mensagem_sucesso'];
    unset($_SESSION['mensagem_sucesso']);
}
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($mensagem); ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<?php if ($acao === 'listar'): ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Vendas</h1>
        <p class="page-subtitle">Gerencie suas vendas realizadas</p>
    </div>
    <div class="page-actions">
        <a href="vendas.php?acao=novo" class="btn btn-primary">
            ➕ Nova Venda
        </a>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-body">
        <form method="GET" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <input type="text" name="busca" class="form-input" 
                           placeholder="Buscar por cliente ou número..." 
                           value="<?php echo htmlspecialchars($busca); ?>">
                </div>
                
                <div class="form-group">
                    <select name="status" class="form-input">
                        <option value="">Todos os status</option>
                        <option value="pendente" <?php echo $filtro_status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                        <option value="pago" <?php echo $filtro_status === 'pago' ? 'selected' : ''; ?>>Pago</option>
                        <option value="cancelado" <?php echo $filtro_status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
                
                <div class="form-group" style="display: flex; gap: 8px;">
                    <button type="submit" class="btn btn-secondary" style="flex: 1;">🔍 Filtrar</button>
                    <a href="vendas.php" class="btn btn-outline" style="flex: 1;">✖️ Limpar</a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Lista de Vendas -->
<div class="card">
    <div class="card-body">
        <?php if (empty($vendas)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">💰</div>
                <div class="empty-state-title">Nenhuma venda encontrada</div>
                <div class="empty-state-description">
                    <?php if ($busca || $filtro_status): ?>
                        Tente ajustar os filtros de busca
                    <?php else: ?>
                        Registre sua primeira venda para começar
                    <?php endif; ?>
                </div>
                <a href="vendas.php?acao=novo" class="btn btn-primary">Registrar Venda</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Número</th>
                            <th>Cliente</th>
                            <th>Usuário</th>
                            <th>Data</th>
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendas as $venda): ?>
                        <tr>
                            <td data-label="Número"><strong><?php echo htmlspecialchars($venda['numero']); ?></strong></td>
                            <td data-label="Cliente"><?php echo htmlspecialchars($venda['cliente_nome']); ?></td>
                            <td data-label="Usuário"><?php echo htmlspecialchars($venda['usuario_nome']); ?></td>
                            <td data-label="Data"><?php echo date('d/m/Y', strtotime($venda['data_venda'])); ?></td>
                            <td data-label="Valor"><strong><?php echo formatarMoeda($venda['total']); ?></strong></td>
                            <td data-label="Status">
                                <?php
                                $status_classes = [
                                    'pendente' => 'badge-warning',
                                    'pago' => 'badge-success',
                                    'cancelado' => 'badge-danger'
                                ];
                                $status_labels = [
                                    'pendente' => 'Pendente',
                                    'pago' => 'Pago',
                                    'cancelado' => 'Cancelado'
                                ];
                                ?>
                                <span class="badge <?php echo $status_classes[$venda['status']] ?? 'badge-secondary'; ?>">
                                    <?php echo $status_labels[$venda['status']] ?? $venda['status']; ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group">
                                    <a href="vendas.php?acao=ver&id=<?php echo $venda['id']; ?>"
                                       class="btn btn-sm btn-secondary" title="Ver">
                                        👁️ Ver
                                    </a>
                                    <a href="vendas.php?acao=editar&id=<?php echo $venda['id']; ?>"
                                       class="btn btn-sm btn-primary" title="Editar">
                                        ✏️ Editar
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
        <h1 class="page-title"><?php echo $acao === 'novo' ? 'Nova Venda' : 'Editar Venda'; ?></h1>
        <p class="page-subtitle">Preencha os dados da venda</p>
    </div>
    <div class="page-actions">
        <a href="vendas.php" class="btn btn-secondary">← Voltar</a>
    </div>
</div>

<form method="POST" action="" id="formVenda">
    <?php if ($venda): ?>
        <input type="hidden" name="id" value="<?php echo $venda['id']; ?>">
    <?php endif; ?>

    <!-- Dados Principais -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header">
            <h3 class="card-title">📋 Dados da Venda</h3>
        </div>
        <div class="card-body">
            <div class="grid grid-cols-2 gap-4">
                <!-- Cliente -->
                <div class="form-group">
                    <label class="form-label">Cliente *</label>
                    <div style="position: relative;">
                        <input type="text" id="clienteBusca" class="form-input"
                               placeholder="Digite para buscar cliente..." autocomplete="off">
                        <input type="hidden" name="cliente_id" id="clienteId"
                               value="<?php echo $venda['cliente_id'] ?? ''; ?>">
                        <div id="clienteSugestoes" class="autocomplete-sugestoes" style="display: none;"></div>
                    </div>
                    <small style="color: #666; font-size: 13px;">Digite o nome do cliente</small>
                </div>

                <!-- Data da Venda -->
                <div class="form-group">
                    <label class="form-label">Data da Venda *</label>
                    <input type="date" name="data_venda" class="form-input" required
                           value="<?php echo $venda['data_venda'] ?? date('Y-m-d'); ?>">
                </div>
            </div>

            <div class="grid grid-cols-3 gap-4">
                <!-- Forma de Pagamento -->
                <div class="form-group">
                    <label class="form-label">Forma de Pagamento *</label>
                    <select name="forma_pagamento" id="formaPagamento" class="form-input" required>
                        <option value="">Selecione...</option>
                        <?php
                        $formas = [
                            'dinheiro' => '💵 Dinheiro',
                            'pix' => '📱 PIX',
                            'cartao_credito' => '💳 Cartão de Crédito',
                            'cartao_debito' => '💳 Cartão de Débito',
                            'boleto' => '📄 Boleto',
                            'transferencia' => '🏦 Transferência'
                        ];
                        foreach ($formas as $valor => $label) {
                            $selected = ($venda && $venda['forma_pagamento'] === $valor) ? 'selected' : '';
                            echo "<option value='$valor' $selected>$label</option>";
                        }
                        ?>
                    </select>
                </div>

                <!-- Parcelas -->
                <div class="form-group" id="parcelasGroup" style="display: none;">
                    <label class="form-label">Parcelas</label>
                    <input type="number" name="parcelas" class="form-input" min="1" max="12"
                           value="<?php echo $venda['parcelas'] ?? 1; ?>">
                </div>

                <!-- Status -->
                <div class="form-group">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-input" required>
                        <option value="pendente" <?php echo ($venda && $venda['status'] === 'pendente') ? 'selected' : ''; ?>>⏳ Pendente</option>
                        <option value="pago" <?php echo ($venda && $venda['status'] === 'pago') ? 'selected' : ''; ?>>✅ Pago</option>
                        <option value="cancelado" <?php echo ($venda && $venda['status'] === 'cancelado') ? 'selected' : ''; ?>>❌ Cancelado</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <!-- Produtos -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
            <h3 class="card-title">🛒 Produtos</h3>
            <button type="button" onclick="adicionarItem()" class="btn btn-sm btn-primary">➕ Adicionar Produto</button>
        </div>
        <div class="card-body">
            <div id="itensContainer"></div>

            <div id="templateItem" style="display: none;">
                <div class="item-venda" style="padding: 16px; background: #f9fafb; border-radius: 12px; margin-bottom: 12px;">
                    <div class="item-venda-grid">
                        <div class="form-group item-produto">
                            <label class="form-label">Produto *</label>
                            <div style="position: relative;">
                                <input type="text" class="form-input produto-busca" placeholder="Digite para buscar..." autocomplete="off">
                                <input type="hidden" class="produto-id" name="itens[INDEX][produto_id]">
                                <input type="hidden" class="produto-descricao" name="itens[INDEX][descricao]">
                                <div class="produto-sugestoes autocomplete-sugestoes" style="display: none;"></div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Quantidade *</label>
                            <input type="number" class="form-input item-quantidade" name="itens[INDEX][quantidade]"
                                   step="0.001" min="0.001" value="1" required onchange="calcularSubtotal(this)">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Preço Unit. *</label>
                            <input type="number" class="form-input item-preco" name="itens[INDEX][preco_unitario]"
                                   step="0.01" min="0.01" value="0" required onchange="calcularSubtotal(this)">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Desconto</label>
                            <input type="number" class="form-input item-desconto" name="itens[INDEX][desconto]"
                                   step="0.01" min="0" value="0" onchange="calcularSubtotal(this)">
                        </div>

                        <div class="form-group item-subtotal-group">
                            <label class="form-label">Subtotal</label>
                            <input type="text" class="form-input item-subtotal-display" readonly
                                   style="background: #e5e7eb; font-weight: 600;" value="R$ 0,00">
                        </div>

                        <div class="form-group item-actions">
                            <label class="form-label" style="opacity: 0;">Ações</label>
                            <button type="button" onclick="removerItem(this)" class="btn btn-sm btn-danger"
                                    style="height: 44px; width: 100%;">🗑️ Remover</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Totais e Observações -->
    <div class="grid grid-cols-2 gap-4" style="margin-bottom: 24px;">
        <!-- Observações -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">📝 Observações</h3>
            </div>
            <div class="card-body">
                <textarea name="observacoes" class="form-input" rows="6"
                          placeholder="Observações sobre a venda..."><?php echo htmlspecialchars($venda['observacoes'] ?? ''); ?></textarea>
            </div>
        </div>

        <!-- Totais -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">💰 Totais</h3>
            </div>
            <div class="card-body">
                <div style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid #e5e7eb;">
                    <span style="font-weight: 500;">Subtotal:</span>
                    <span id="subtotalDisplay" style="font-weight: 600;">R$ 0,00</span>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid #e5e7eb;">
                    <span style="font-weight: 500;">Desconto:</span>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        <span style="color: #666;">R$</span>
                        <input type="number" name="desconto" id="descontoGeral" class="form-input"
                               style="width: 120px; text-align: right;" step="0.01" min="0" value="<?php echo $venda['desconto'] ?? 0; ?>"
                               onchange="calcularTotais()">
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; padding: 16px 0;">
                    <span style="font-size: 18px; font-weight: 700;">TOTAL:</span>
                    <span id="totalDisplay" style="font-size: 24px; font-weight: 700; color: #059669;">R$ 0,00</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Botões de Ação -->
    <div class="card">
        <div class="card-body" style="display: flex; gap: 12px; justify-content: flex-end;">
            <a href="vendas.php" class="btn btn-outline">Cancelar</a>
            <button type="submit" class="btn btn-primary">💾 Salvar Venda</button>
        </div>
    </div>
</form>

<script>
// Dados dos clientes e produtos
const clientes = <?php echo json_encode($clientes); ?>;
const produtos = <?php echo json_encode($produtos); ?>;
let itens = [];
let itemIndex = 0;

// Autocomplete de Cliente
const clienteBusca = document.getElementById('clienteBusca');
const clienteId = document.getElementById('clienteId');
const clienteSugestoes = document.getElementById('clienteSugestoes');

if (clienteBusca) {
    // Preencher nome do cliente se estiver editando
    <?php if ($venda && !empty($venda['cliente_id'])): ?>
    const clienteSelecionado = clientes.find(c => c.id == <?php echo $venda['cliente_id']; ?>);
    if (clienteSelecionado) {
        clienteBusca.value = clienteSelecionado.nome;
    }
    <?php endif; ?>

    clienteBusca.addEventListener('input', function() {
        const termo = this.value.toLowerCase();

        if (termo.length < 2) {
            clienteSugestoes.style.display = 'none';
            return;
        }

        const resultados = clientes.filter(c =>
            c.nome.toLowerCase().includes(termo) ||
            (c.email && c.email.toLowerCase().includes(termo))
        ).slice(0, 10);

        if (resultados.length > 0) {
            clienteSugestoes.innerHTML = resultados.map(c => `
                <div class="autocomplete-item" onclick="selecionarCliente(${c.id}, '${c.nome.replace(/'/g, "\\'")}')">
                    <strong>${c.nome}</strong>
                    ${c.telefone ? `<br><small>${c.telefone}</small>` : ''}
                </div>
            `).join('');
            clienteSugestoes.style.display = 'block';
        } else {
            clienteSugestoes.innerHTML = '<div class="autocomplete-item" style="color: #999;">Nenhum cliente encontrado</div>';
            clienteSugestoes.style.display = 'block';
        }
    });
}

function selecionarCliente(id, nome) {
    clienteId.value = id;
    clienteBusca.value = nome;
    clienteSugestoes.style.display = 'none';
}

// Mostrar/ocultar campo de parcelas
const formaPagamento = document.getElementById('formaPagamento');
const parcelasGroup = document.getElementById('parcelasGroup');

if (formaPagamento) {
    formaPagamento.addEventListener('change', function() {
        if (this.value === 'cartao_credito') {
            parcelasGroup.style.display = 'block';
        } else {
            parcelasGroup.style.display = 'none';
        }
    });

    // Trigger inicial
    if (formaPagamento.value === 'cartao_credito') {
        parcelasGroup.style.display = 'block';
    }
}

// Adicionar item
function adicionarItem() {
    const template = document.getElementById('templateItem').innerHTML;
    const html = template.replace(/INDEX/g, itemIndex);

    const container = document.getElementById('itensContainer');
    const div = document.createElement('div');
    div.innerHTML = html;
    container.appendChild(div.firstElementChild);

    // Configurar autocomplete do produto
    const itemElement = container.lastElementChild;
    const produtoBusca = itemElement.querySelector('.produto-busca');
    const produtoId = itemElement.querySelector('.produto-id');
    const produtoDescricao = itemElement.querySelector('.produto-descricao');
    const produtoSugestoes = itemElement.querySelector('.produto-sugestoes');
    const itemPreco = itemElement.querySelector('.item-preco');

    produtoBusca.addEventListener('input', function() {
        const termo = this.value.toLowerCase();

        if (termo.length < 2) {
            produtoSugestoes.style.display = 'none';
            return;
        }

        const resultados = produtos.filter(p =>
            p.nome.toLowerCase().includes(termo) ||
            (p.codigo && p.codigo.toLowerCase().includes(termo))
        ).slice(0, 10);

        if (resultados.length > 0) {
            produtoSugestoes.innerHTML = resultados.map(p => `
                <div class="autocomplete-item" onclick="selecionarProduto(this, ${p.id}, '${p.codigo || ''}', '${p.nome.replace(/'/g, "\\'")}', ${p.preco_venda}, '${p.unidade_medida || 'UN'}')">
                    <strong>${p.codigo ? p.codigo + ' - ' : ''}${p.nome}</strong>
                    <br><small>R$ ${parseFloat(p.preco_venda).toFixed(2)} | Estoque: ${p.estoque_atual} ${p.unidade_medida || 'UN'}</small>
                </div>
            `).join('');
            produtoSugestoes.style.display = 'block';
        } else {
            produtoSugestoes.innerHTML = '<div class="autocomplete-item" style="color: #999;">Nenhum produto encontrado</div>';
            produtoSugestoes.style.display = 'block';
        }
    });

    itemIndex++;
    calcularTotais();
}

function selecionarProduto(element, id, codigo, nome, preco, unidade) {
    const item = element.closest('.item-venda');
    const produtoBusca = item.querySelector('.produto-busca');
    const produtoId = item.querySelector('.produto-id');
    const produtoDescricao = item.querySelector('.produto-descricao');
    const produtoSugestoes = item.querySelector('.produto-sugestoes');
    const itemPreco = item.querySelector('.item-preco');

    produtoId.value = id;
    produtoDescricao.value = (codigo ? codigo + ' - ' : '') + nome;
    produtoBusca.value = (codigo ? codigo + ' - ' : '') + nome;
    itemPreco.value = parseFloat(preco).toFixed(2);
    produtoSugestoes.style.display = 'none';

    calcularSubtotal(item.querySelector('.item-quantidade'));
}

function removerItem(button) {
    button.closest('.item-venda').remove();
    calcularTotais();
}

function calcularSubtotal(input) {
    const item = input.closest('.item-venda');
    const quantidade = parseFloat(item.querySelector('.item-quantidade').value) || 0;
    const preco = parseFloat(item.querySelector('.item-preco').value) || 0;
    const desconto = parseFloat(item.querySelector('.item-desconto').value) || 0;

    const subtotal = (quantidade * preco) - desconto;
    item.querySelector('.item-subtotal-display').value = 'R$ ' + subtotal.toFixed(2).replace('.', ',');

    calcularTotais();
}

function calcularTotais() {
    let subtotal = 0;

    document.querySelectorAll('.item-venda').forEach(item => {
        const quantidade = parseFloat(item.querySelector('.item-quantidade').value) || 0;
        const preco = parseFloat(item.querySelector('.item-preco').value) || 0;
        const desconto = parseFloat(item.querySelector('.item-desconto').value) || 0;
        subtotal += (quantidade * preco) - desconto;
    });

    const descontoGeral = parseFloat(document.getElementById('descontoGeral').value) || 0;
    const total = subtotal - descontoGeral;

    document.getElementById('subtotalDisplay').textContent = 'R$ ' + subtotal.toFixed(2).replace('.', ',');
    document.getElementById('totalDisplay').textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
}

// Carregar itens existentes (edição)
<?php if (!empty($itens_venda)): ?>
<?php foreach ($itens_venda as $item): ?>
adicionarItem();
const ultimoItem = document.getElementById('itensContainer').lastElementChild;
ultimoItem.querySelector('.produto-id').value = <?php echo $item['produto_id']; ?>;
ultimoItem.querySelector('.produto-descricao').value = '<?php echo addslashes($item['descricao']); ?>';
ultimoItem.querySelector('.produto-busca').value = '<?php echo addslashes($item['descricao']); ?>';
ultimoItem.querySelector('.item-quantidade').value = <?php echo $item['quantidade']; ?>;
ultimoItem.querySelector('.item-preco').value = <?php echo $item['preco_unitario']; ?>;
ultimoItem.querySelector('.item-desconto').value = <?php echo $item['desconto']; ?>;
calcularSubtotal(ultimoItem.querySelector('.item-quantidade'));
<?php endforeach; ?>
<?php else: ?>
// Adicionar primeiro item vazio
adicionarItem();
<?php endif; ?>

// Fechar sugestões ao clicar fora
document.addEventListener('click', function(e) {
    if (!e.target.closest('.autocomplete-sugestoes') && !e.target.classList.contains('produto-busca') && !e.target.id.includes('cliente')) {
        document.querySelectorAll('.autocomplete-sugestoes').forEach(s => s.style.display = 'none');
    }
});

// Validar formulário antes de enviar
document.getElementById('formVenda').addEventListener('submit', function(e) {
    if (!clienteId.value) {
        e.preventDefault();
        alert('Selecione um cliente');
        clienteBusca.focus();
        return false;
    }

    const itensValidos = document.querySelectorAll('.item-venda .produto-id[value!=""]').length;
    if (itensValidos === 0) {
        e.preventDefault();
        alert('Adicione pelo menos um produto à venda');
        return false;
    }
});
</script>

<style>
.autocomplete-sugestoes {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 2px solid var(--color-primary);
    border-radius: var(--radius-lg);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
    max-height: 300px;
    overflow-y: auto;
    z-index: 1000;
    margin-top: 4px;
}

.autocomplete-item {
    padding: 12px 16px;
    cursor: pointer;
    border-bottom: 1px solid #e5e7eb;
    transition: background 0.2s;
}

.autocomplete-item:hover {
    background: #f3f4f6;
}

.autocomplete-item:last-child {
    border-bottom: none;
}
</style>

<?php elseif ($acao === 'ver'): ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Detalhes da Venda</h1>
        <p class="page-subtitle">Visualize os detalhes completos</p>
    </div>
    <div class="page-actions">
        <a href="vendas.php" class="btn btn-secondary">← Voltar</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="empty-state">
            <div class="empty-state-icon">🚧</div>
            <div class="empty-state-title">Funcionalidade em Desenvolvimento</div>
            <div class="empty-state-description">
                A visualização detalhada de vendas está sendo desenvolvida.
            </div>
            <a href="vendas.php" class="btn btn-primary">Voltar para Lista</a>
        </div>
    </div>
</div>

<?php endif; ?>

<style>
/* Grid responsivo para itens de venda */
.item-venda-grid {
    display: grid;
    grid-template-columns: 2fr 1fr 1fr 1fr 1fr auto;
    gap: 12px;
    align-items: end;
}

.item-produto {
    grid-column: span 1;
}

.item-subtotal-group {
    display: flex;
    flex-direction: column;
}

.item-actions {
    display: flex;
    flex-direction: column;
}

/* Tablet */
@media (max-width: 1024px) {
    .item-venda-grid {
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .item-produto {
        grid-column: span 2;
    }

    .item-actions {
        grid-column: span 2;
    }

    .item-actions button {
        width: 100%;
    }
}

/* Mobile */
@media (max-width: 768px) {
    .item-venda-grid {
        grid-template-columns: 1fr;
        gap: 12px;
    }

    .item-produto {
        grid-column: span 1;
    }

    .item-actions {
        grid-column: span 1;
    }
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

