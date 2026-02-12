<?php
/**
 * Relatórios - Análises e Relatórios
 */

$page_title = 'Relatórios';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];

// Período padrão: último mês
$data_inicio = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim = $_GET['data_fim'] ?? date('Y-m-t');

// Buscar dados para relatórios
$stmt = $db->prepare("
    SELECT 
        COUNT(*) as total_vendas,
        COALESCE(SUM(total), 0) as faturamento_total,
        COALESCE(AVG(total), 0) as ticket_medio
    FROM vendas 
    WHERE empresa_id = :empresa_id 
    AND status = 'pago'
    AND data_venda BETWEEN :data_inicio AND :data_fim
");
$stmt->execute([
    ':empresa_id' => $empresa_id,
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$dados_vendas = $stmt->fetch();

// Top 5 produtos mais vendidos
$stmt = $db->prepare("
    SELECT 
        p.nome,
        SUM(vi.quantidade) as quantidade_total,
        SUM(vi.subtotal) as valor_total
    FROM venda_itens vi
    INNER JOIN produtos p ON vi.produto_id = p.id
    INNER JOIN vendas v ON vi.venda_id = v.id
    WHERE v.empresa_id = :empresa_id
    AND v.status = 'pago'
    AND v.data_venda BETWEEN :data_inicio AND :data_fim
    GROUP BY p.id, p.nome
    ORDER BY quantidade_total DESC
    LIMIT 5
");
$stmt->execute([
    ':empresa_id' => $empresa_id,
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$top_produtos = $stmt->fetchAll();

// Top 5 clientes
$stmt = $db->prepare("
    SELECT 
        c.nome,
        COUNT(v.id) as total_compras,
        SUM(v.total) as valor_total
    FROM vendas v
    INNER JOIN clientes c ON v.cliente_id = c.id
    WHERE v.empresa_id = :empresa_id
    AND v.status = 'pago'
    AND v.data_venda BETWEEN :data_inicio AND :data_fim
    GROUP BY c.id, c.nome
    ORDER BY valor_total DESC
    LIMIT 5
");
$stmt->execute([
    ':empresa_id' => $empresa_id,
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$top_clientes = $stmt->fetchAll();

// Vendas por usuário
$stmt = $db->prepare("
    SELECT
        u.nome,
        COUNT(v.id) as total_vendas,
        SUM(v.total) as valor_total
    FROM vendas v
    INNER JOIN usuarios u ON v.usuario_id = u.id
    WHERE v.empresa_id = :empresa_id
    AND v.status = 'pago'
    AND v.data_venda BETWEEN :data_inicio AND :data_fim
    GROUP BY u.id, u.nome
    ORDER BY valor_total DESC
");
$stmt->execute([
    ':empresa_id' => $empresa_id,
    ':data_inicio' => $data_inicio,
    ':data_fim' => $data_fim
]);
$vendas_por_usuario = $stmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Relatórios</h1>
        <p class="page-subtitle">Análises e indicadores do seu negócio</p>
    </div>
    <div class="page-actions">
        <button onclick="window.print()" class="btn btn-secondary">
            🖨️ Imprimir
        </button>
        <button onclick="exportarPDF()" class="btn btn-primary">
            📄 Exportar PDF
        </button>
    </div>
</div>

<!-- Filtro de Período -->
<div class="card">
    <div class="card-body">
        <form method="GET" class="filters-form">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Data Início</label>
                    <input type="date" name="data_inicio" class="form-input" 
                           value="<?php echo htmlspecialchars($data_inicio); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Data Fim</label>
                    <input type="date" name="data_fim" class="form-input" 
                           value="<?php echo htmlspecialchars($data_fim); ?>">
                </div>
                
                <div class="form-group" style="align-self: flex-end;">
                    <button type="submit" class="btn btn-primary">📊 Gerar Relatório</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Resumo Geral -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                💰
            </div>
        </div>
        <div class="metric-label">Faturamento Total</div>
        <div class="metric-value"><?php echo formatarMoeda($dados_vendas['faturamento_total']); ?></div>
        <div class="metric-footer">Período: <?php echo date('d/m/Y', strtotime($data_inicio)); ?> a <?php echo date('d/m/Y', strtotime($data_fim)); ?></div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                📈
            </div>
        </div>
        <div class="metric-label">Total de Vendas</div>
        <div class="metric-value"><?php echo number_format($dados_vendas['total_vendas'], 0, ',', '.'); ?></div>
        <div class="metric-footer">Vendas pagas no período</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                🎯
            </div>
        </div>
        <div class="metric-label">Ticket Médio</div>
        <div class="metric-value"><?php echo formatarMoeda($dados_vendas['ticket_medio']); ?></div>
        <div class="metric-footer">Valor médio por venda</div>
    </div>
</div>

<!-- Gráficos e Tabelas -->
<div class="dashboard-grid">
    <!-- Top Produtos -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Top 5 Produtos Mais Vendidos</h2>
        </div>
        <div class="card-body">
            <?php if (empty($top_produtos)): ?>
                <div class="empty-state-small">
                    <p>Nenhum produto vendido no período</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Produto</th>
                                <th>Quantidade</th>
                                <th>Valor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_produtos as $produto): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($produto['nome']); ?></td>
                                <td><?php echo number_format($produto['quantidade_total'], 0, ',', '.'); ?></td>
                                <td><strong><?php echo formatarMoeda($produto['valor_total']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Top Clientes -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Top 5 Clientes</h2>
        </div>
        <div class="card-body">
            <?php if (empty($top_clientes)): ?>
                <div class="empty-state-small">
                    <p>Nenhuma venda no período</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Cliente</th>
                                <th>Compras</th>
                                <th>Valor Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($top_clientes as $cliente): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($cliente['nome']); ?></td>
                                <td><?php echo number_format($cliente['total_compras'], 0, ',', '.'); ?></td>
                                <td><strong><?php echo formatarMoeda($cliente['valor_total']); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Vendas por Usuário -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Desempenho por Usuário</h2>
    </div>
    <div class="card-body">
        <?php if (empty($vendas_por_usuario)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📊</div>
                <div class="empty-state-title">Nenhuma venda no período</div>
                <div class="empty-state-description">Ajuste o período ou aguarde novas vendas</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Usuário</th>
                            <th>Total de Vendas</th>
                            <th>Valor Total</th>
                            <th>Ticket Médio</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vendas_por_usuario as $usuario_venda): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($usuario_venda['nome']); ?></strong></td>
                            <td><?php echo number_format($usuario_venda['total_vendas'], 0, ',', '.'); ?></td>
                            <td><strong><?php echo formatarMoeda($usuario_venda['valor_total']); ?></strong></td>
                            <td><?php echo formatarMoeda($usuario_venda['valor_total'] / $usuario_venda['total_vendas']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$extra_js = "
<script>
function exportarPDF() {
    Notification.info('Funcionalidade de exportação em desenvolvimento');
}
</script>
";

require_once __DIR__ . '/../includes/footer.php';
?>

