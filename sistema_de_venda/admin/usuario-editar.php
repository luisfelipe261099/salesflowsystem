<?php
/**
 * Admin - Editar Usuário
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

$page_title = 'Editar Usuário';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = '';
$erro = '';
$usuario_id = (int)($_GET['id'] ?? 0);

if ($usuario_id <= 0) {
    header('Location: usuarios.php');
    exit;
}

// Buscar dados do usuário
$stmt = $db->prepare("
    SELECT u.*, e.razao_social, e.nome_fantasia
    FROM usuarios u
    LEFT JOIN empresas e ON u.empresa_id = e.id
    WHERE u.id = :id
");
$stmt->execute([':id' => $usuario_id]);
$usuario = $stmt->fetch();

if (!$usuario) {
    header('Location: usuarios.php');
    exit;
}

// Não permitir editar admin do sistema
if ($usuario['tipo'] === 'admin_sistema') {
    header('Location: usuarios.php');
    exit;
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        
        // Atualizar dados básicos
        $stmt = $db->prepare("
            UPDATE usuarios SET
                nome = :nome,
                email = :email,
                tipo = :tipo,
                is_admin_empresa = :is_admin_empresa,
                ativo = :ativo,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $tipo = $_POST['tipo'];
        $is_admin_empresa = ($tipo === 'admin_empresa') ? 1 : 0;
        
        $stmt->execute([
            ':nome' => $_POST['nome'],
            ':email' => $_POST['email'],
            ':tipo' => $tipo,
            ':is_admin_empresa' => $is_admin_empresa,
            ':ativo' => isset($_POST['ativo']) ? 1 : 0,
            ':id' => $usuario_id
        ]);
        
        // Atualizar senha se fornecida
        if (!empty($_POST['nova_senha'])) {
            if ($_POST['nova_senha'] !== $_POST['confirmar_senha']) {
                throw new Exception('As senhas não coincidem');
            }
            
            if (strlen($_POST['nova_senha']) < 6) {
                throw new Exception('A senha deve ter no mínimo 6 caracteres');
            }
            
            $stmt = $db->prepare("UPDATE usuarios SET senha = :senha WHERE id = :id");
            $stmt->execute([
                ':senha' => password_hash($_POST['nova_senha'], PASSWORD_DEFAULT),
                ':id' => $usuario_id
            ]);
        }
        
        $db->commit();
        $_SESSION['mensagem_sucesso'] = 'Usuário atualizado com sucesso!';
        header('Location: empresa-editar.php?id=' . $usuario['empresa_id']);
        exit;
        
    } catch(Exception $e) {
        $db->rollBack();
        $erro = $e->getMessage();
    }
}
?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">✏️ Editar Usuário</h1>
        <p class="page-subtitle"><?php echo htmlspecialchars($usuario['nome']); ?></p>
    </div>
    <div>
        <a href="empresa-editar.php?id=<?php echo $usuario['empresa_id']; ?>" class="btn btn-secondary">← Voltar</a>
    </div>
</div>

<!-- Informações -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">ℹ️ Informações</h2>
    </div>
    <div class="card-body">
        <div class="metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="metric-card">
                <div class="metric-label">Empresa</div>
                <div class="metric-value" style="font-size: 1.2rem;">
                    <?php echo htmlspecialchars($usuario['razao_social']); ?>
                </div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">Cadastrado em</div>
                <div class="metric-value" style="font-size: 1.2rem;">
                    <?php echo date('d/m/Y', strtotime($usuario['created_at'])); ?>
                </div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">Último acesso</div>
                <div class="metric-value" style="font-size: 1.2rem;">
                    <?php echo $usuario['ultimo_acesso'] ? date('d/m/Y H:i', strtotime($usuario['ultimo_acesso'])) : 'Nunca'; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Formulário -->
<form method="POST" class="form">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">👤 Dados do Usuário</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Nome Completo *</label>
                    <input type="text" name="nome" class="form-input" 
                           value="<?php echo htmlspecialchars($usuario['nome']); ?>" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-input" 
                           value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Tipo de Usuário *</label>
                    <select name="tipo" class="form-input" required>
                        <option value="vendedor" <?php echo $usuario['tipo'] === 'vendedor' ? 'selected' : ''; ?>>
                            Vendedor
                        </option>
                        <option value="admin_empresa" <?php echo $usuario['tipo'] === 'admin_empresa' ? 'selected' : ''; ?>>
                            Gestor/Administrador da Empresa
                        </option>
                    </select>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="ativo" value="1" 
                               <?php echo $usuario['ativo'] ? 'checked' : ''; ?>>
                        <span>Usuário ativo (pode fazer login)</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">🔒 Alterar Senha</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Nova Senha</label>
                    <input type="password" name="nova_senha" class="form-input" minlength="6">
                    <small class="form-help">Deixe em branco para manter a senha atual</small>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Confirmar Nova Senha</label>
                    <input type="password" name="confirmar_senha" class="form-input" minlength="6">
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">💾 Salvar Alterações</button>
        <a href="empresa-editar.php?id=<?php echo $usuario['empresa_id']; ?>" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

