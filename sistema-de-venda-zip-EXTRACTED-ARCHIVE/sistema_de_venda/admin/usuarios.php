<?php
/**
 * Admin - Gestão de Usuários
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

$page_title = 'Gestão de Usuários';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = '';
$erro = '';

// Processar ações
if (isset($_GET['acao'])) {
    $acao = $_GET['acao'];
    $id = $_GET['id'] ?? 0;
    
    if ($acao === 'bloquear' && $id > 0) {
        try {
            $stmt = $db->prepare("UPDATE usuarios SET ativo = 0 WHERE id = :id AND tipo != 'admin_sistema'");
            $stmt->execute([':id' => $id]);
            $mensagem = 'Usuário bloqueado com sucesso!';
        } catch(PDOException $e) {
            $erro = 'Erro ao bloquear usuário: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'desbloquear' && $id > 0) {
        try {
            $stmt = $db->prepare("UPDATE usuarios SET ativo = 1 WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $mensagem = 'Usuário desbloqueado com sucesso!';
        } catch(PDOException $e) {
            $erro = 'Erro ao desbloquear usuário: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'resetar_senha' && $id > 0) {
        try {
            $nova_senha = 'senha123'; // Senha padrão
            $senha_hash = password_hash($nova_senha, PASSWORD_BCRYPT);
            
            $stmt = $db->prepare("UPDATE usuarios SET senha = :senha WHERE id = :id AND tipo != 'admin_sistema'");
            $stmt->execute([
                ':senha' => $senha_hash,
                ':id' => $id
            ]);
            
            $mensagem = "Senha resetada para: <strong>$nova_senha</strong>";
        } catch(PDOException $e) {
            $erro = 'Erro ao resetar senha: ' . $e->getMessage();
        }
    }
}

// Filtros
$filtro_empresa = $_GET['empresa_id'] ?? '';
$filtro_tipo = $_GET['tipo'] ?? '';
$busca = $_GET['busca'] ?? '';

// Buscar usuários
$sql = "SELECT u.*, e.razao_social as empresa_nome
        FROM usuarios u
        LEFT JOIN empresas e ON u.empresa_id = e.id
        WHERE u.tipo != 'admin_sistema'";

$params = [];

if ($filtro_empresa) {
    $sql .= " AND u.empresa_id = :empresa_id";
    $params[':empresa_id'] = $filtro_empresa;
}

if ($filtro_tipo) {
    $sql .= " AND u.tipo = :tipo";
    $params[':tipo'] = $filtro_tipo;
}

if ($busca) {
    $sql .= " AND (u.nome LIKE :busca OR u.email LIKE :busca)";
    $params[':busca'] = "%$busca%";
}

$sql .= " ORDER BY u.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll();

// Buscar empresas para filtro
$stmt = $db->query("SELECT id, razao_social FROM empresas WHERE id > 1 ORDER BY razao_social");
$empresas = $stmt->fetchAll();
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo $mensagem; ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">👥 Gestão de Usuários</h1>
        <p class="page-subtitle">Gerencie todos os usuários do sistema</p>
    </div>
</div>

<!-- Filtros -->
<div class="card">
    <div class="card-body">
        <form method="GET" class="form-inline">
            <div class="form-group" style="margin-right: 16px;">
                <input type="text" name="busca" class="form-input" 
                       placeholder="Buscar usuário..." 
                       value="<?php echo htmlspecialchars($busca); ?>">
            </div>
            
            <div class="form-group" style="margin-right: 16px;">
                <select name="empresa_id" class="form-input">
                    <option value="">Todas as empresas</option>
                    <?php foreach ($empresas as $emp): ?>
                        <option value="<?php echo $emp['id']; ?>" 
                                <?php echo $filtro_empresa == $emp['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($emp['razao_social']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="form-group" style="margin-right: 16px;">
                <select name="tipo" class="form-input">
                    <option value="">Todos os tipos</option>
                    <option value="admin_empresa" <?php echo $filtro_tipo === 'admin_empresa' ? 'selected' : ''; ?>>Admin Empresa</option>
                    <option value="gerente" <?php echo $filtro_tipo === 'gerente' ? 'selected' : ''; ?>>Gerente</option>
                    <option value="vendedor" <?php echo $filtro_tipo === 'vendedor' ? 'selected' : ''; ?>>Vendedor</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary">🔍 Filtrar</button>
            
            <?php if ($busca || $filtro_empresa || $filtro_tipo): ?>
                <a href="usuarios.php" class="btn btn-secondary" style="margin-left: 8px;">Limpar</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Lista de Usuários -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Usuários Cadastrados (<?php echo count($usuarios); ?>)</h2>
    </div>
    <div class="card-body">
        <?php if (empty($usuarios)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">👥</div>
                <div class="empty-state-title">Nenhum usuário encontrado</div>
                <div class="empty-state-description">Ajuste os filtros ou aguarde novos cadastros</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Empresa</th>
                            <th>Tipo</th>
                            <th>Status</th>
                            <th>Cadastro</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $user): ?>
                        <tr>
                            <td><strong>#<?php echo $user['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($user['nome']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['empresa_nome'] ?? '-'); ?></td>
                            <td>
                                <?php
                                $tipo_labels = [
                                    'admin_empresa' => 'Admin Empresa',
                                    'gerente' => 'Gerente',
                                    'vendedor' => 'Vendedor'
                                ];
                                echo $tipo_labels[$user['tipo']] ?? $user['tipo'];
                                ?>
                            </td>
                            <td>
                                <?php if ($user['ativo']): ?>
                                    <span class="badge badge-success">Ativo</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Bloqueado</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                            <td>
                                <div class="btn-group">
                                    <?php if ($user['ativo']): ?>
                                        <a href="?acao=bloquear&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-warning"
                                           onclick="return confirm('Bloquear este usuário?')">
                                            🚫 Bloquear
                                        </a>
                                    <?php else: ?>
                                        <a href="?acao=desbloquear&id=<?php echo $user['id']; ?>" 
                                           class="btn btn-sm btn-success"
                                           onclick="return confirm('Desbloquear este usuário?')">
                                            ✅ Desbloquear
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="?acao=resetar_senha&id=<?php echo $user['id']; ?>" 
                                       class="btn btn-sm btn-secondary"
                                       onclick="return confirm('Resetar senha para senha123?')">
                                        🔑 Resetar Senha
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

