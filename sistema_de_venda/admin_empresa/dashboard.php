<?php
/**
 * Dashboard Administrativo da Empresa
 * Apenas para planos Business e Premium
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../classes/PlanoManager.php';

verificarLogin();

$planoManager = new PlanoManager();

// Verificar se tem acesso à área administrativa
if (!$planoManager->temAreaAdministrativa($_SESSION['empresa_id'])) {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

// Verificar se é admin da empresa
if ($_SESSION['usuario_tipo'] !== 'admin_empresa' && !isset($_SESSION['is_admin_empresa'])) {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

$db = Database::getInstance()->getConnection();
$empresa_id = $_SESSION['empresa_id'];

// Obter informações do plano
$plano_info = $planoManager->getPlanoEmpresa($empresa_id);

// Estatísticas gerais
$sql = "SELECT 
        (SELECT COUNT(*) FROM usuarios WHERE empresa_id = :empresa_id AND ativo = 1) as total_vendedores,
        (SELECT COUNT(*) FROM clientes WHERE empresa_id = :empresa_id AND ativo = 1) as total_clientes,
        (SELECT COUNT(*) FROM produtos WHERE empresa_id = :empresa_id AND ativo = 1) as total_produtos,
        (SELECT COUNT(*) FROM vendas WHERE empresa_id = :empresa_id AND MONTH(data_venda) = MONTH(CURDATE())) as vendas_mes,
        (SELECT COALESCE(SUM(valor_total), 0) FROM vendas WHERE empresa_id = :empresa_id AND MONTH(data_venda) = MONTH(CURDATE())) as faturamento_mes";

$stmt = $db->prepare($sql);
$stmt->execute([':empresa_id' => $empresa_id]);
$stats = $stmt->fetch();

// Top vendedores do mês
$sql = "SELECT u.nome, u.email, 
        COUNT(v.id) as total_vendas,
        COALESCE(SUM(v.valor_total), 0) as valor_total
        FROM usuarios u
        LEFT JOIN vendas v ON v.vendedor_id = u.id AND MONTH(v.data_venda) = MONTH(CURDATE())
        WHERE u.empresa_id = :empresa_id AND u.ativo = 1 AND u.tipo != 'admin_sistema'
        GROUP BY u.id
        ORDER BY valor_total DESC
        LIMIT 10";

$stmt = $db->prepare($sql);
$stmt->execute([':empresa_id' => $empresa_id]);
$top_vendedores = $stmt->fetchAll();

$page_title = 'Dashboard Administrativo';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">📊 Dashboard Administrativo</h1>
        <p class="page-subtitle">Visão geral da sua empresa</p>
    </div>
</div>

<!-- Informações do Plano -->
<div class="card" style="margin-bottom: 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
    <div class="card-body">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <div>
                <h3 style="margin: 0 0 8px 0; font-size: 24px;">💎 Plano <?php echo htmlspecialchars($plano_info['nome']); ?></h3>
                <p style="margin: 0; opacity: 0.9;">
                    <?php echo $plano_info['max_usuarios']; ?> vendedores • 
                    R$ <?php echo number_format($plano_info['preco_mensal'], 2, ',', '.'); ?>/mês
                </p>
            </div>
            <div style="text-align: right;">
                <div style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">
                    Vendedores ativos: <?php echo $stats['total_vendedores']; ?> / <?php echo $plano_info['max_usuarios']; ?>
                </div>
                <a href="<?php echo APP_URL; ?>admin_empresa/plano.php" class="btn btn-light" style="background: white; color: #667eea;">
                    Gerenciar Plano
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Estatísticas Principais -->
<div class="metrics-grid" style="margin-bottom: 32px;">
    <div class="metric-card">
        <div class="metric-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
            👥
        </div>
        <div class="metric-label">Vendedores Ativos</div>
        <div class="metric-value"><?php echo $stats['total_vendedores']; ?></div>
        <div class="metric-footer">
            <a href="<?php echo APP_URL; ?>admin_empresa/vendedores.php" style="color: var(--color-primary);">
                Gerenciar vendedores →
            </a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
            👤
        </div>
        <div class="metric-label">Clientes</div>
        <div class="metric-value"><?php echo number_format($stats['total_clientes'], 0, ',', '.'); ?></div>
        <div class="metric-footer">Total de clientes cadastrados</div>
    </div>

    <div class="metric-card">
        <div class="metric-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
            📦
        </div>
        <div class="metric-label">Produtos</div>
        <div class="metric-value"><?php echo number_format($stats['total_produtos'], 0, ',', '.'); ?></div>
        <div class="metric-footer">Total de produtos ativos</div>
    </div>

    <div class="metric-card">
        <div class="metric-icon" style="background: linear-gradient(135deg, #30cfd0 0%, #330867 100%);">
            💰
        </div>
        <div class="metric-label">Vendas do Mês</div>
        <div class="metric-value"><?php echo $stats['vendas_mes']; ?></div>
        <div class="metric-footer">
            Faturamento: R$ <?php echo number_format($stats['faturamento_mes'], 2, ',', '.'); ?>
        </div>
    </div>
</div>

<!-- Top Vendedores -->
<div class="card">
    <div class="card-header">
        <h3 class="card-title">🏆 Top Vendedores do Mês</h3>
    </div>
    <div class="card-body">
        <?php if (empty($top_vendedores)): ?>
            <div class="empty-state">
                <div class="empty-icon">👥</div>
                <h3>Nenhum vendedor cadastrado</h3>
                <p>Adicione vendedores para começar a gerenciar sua equipe</p>
                <a href="<?php echo APP_URL; ?>admin_empresa/vendedores.php?acao=novo" class="btn btn-primary">
                    ➕ Adicionar Vendedor
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Posição</th>
                            <th>Vendedor</th>
                            <th>Email</th>
                            <th>Vendas</th>
                            <th>Faturamento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($top_vendedores as $index => $vendedor): ?>
                        <tr>
                            <td data-label="Posição">
                                <?php 
                                $posicao = $index + 1;
                                $medal = $posicao == 1 ? '🥇' : ($posicao == 2 ? '🥈' : ($posicao == 3 ? '🥉' : $posicao));
                                echo $medal;
                                ?>
                            </td>
                            <td data-label="Vendedor">
                                <strong><?php echo htmlspecialchars($vendedor['nome']); ?></strong>
                            </td>
                            <td data-label="Email"><?php echo htmlspecialchars($vendedor['email']); ?></td>
                            <td data-label="Vendas">
                                <span class="badge badge-primary"><?php echo $vendedor['total_vendas']; ?></span>
                            </td>
                            <td data-label="Faturamento">
                                <strong style="color: var(--color-success);">
                                    R$ <?php echo number_format($vendedor['valor_total'], 2, ',', '.'); ?>
                                </strong>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Ações Rápidas -->
<div class="card" style="margin-top: 32px;">
    <div class="card-header">
        <h3 class="card-title">⚡ Ações Rápidas</h3>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px;">
            <a href="<?php echo APP_URL; ?>admin_empresa/vendedores.php?acao=novo" class="btn btn-outline" style="display: flex; align-items: center; gap: 8px; justify-content: center;">
                ➕ Adicionar Vendedor
            </a>
            <a href="<?php echo APP_URL; ?>admin_empresa/relatorios.php" class="btn btn-outline" style="display: flex; align-items: center; gap: 8px; justify-content: center;">
                📊 Ver Relatórios
            </a>
            <a href="<?php echo APP_URL; ?>admin_empresa/comissoes.php" class="btn btn-outline" style="display: flex; align-items: center; gap: 8px; justify-content: center;">
                💵 Comissões
            </a>
            <a href="<?php echo APP_URL; ?>admin_empresa/configuracoes.php" class="btn btn-outline" style="display: flex; align-items: center; gap: 8px; justify-content: center;">
                ⚙️ Configurações
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

