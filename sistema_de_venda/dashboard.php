<?php
/**
 * Dashboard
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

// Buscar estatísticas
$db = getDB();
$empresa_id = $_SESSION['empresa_id'];

// Total de orçamentos do mês
$stmt = $db->prepare("SELECT COUNT(*) FROM orcamentos WHERE empresa_id = :empresa_id AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$stmt->execute([':empresa_id' => $empresa_id]);
$total_orcamentos_mes = $stmt->fetchColumn();

// Total de vendas do mês
$stmt = $db->prepare("SELECT COUNT(*) FROM vendas WHERE empresa_id = :empresa_id AND MONTH(created_at) = MONTH(NOW()) AND YEAR(created_at) = YEAR(NOW())");
$stmt->execute([':empresa_id' => $empresa_id]);
$total_vendas_mes = $stmt->fetchColumn();

// Faturamento do mês
$stmt = $db->prepare("SELECT COALESCE(SUM(total), 0) FROM vendas WHERE empresa_id = :empresa_id AND status = 'pago' AND MONTH(data_venda) = MONTH(NOW()) AND YEAR(data_venda) = YEAR(NOW())");
$stmt->execute([':empresa_id' => $empresa_id]);
$faturamento_mes = $stmt->fetchColumn();

// Total de clientes ativos
$stmt = $db->prepare("SELECT COUNT(*) FROM clientes WHERE empresa_id = :empresa_id AND ativo = TRUE");
$stmt->execute([':empresa_id' => $empresa_id]);
$total_clientes = $stmt->fetchColumn();

// Orçamentos pendentes
$stmt = $db->prepare("SELECT COUNT(*) FROM orcamentos WHERE empresa_id = :empresa_id AND status = 'pendente'");
$stmt->execute([':empresa_id' => $empresa_id]);
$orcamentos_pendentes = $stmt->fetchColumn();

// Taxa de conversão
$stmt = $db->prepare("SELECT COUNT(*) FROM orcamentos WHERE empresa_id = :empresa_id AND MONTH(created_at) = MONTH(NOW())");
$stmt->execute([':empresa_id' => $empresa_id]);
$total_orcamentos = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM orcamentos WHERE empresa_id = :empresa_id AND status = 'convertido' AND MONTH(created_at) = MONTH(NOW())");
$stmt->execute([':empresa_id' => $empresa_id]);
$orcamentos_convertidos = $stmt->fetchColumn();

$taxa_conversao = $total_orcamentos > 0 ? round(($orcamentos_convertidos / $total_orcamentos) * 100, 1) : 0;

// Últimos orçamentos
$stmt = $db->prepare("
    SELECT o.*, c.nome as cliente_nome, u.nome as vendedor_nome
    FROM orcamentos o
    INNER JOIN clientes c ON o.cliente_id = c.id
    INNER JOIN usuarios u ON o.usuario_id = u.id
    WHERE o.empresa_id = :empresa_id
    ORDER BY o.created_at DESC
    LIMIT 5
");
$stmt->execute([':empresa_id' => $empresa_id]);
$ultimos_orcamentos = $stmt->fetchAll();

// Dados para gráfico de faturamento (últimos 6 meses)
$stmt = $db->prepare("
    SELECT 
        DATE_FORMAT(data_venda, '%Y-%m') as mes,
        SUM(total) as total
    FROM vendas
    WHERE empresa_id = :empresa_id 
    AND status = 'pago'
    AND data_venda >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(data_venda, '%Y-%m')
    ORDER BY mes ASC
");
$stmt->execute([':empresa_id' => $empresa_id]);
$dados_grafico = $stmt->fetchAll();

// Preparar dados para o gráfico
$meses = [];
$valores = [];
foreach ($dados_grafico as $dado) {
    $data = DateTime::createFromFormat('Y-m', $dado['mes']);
    $meses[] = $data->format('M/Y');
    $valores[] = (float)$dado['total'];
}
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Dashboard</h1>
        <p class="page-subtitle">Visão geral do seu negócio</p>
    </div>
</div>

<!-- Cards de Estatísticas -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            📋
        </div>
        <div class="stat-content">
            <div class="stat-label">Orçamentos (Mês)</div>
            <div class="stat-value"><?php echo number_format($total_orcamentos_mes, 0, ',', '.'); ?></div>
            <div class="stat-change positive">
                <span class="stat-change-icon">↑</span>
                <span class="stat-change-value">+12%</span>
                <span class="stat-change-label">vs mês anterior</span>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
            💰
        </div>
        <div class="stat-content">
            <div class="stat-label">Vendas (Mês)</div>
            <div class="stat-value"><?php echo number_format($total_vendas_mes, 0, ',', '.'); ?></div>
            <div class="stat-change positive">
                <span class="stat-change-icon">↑</span>
                <span class="stat-change-value">+8%</span>
                <span class="stat-change-label">vs mês anterior</span>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            💵
        </div>
        <div class="stat-content">
            <div class="stat-label">Faturamento (Mês)</div>
            <div class="stat-value"><?php echo formatarMoeda($faturamento_mes); ?></div>
            <div class="stat-change positive">
                <span class="stat-change-icon">↑</span>
                <span class="stat-change-value">+15%</span>
                <span class="stat-change-label">vs mês anterior</span>
            </div>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
            👥
        </div>
        <div class="stat-content">
            <div class="stat-label">Clientes Ativos</div>
            <div class="stat-value"><?php echo number_format($total_clientes, 0, ',', '.'); ?></div>
            <div class="stat-change positive">
                <span class="stat-change-icon">↑</span>
                <span class="stat-change-value">+5</span>
                <span class="stat-change-label">novos este mês</span>
            </div>
        </div>
    </div>
</div>

<!-- Gráfico e Resumo -->
<div class="dashboard-grid">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Faturamento (Últimos 6 Meses)</h2>
        </div>
        <div class="card-body">
            <canvas id="chartFaturamento" style="max-height: 300px;"></canvas>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Resumo Rápido</h2>
        </div>
        <div class="card-body">
            <div class="quick-stats">
                <div class="quick-stat-item">
                    <div class="quick-stat-label">Orçamentos Pendentes</div>
                    <div class="quick-stat-value"><?php echo $orcamentos_pendentes; ?></div>
                </div>
                <div class="quick-stat-item">
                    <div class="quick-stat-label">Taxa de Conversão</div>
                    <div class="quick-stat-value"><?php echo $taxa_conversao; ?>%</div>
                </div>
                <div class="quick-stat-item">
                    <div class="quick-stat-label">Ticket Médio</div>
                    <div class="quick-stat-value">
                        <?php 
                        $ticket_medio = $total_vendas_mes > 0 ? $faturamento_mes / $total_vendas_mes : 0;
                        echo formatarMoeda($ticket_medio); 
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Últimos Orçamentos -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Últimos Orçamentos</h2>
        <a href="orcamentos.php" class="btn btn-secondary btn-sm">Ver todos</a>
    </div>
    <div class="card-body">
        <?php if (empty($ultimos_orcamentos)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">📋</div>
                <div class="empty-state-title">Nenhum orçamento ainda</div>
                <div class="empty-state-description">Crie seu primeiro orçamento para começar</div>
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
                            <th>Valor</th>
                            <th>Status</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimos_orcamentos as $orc): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($orc['numero']); ?></strong></td>
                            <td><?php echo htmlspecialchars($orc['cliente_nome']); ?></td>
                            <td><?php echo htmlspecialchars($orc['vendedor_nome']); ?></td>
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
                            <td><?php echo formatarData($orc['created_at'], 'd/m/Y'); ?></td>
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
    // Gráfico de Faturamento
    const ctx = document.getElementById('chartFaturamento');
    if (ctx) {
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: " . json_encode($meses) . ",
                datasets: [{
                    label: 'Faturamento',
                    data: " . json_encode($valores) . ",
                    borderColor: '#007AFF',
                    backgroundColor: 'rgba(0, 122, 255, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'R$ ' + value.toLocaleString('pt-BR');
                            }
                        }
                    }
                }
            }
        });
    }
</script>
";

require_once __DIR__ . '/includes/footer.php';
?>

