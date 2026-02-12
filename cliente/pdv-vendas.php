<?php
/**
 * Página de Vendas do PDV
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Vendas PDV';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$usuario_id = $_SESSION['usuario_id'];

// Filtros
$filtro_data = isset($_GET['data']) ? $_GET['data'] : '';
$filtro_status = isset($_GET['status']) ? $_GET['status'] : '';
$filtro_metodo = isset($_GET['metodo']) ? $_GET['metodo'] : '';

// Construir query
$sql = "SELECT pv.*, ps.numero_sessao, c.nome as cliente_nome
        FROM pdv_vendas pv
        LEFT JOIN pdv_sessoes ps ON pv.sessao_id = ps.id
        LEFT JOIN clientes c ON pv.cliente_id = c.id
        WHERE pv.usuario_id = :usuario_id";

$params = [':usuario_id' => $usuario_id];

// Aplicar filtros
if (!empty($filtro_data)) {
    $sql .= " AND DATE(pv.created_at) = :data";
    $params[':data'] = $filtro_data;
}

if (!empty($filtro_status)) {
    $sql .= " AND pv.status = :status";
    $params[':status'] = $filtro_status;
}

if (!empty($filtro_metodo)) {
    $sql .= " AND pv.metodo_pagamento = :metodo";
    $params[':metodo'] = $filtro_metodo;
}

$sql .= " ORDER BY pv.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$vendas = $stmt->fetchAll();

// Calcular totais
$total_vendas = count($vendas);
$total_faturamento = 0;
$total_dinheiro = 0;
$total_cartao = 0;
$total_pix = 0;

foreach ($vendas as $venda) {
    $total_faturamento += $venda['total'];
    
    if ($venda['metodo_pagamento'] === 'dinheiro') {
        $total_dinheiro += $venda['total'];
    } elseif (strpos($venda['metodo_pagamento'], 'cartao') !== false) {
        $total_cartao += $venda['total'];
    } elseif ($venda['metodo_pagamento'] === 'pix') {
        $total_pix += $venda['total'];
    }
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">📊 Vendas PDV</h1>
        <p class="page-subtitle">Histórico de vendas realizadas no PDV Móvel</p>
    </div>
    <a href="<?php echo APP_URL; ?>pdv.php" class="btn btn-primary">
        🛍️ Ir para PDV
    </a>
</div>

<!-- Cards de Resumo -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                💰
            </div>
        </div>
        <div class="metric-label">Total Faturado</div>
        <div class="metric-value"><?php echo formatarMoeda($total_faturamento); ?></div>
        <div class="metric-footer"><?php echo $total_vendas; ?> vendas</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                💵
            </div>
        </div>
        <div class="metric-label">Dinheiro</div>
        <div class="metric-value"><?php echo formatarMoeda($total_dinheiro); ?></div>
        <div class="metric-footer">Pagamentos em dinheiro</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                💳
            </div>
        </div>
        <div class="metric-label">Cartão</div>
        <div class="metric-value"><?php echo formatarMoeda($total_cartao); ?></div>
        <div class="metric-footer">Pagamentos em cartão</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
                📱
            </div>
        </div>
        <div class="metric-label">PIX</div>
        <div class="metric-value"><?php echo formatarMoeda($total_pix); ?></div>
        <div class="metric-footer">Pagamentos via PIX</div>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-header">
        <h2>Filtros</h2>
    </div>
    <div class="card-body">
        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; align-items: end;">
            <div>
                <label>Data</label>
                <input type="date" name="data" value="<?php echo htmlspecialchars($filtro_data); ?>" class="form-control">
            </div>

            <div>
                <label>Status</label>
                <select name="status" class="form-control">
                    <option value="">Todos</option>
                    <option value="pendente" <?php echo $filtro_status === 'pendente' ? 'selected' : ''; ?>>Pendente</option>
                    <option value="concluida" <?php echo $filtro_status === 'concluida' ? 'selected' : ''; ?>>Concluída</option>
                    <option value="cancelada" <?php echo $filtro_status === 'cancelada' ? 'selected' : ''; ?>>Cancelada</option>
                </select>
            </div>

            <div>
                <label>Método de Pagamento</label>
                <select name="metodo" class="form-control">
                    <option value="">Todos</option>
                    <option value="dinheiro" <?php echo $filtro_metodo === 'dinheiro' ? 'selected' : ''; ?>>💵 Dinheiro</option>
                    <option value="cartao_credito" <?php echo $filtro_metodo === 'cartao_credito' ? 'selected' : ''; ?>>💳 Cartão Crédito</option>
                    <option value="cartao_debito" <?php echo $filtro_metodo === 'cartao_debito' ? 'selected' : ''; ?>>💳 Cartão Débito</option>
                    <option value="pix" <?php echo $filtro_metodo === 'pix' ? 'selected' : ''; ?>>📱 PIX</option>
                    <option value="cheque" <?php echo $filtro_metodo === 'cheque' ? 'selected' : ''; ?>>📄 Cheque</option>
                </select>
            </div>

            <div style="display: flex; gap: 8px;">
                <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
                <a href="?<?php echo ''; ?>" class="btn btn-secondary">✕ Limpar</a>
            </div>
        </form>
    </div>
</div>

<!-- Tabela de Vendas -->
<div class="card">
    <div class="card-header">
        <h2>Vendas (<?php echo $total_vendas; ?>)</h2>
    </div>
    <div class="card-body">
        <?php if (empty($vendas)): ?>
            <div style="text-align: center; padding: 40px; color: #86868b;">
                <p style="font-size: 48px; margin-bottom: 16px;">📭</p>
                <p>Nenhuma venda encontrada</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f5f5f7; border-bottom: 1.5px solid #e5e5e7;">
                            <th style="padding: 12px; text-align: left; font-weight: 600;">Venda</th>
                            <th style="padding: 12px; text-align: left; font-weight: 600;">Sessão</th>
                            <th style="padding: 12px; text-align: left; font-weight: 600;">Cliente</th>
                            <th style="padding: 12px; text-align: right; font-weight: 600;">Total</th>
                            <th style="padding: 12px; text-align: left; font-weight: 600;">Pagamento</th>
                            <th style="padding: 12px; text-align: left; font-weight: 600;">Status</th>
                            <th style="padding: 12px; text-align: left; font-weight: 600;">Data</th>
                            <th style="padding: 12px; text-align: center; font-weight: 600;">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendas as $venda): ?>
                            <tr style="border-bottom: 1px solid #e5e5e7;">
                                <td style="padding: 12px;">
                                    <strong><?php echo htmlspecialchars($venda['numero_venda']); ?></strong>
                                </td>
                                <td style="padding: 12px;">
                                    <span style="font-size: 12px; color: #86868b;">
                                        <?php echo htmlspecialchars($venda['numero_sessao']); ?>
                                    </span>
                                </td>
                                <td style="padding: 12px;">
                                    <?php echo $venda['cliente_nome'] ? htmlspecialchars($venda['cliente_nome']) : '—'; ?>
                                </td>
                                <td style="padding: 12px; text-align: right; font-weight: 600; color: #667eea;">
                                    <?php echo formatarMoeda($venda['total']); ?>
                                </td>
                                <td style="padding: 12px;">
                                    <?php
                                    $metodos = [
                                        'dinheiro' => '💵 Dinheiro',
                                        'cartao_credito' => '💳 Crédito',
                                        'cartao_debito' => '💳 Débito',
                                        'pix' => '📱 PIX',
                                        'cheque' => '📄 Cheque',
                                        'outro' => '🔄 Outro'
                                    ];
                                    echo $metodos[$venda['metodo_pagamento']] ?? $venda['metodo_pagamento'];
                                    ?>
                                </td>
                                <td style="padding: 12px;">
                                    <?php
                                    $status_class = $venda['status'] === 'concluida' ? 'success' : ($venda['status'] === 'cancelada' ? 'danger' : 'warning');
                                    $status_label = $venda['status'] === 'concluida' ? '✓ Concluída' : ($venda['status'] === 'cancelada' ? '✕ Cancelada' : '⏳ Pendente');
                                    ?>
                                    <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: <?php echo $status_class === 'success' ? '#34C759' : ($status_class === 'danger' ? '#FF3B30' : '#FF9500'); ?>; color: white;">
                                        <?php echo $status_label; ?>
                                    </span>
                                </td>
                                <td style="padding: 12px; font-size: 12px; color: #86868b;">
                                    <?php echo date('d/m/Y H:i', strtotime($venda['created_at'])); ?>
                                </td>
                                <td style="padding: 12px; text-align: center;">
                                    <a href="pdv-venda-detalhes.php?id=<?php echo $venda['id']; ?>" class="btn btn-sm btn-secondary">
                                        👁️ Ver
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
    }

    .form-control {
        padding: 10px 12px;
        border: 1.5px solid #e5e5e7;
        border-radius: 6px;
        font-size: 14px;
        font-family: inherit;
    }

    .form-control:focus {
        outline: none;
        border-color: #667eea;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    label {
        display: block;
        margin-bottom: 6px;
        font-weight: 600;
        font-size: 13px;
    }
</style>

