<?php
/**
 * Admin - Cadastrar Usuário
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

require_once __DIR__ . '/../classes/PlanoManager.php';

$page_title = 'Cadastrar Usuário';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = '';
$erro = '';
$empresa_id = (int)($_GET['empresa_id'] ?? 0);

// Se não especificou empresa, buscar todas
if ($empresa_id > 0) {
    $stmt = $db->prepare("SELECT * FROM empresas WHERE id = :id");
    $stmt->execute([':id' => $empresa_id]);
    $empresa_selecionada = $stmt->fetch();
    
    if (!$empresa_selecionada) {
        header('Location: empresas.php');
        exit;
    }
}

// Buscar todas as empresas para o select
$empresas = $db->query("SELECT id, razao_social, nome_fantasia FROM empresas WHERE id > 1 ORDER BY razao_social ASC")->fetchAll();

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $empresa_id = (int)$_POST['empresa_id'];
        
        // Verificar limite de usuários do plano
        $planoManager = new PlanoManager();
        $pode_adicionar = $planoManager->podeAdicionarUsuario($empresa_id);
        
        if (!$pode_adicionar['success']) {
            throw new Exception($pode_adicionar['error']);
        }
        
        // Validar senha
        if ($_POST['senha'] !== $_POST['confirmar_senha']) {
            throw new Exception('As senhas não coincidem');
        }
        
        if (strlen($_POST['senha']) < 6) {
            throw new Exception('A senha deve ter no mínimo 6 caracteres');
        }
        
        // Verificar se email já existe
        $stmt = $db->prepare("SELECT id FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $_POST['email']]);
        if ($stmt->fetch()) {
            throw new Exception('Este email já está cadastrado');
        }
        
        // Inserir usuário
        $stmt = $db->prepare("
            INSERT INTO usuarios (
                empresa_id, nome, email, senha, tipo, is_admin_empresa, ativo, created_at
            ) VALUES (
                :empresa_id, :nome, :email, :senha, :tipo, :is_admin_empresa, :ativo, NOW()
            )
        ");
        
        $tipo = $_POST['tipo'];
        $is_admin_empresa = ($tipo === 'admin_empresa') ? 1 : 0;
        
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':nome' => $_POST['nome'],
            ':email' => $_POST['email'],
            ':senha' => password_hash($_POST['senha'], PASSWORD_DEFAULT),
            ':tipo' => $tipo,
            ':is_admin_empresa' => $is_admin_empresa,
            ':ativo' => isset($_POST['ativo']) ? 1 : 0
        ]);
        
        $_SESSION['mensagem_sucesso'] = 'Usuário cadastrado com sucesso!';
        header('Location: empresa-editar.php?id=' . $empresa_id);
        exit;
        
    } catch(Exception $e) {
        $erro = $e->getMessage();
    }
}
?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">➕ Cadastrar Usuário</h1>
        <p class="page-subtitle">Adicione um novo usuário ao sistema</p>
    </div>
    <div>
        <?php if ($empresa_id > 0): ?>
            <a href="empresa-editar.php?id=<?php echo $empresa_id; ?>" class="btn btn-secondary">← Voltar</a>
        <?php else: ?>
            <a href="usuarios.php" class="btn btn-secondary">← Voltar</a>
        <?php endif; ?>
    </div>
</div>

<form method="POST" class="form">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">👤 Dados do Usuário</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <!-- Empresa -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Empresa *</label>
                    <?php if ($empresa_id > 0): ?>
                        <input type="text" class="form-input" 
                               value="<?php echo htmlspecialchars($empresa_selecionada['razao_social']); ?>" 
                               readonly>
                        <input type="hidden" name="empresa_id" value="<?php echo $empresa_id; ?>">
                    <?php else: ?>
                        <select name="empresa_id" class="form-input" required>
                            <option value="">Selecione a empresa...</option>
                            <?php foreach ($empresas as $emp): ?>
                                <option value="<?php echo $emp['id']; ?>">
                                    <?php echo htmlspecialchars($emp['razao_social']); ?>
                                    <?php if ($emp['nome_fantasia']): ?>
                                        (<?php echo htmlspecialchars($emp['nome_fantasia']); ?>)
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                </div>

                <!-- Nome -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Nome Completo *</label>
                    <input type="text" name="nome" class="form-input" required>
                </div>

                <!-- Email -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-input" required>
                </div>

                <!-- Tipo -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Tipo de Usuário *</label>
                    <select name="tipo" class="form-input" required>
                        <option value="vendedor">Vendedor</option>
                        <option value="admin_empresa">Gestor/Administrador da Empresa</option>
                    </select>
                    <small class="form-help">
                        Gestor tem acesso à área administrativa (se o plano permitir)
                    </small>
                </div>

                <!-- Senha -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Senha *</label>
                    <input type="password" name="senha" class="form-input" required minlength="6">
                    <small class="form-help">Mínimo de 6 caracteres</small>
                </div>

                <!-- Confirmar Senha -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Confirmar Senha *</label>
                    <input type="password" name="confirmar_senha" class="form-input" required minlength="6">
                </div>

                <!-- Ativo -->
                <div class="form-group" style="grid-column: span 2;">
                    <label style="display: flex; align-items: center; gap: 8px;">
                        <input type="checkbox" name="ativo" value="1" checked>
                        <span>Usuário ativo (pode fazer login)</span>
                    </label>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">✅ Cadastrar Usuário</button>
        <?php if ($empresa_id > 0): ?>
            <a href="empresa-editar.php?id=<?php echo $empresa_id; ?>" class="btn btn-secondary">Cancelar</a>
        <?php else: ?>
            <a href="usuarios.php" class="btn btn-secondary">Cancelar</a>
        <?php endif; ?>
    </div>
</form>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

