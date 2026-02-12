<?php
/**
 * Admin - Gestão de Empresas
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

$page_title = 'Gestão de Empresas';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = $_SESSION['mensagem_sucesso'] ?? '';
unset($_SESSION['mensagem_sucesso']);
$erro = '';

// Processar ações
if (isset($_GET['acao'])) {
    $acao = $_GET['acao'];
    $id = $_GET['id'] ?? 0;
    
    if ($acao === 'aprovar' && $id > 1) {
        try {
            $stmt = $db->prepare("
                UPDATE empresas 
                SET status = 'ativo',
                    aprovado_por = :admin_id,
                    data_aprovacao = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                ':admin_id' => $_SESSION['usuario_id'],
                ':id' => $id
            ]);
            
            $mensagem = 'Empresa aprovada com sucesso!';
        } catch(PDOException $e) {
            $erro = 'Erro ao aprovar empresa: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'suspender' && $id > 1) {
        try {
            $stmt = $db->prepare("UPDATE empresas SET status = 'suspenso' WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $mensagem = 'Empresa suspensa com sucesso!';
        } catch(PDOException $e) {
            $erro = 'Erro ao suspender empresa: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'reativar' && $id > 1) {
        try {
            $stmt = $db->prepare("UPDATE empresas SET status = 'ativo' WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $mensagem = 'Empresa reativada com sucesso!';
        } catch(PDOException $e) {
            $erro = 'Erro ao reativar empresa: ' . $e->getMessage();
        }
    }
}

// Filtros
$filtro_status = $_GET['status'] ?? '';
$busca = $_GET['busca'] ?? '';

// Buscar empresas
$sql = "SELECT e.*,
        (SELECT COUNT(*) FROM usuarios WHERE empresa_id = e.id) as total_usuarios,
        (SELECT COUNT(*) FROM vendas WHERE empresa_id = e.id) as total_vendas,
        (SELECT SUM(total) FROM vendas WHERE empresa_id = e.id AND status = 'pago') as faturamento_total,
        u.nome as aprovado_por_nome
        FROM empresas e
        LEFT JOIN usuarios u ON e.aprovado_por = u.id
        WHERE e.id > 1";

$params = [];

if ($filtro_status) {
    $sql .= " AND e.status = :status";
    $params[':status'] = $filtro_status;
}

if ($busca) {
    $sql .= " AND (e.razao_social LIKE :busca OR e.nome_fantasia LIKE :busca OR e.cnpj LIKE :busca OR e.email LIKE :busca)";
    $params[':busca'] = "%$busca%";
}

$sql .= " ORDER BY e.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$empresas = $stmt->fetchAll();
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($mensagem); ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">🏢 Gestão de Empresas</h1>
        <p class="page-subtitle">Gerencie todas as empresas cadastradas no sistema</p>
    </div>
    <div>
        <a href="empresa-cadastrar.php" class="btn btn-primary">➕ Cadastrar Empresa</a>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-body">
        <form method="GET" class="form-inline">
            <div class="form-group" style="margin-right: 16px;">
                <input type="text" name="busca" class="form-input" 
                       placeholder="Buscar empresa..." 
                       value="<?php echo htmlspecialchars($busca); ?>">
            </div>
            
            <div class="form-group" style="margin-right: 16px;">
                <select name="status" class="form-input">
                    <option value="">Todos os status</option>
                    <option value="trial" <?php echo $filtro_status === 'trial' ? 'selected' : ''; ?>>Trial</option>
                    <option value="aguardando_aprovacao" <?php echo $filtro_status === 'aguardando_aprovacao' ? 'selected' : ''; ?>>Aguardando Aprovação</option>
                    <option value="ativo" <?php echo $filtro_status === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                    <option value="suspenso" <?php echo $filtro_status === 'suspenso' ? 'selected' : ''; ?>>Suspenso</option>
                    <option value="cancelado" <?php echo $filtro_status === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
            
            <?php if ($busca || $filtro_status): ?>
                <a href="empresas.php" class="btn btn-secondary" style="margin-left: 8px;">Limpar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Lista de Empresas -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Empresas Cadastradas (<?php echo count($empresas); ?>)</h2>
    </div>
    <div class="card-body">
        <?php if (empty($empresas)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">🏢</div>
                <div class="empty-state-title">Nenhuma empresa encontrada</div>
                <div class="empty-state-description">Ajuste os filtros ou aguarde novos cadastros</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Empresa</th>
                            <th>CNPJ/CPF</th>
                            <th>Email</th>
                            <th>Status</th>
                            <th>Usuários</th>
                            <th>Vendas</th>
                            <th>Faturamento</th>
                            <th>Cadastro</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($empresas as $emp): ?>
                        <tr>
                            <td><strong>#<?php echo $emp['id']; ?></strong></td>
                            <td>
                                <strong><?php echo htmlspecialchars($emp['razao_social']); ?></strong>
                                <?php if ($emp['nome_fantasia']): ?>
                                    <br><small><?php echo htmlspecialchars($emp['nome_fantasia']); ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($emp['cnpj'] ?? $emp['cpf'] ?? '-'); ?></td>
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
                            <td><?php echo $emp['total_usuarios']; ?></td>
                            <td><?php echo $emp['total_vendas']; ?></td>
                            <td><?php echo formatarMoeda($emp['faturamento_total'] ?? 0); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($emp['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <?php if ($emp['status'] === 'aguardando_aprovacao'): ?>
                                        <a href="?acao=aprovar&id=<?php echo $emp['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Aprovar esta empresa?')">
                                            ✅ Aprovar
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($emp['status'] === 'ativo'): ?>
                                        <a href="?acao=suspender&id=<?php echo $emp['id']; ?>" 
                                           class="btn btn-sm btn-warning"
                                           onclick="return confirm('Suspender esta empresa?')">
                                            ⏸️ Suspender
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($emp['status'] === 'suspenso'): ?>
                                        <a href="?acao=reativar&id=<?php echo $emp['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Reativar esta empresa?')">
                                            ▶️ Reativar
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="empresa-editar.php?id=<?php echo $emp['id']; ?>"
                                       class="btn btn-sm btn-secondary">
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

