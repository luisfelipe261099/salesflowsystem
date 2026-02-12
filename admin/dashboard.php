<?php
/**
 * Admin Dashboard - Painel Administrativo do Sistema
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

$page_title = 'Painel Administrativo';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();

// Estatísticas gerais
$stmt = $db->query("SELECT COUNT(*) FROM empresas WHERE id > 1"); // Excluir empresa admin
$total_empresas = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM empresas WHERE status = 'trial' AND id > 1");
$empresas_trial = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM empresas WHERE status = 'aguardando_aprovacao' AND id > 1");
$empresas_aguardando = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM empresas WHERE status = 'ativo' AND id > 1");
$empresas_ativas = $stmt->fetchColumn();

$stmt = $db->query("SELECT COUNT(*) FROM usuarios WHERE tipo != 'admin_sistema'");
$total_usuarios = $stmt->fetchColumn();

// Empresas aguardando aprovação
$stmt = $db->query("
    SELECT e.*, 
           DATEDIFF(NOW(), e.data_fim_trial) as dias_expirado,
           (SELECT COUNT(*) FROM usuarios WHERE empresa_id = e.id) as total_usuarios
    FROM empresas e
    WHERE e.status = 'aguardando_aprovacao'
    AND e.id > 1
    ORDER BY e.data_fim_trial ASC
    LIMIT 10
");
$empresas_pendentes = $stmt->fetchAll();

// Empresas em trial próximas de expirar
$stmt = $db->query("
    SELECT e.*, 
           DATEDIFF(e.data_fim_trial, NOW()) as dias_restantes,
           (SELECT COUNT(*) FROM usuarios WHERE empresa_id = e.id) as total_usuarios
    FROM empresas e
    WHERE e.status = 'trial'
    AND e.id > 1
    ORDER BY e.data_fim_trial ASC
    LIMIT 10
");
$empresas_trial_expirando = $stmt->fetchAll();

// Últimas empresas cadastradas
$stmt = $db->query("
    SELECT e.*,
           (SELECT COUNT(*) FROM usuarios WHERE empresa_id = e.id) as total_usuarios
    FROM empresas e
    WHERE e.id > 1
    ORDER BY e.created_at DESC
    LIMIT 5
");
$ultimas_empresas = $stmt->fetchAll();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">🔧 Painel Administrativo</h1>
        <p class="page-subtitle">Gestão completa do sistema SalesFlow</p>
    </div>
</div>

<!-- Cards de Estatísticas -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                🏢
            </div>
        </div>
        <div class="metric-label">Total de Empresas</div>
        <div class="metric-value"><?php echo number_format($total_empresas, 0, ',', '.'); ?></div>
        <div class="metric-footer">Cadastradas no sistema</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                ⏳
            </div>
        </div>
        <div class="metric-label">Aguardando Aprovação</div>
        <div class="metric-value"><?php echo number_format($empresas_aguardando, 0, ',', '.'); ?></div>
        <div class="metric-footer">
            <a href="empresas.php?status=aguardando_aprovacao" style="color: inherit; text-decoration: underline;">
                Ver empresas →
            </a>
        </div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                🧪
            </div>
        </div>
        <div class="metric-label">Em Período Trial</div>
        <div class="metric-value"><?php echo number_format($empresas_trial, 0, ',', '.'); ?></div>
        <div class="metric-footer">1 dia de teste gratuito</div>
    </div>

    <div class="metric-card">
        <div class="metric-header">
            <div class="metric-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
                ✅
            </div>
        </div>
        <div class="metric-label">Empresas Ativas</div>
        <div class="metric-value"><?php echo number_format($empresas_ativas, 0, ',', '.'); ?></div>
        <div class="metric-footer">Aprovadas e operando</div>
    </div>
</div>

<!-- Empresas Aguardando Aprovação -->
<?php if (!empty($empresas_pendentes)): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">⚠️ Empresas Aguardando Aprovação</h2>
        <a href="empresas.php?status=aguardando_aprovacao" class="btn btn-secondary btn-sm">Ver todas</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>CNPJ/CPF</th>
                        <th>Email</th>
                        <th>Trial Expirou</th>
                        <th>Usuários</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($empresas_pendentes as $emp): ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($emp['razao_social']); ?></strong>
                            <?php if ($emp['nome_fantasia']): ?>
                                <br><small><?php echo htmlspecialchars($emp['nome_fantasia']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($emp['cnpj'] ?? $emp['cpf'] ?? '-'); ?></td>
                        <td><?php echo htmlspecialchars($emp['email']); ?></td>
                        <td>
                            <span class="badge badge-danger">
                                Há <?php echo $emp['dias_expirado']; ?> dia(s)
                            </span>
                        </td>
                        <td><?php echo $emp['total_usuarios']; ?></td>
                        <td>
                            <div class="btn-group">
                                <a href="empresas.php?acao=aprovar&id=<?php echo $emp['id']; ?>" 
                                   class="btn btn-sm btn-success" 
                                   onclick="return confirm('Aprovar esta empresa?')">
                                    ✅ Aprovar
                                </a>
                                <a href="empresas.php?acao=ver&id=<?php echo $emp['id']; ?>" 
                                   class="btn btn-sm btn-secondary">
                                    👁️ Ver
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Empresas em Trial -->
<?php if (!empty($empresas_trial_expirando)): ?>
<div class="card">
    <div class="card-header">
        <h2 class="card-title">🧪 Empresas em Período Trial</h2>
        <a href="empresas.php?status=trial" class="btn btn-secondary btn-sm">Ver todas</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>Email</th>
                        <th>Início Trial</th>
                        <th>Fim Trial</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($empresas_trial_expirando as $emp): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($emp['razao_social']); ?></strong></td>
                        <td><?php echo htmlspecialchars($emp['email']); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($emp['data_inicio_trial'])); ?></td>
                        <td><?php echo date('d/m/Y H:i', strtotime($emp['data_fim_trial'])); ?></td>
                        <td>
                            <?php if ($emp['dias_restantes'] > 0): ?>
                                <span class="badge badge-warning">
                                    <?php echo $emp['dias_restantes']; ?> dia(s) restante(s)
                                </span>
                            <?php else: ?>
                                <span class="badge badge-danger">Expirado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="empresas.php?acao=ver&id=<?php echo $emp['id']; ?>" 
                               class="btn btn-sm btn-secondary">
                                👁️ Ver
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Últimas Empresas Cadastradas -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">🆕 Últimas Empresas Cadastradas</h2>
        <a href="empresas.php" class="btn btn-secondary btn-sm">Ver todas</a>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Cadastro</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ultimas_empresas as $emp): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($emp['razao_social']); ?></strong></td>
                        <td><?php echo htmlspecialchars($emp['email']); ?></td>
                        <td>
                            <?php
                            $status_classes = [
                                'trial' => 'badge-warning',
                                'ativo' => 'badge-success',
                                'aguardando_aprovacao' => 'badge-danger',
                                'suspenso' => 'badge-secondary',
                                'cancelado' => 'badge-dark'
                            ];
                            $status_labels = [
                                'trial' => 'Trial',
                                'ativo' => 'Ativo',
                                'aguardando_aprovacao' => 'Aguardando',
                                'suspenso' => 'Suspenso',
                                'cancelado' => 'Cancelado'
                            ];
                            ?>
                            <span class="badge <?php echo $status_classes[$emp['status']] ?? 'badge-secondary'; ?>">
                                <?php echo $status_labels[$emp['status']] ?? $emp['status']; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($emp['created_at'])); ?></td>
                        <td>
                            <a href="empresas.php?acao=ver&id=<?php echo $emp['id']; ?>" 
                               class="btn btn-sm btn-secondary">
                                👁️ Ver
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

