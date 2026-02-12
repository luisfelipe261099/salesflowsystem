<?php
/**
 * Configurações - Configurações do Sistema
 */

$page_title = 'Configurações';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];
$usuario_id = $_SESSION['usuario_id'];

$mensagem = '';
$erro = '';

// Buscar dados da empresa
$stmt = $db->prepare("SELECT * FROM empresas WHERE id = :id");
$stmt->execute([':id' => $empresa_id]);
$empresa = $stmt->fetch();

// Buscar dados do usuário
$stmt = $db->prepare("SELECT * FROM usuarios WHERE id = :id");
$stmt->execute([':id' => $usuario_id]);
$usuario = $stmt->fetch();

// Processar atualização de perfil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao'])) {
    $acao = $_POST['acao'];
    
    if ($acao === 'atualizar_perfil') {
        $nome = trim($_POST['nome']);
        $email = trim($_POST['email']);
        $telefone = trim($_POST['telefone']);
        
        try {
            $stmt = $db->prepare("UPDATE usuarios SET nome = :nome, email = :email, telefone = :telefone WHERE id = :id");
            $stmt->execute([
                ':nome' => $nome,
                ':email' => $email,
                ':telefone' => $telefone,
                ':id' => $usuario_id
            ]);
            
            $mensagem = 'Perfil atualizado com sucesso!';
            
            // Recarregar dados
            $stmt = $db->prepare("SELECT * FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $usuario_id]);
            $usuario = $stmt->fetch();
            
        } catch(PDOException $e) {
            $erro = 'Erro ao atualizar perfil: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'alterar_senha') {
        $senha_atual = $_POST['senha_atual'];
        $senha_nova = $_POST['senha_nova'];
        $senha_confirma = $_POST['senha_confirma'];
        
        if ($senha_nova !== $senha_confirma) {
            $erro = 'As senhas não coincidem!';
        } elseif (strlen($senha_nova) < 6) {
            $erro = 'A senha deve ter no mínimo 6 caracteres!';
        } elseif (!password_verify($senha_atual, $usuario['senha'])) {
            $erro = 'Senha atual incorreta!';
        } else {
            try {
                $senha_hash = password_hash($senha_nova, PASSWORD_BCRYPT);
                $stmt = $db->prepare("UPDATE usuarios SET senha = :senha WHERE id = :id");
                $stmt->execute([
                    ':senha' => $senha_hash,
                    ':id' => $usuario_id
                ]);
                
                $mensagem = 'Senha alterada com sucesso!';
                
            } catch(PDOException $e) {
                $erro = 'Erro ao alterar senha: ' . $e->getMessage();
            }
        }
    }
    
    elseif ($acao === 'atualizar_empresa' && $_SESSION['usuario_tipo'] === 'admin_empresa') {
        $razao_social = trim($_POST['razao_social']);
        $nome_fantasia = trim($_POST['nome_fantasia']);
        $cnpj = trim($_POST['cnpj']);
        $telefone = trim($_POST['telefone']);
        $email = trim($_POST['email']);
        
        try {
            $stmt = $db->prepare("
                UPDATE empresas 
                SET razao_social = :razao_social,
                    nome_fantasia = :nome_fantasia,
                    cnpj = :cnpj,
                    telefone = :telefone,
                    email = :email
                WHERE id = :id
            ");
            $stmt->execute([
                ':razao_social' => $razao_social,
                ':nome_fantasia' => $nome_fantasia,
                ':cnpj' => $cnpj,
                ':telefone' => $telefone,
                ':email' => $email,
                ':id' => $empresa_id
            ]);
            
            $mensagem = 'Dados da empresa atualizados com sucesso!';
            
            // Recarregar dados
            $stmt = $db->prepare("SELECT * FROM empresas WHERE id = :id");
            $stmt->execute([':id' => $empresa_id]);
            $empresa = $stmt->fetch();
            
        } catch(PDOException $e) {
            $erro = 'Erro ao atualizar empresa: ' . $e->getMessage();
        }
    }
}
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($mensagem); ?></div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Configurações</h1>
        <p class="page-subtitle">Gerencie suas preferências e dados</p>
    </div>
</div>

<div class="settings-grid">
    <!-- Perfil do Usuário -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Meu Perfil</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="acao" value="atualizar_perfil">
                
                <div class="form-group">
                    <label class="form-label">Nome Completo</label>
                    <input type="text" name="nome" class="form-input" 
                           value="<?php echo htmlspecialchars($usuario['nome']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" 
                           value="<?php echo htmlspecialchars($usuario['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-input" 
                           value="<?php echo htmlspecialchars($usuario['telefone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Tipo de Usuário</label>
                    <input type="text" class="form-input" 
                           value="<?php 
                           $tipos = [
                               'admin_sistema' => 'Administrador do Sistema',
                               'admin_empresa' => 'Administrador da Empresa',
                               'gerente' => 'Gerente',
                               'vendedor' => 'Vendedor'
                           ];
                           echo $tipos[$usuario['tipo']] ?? $usuario['tipo'];
                           ?>" disabled>
                </div>
                
                <button type="submit" class="btn btn-primary">💾 Salvar Alterações</button>
            </form>
        </div>
    </div>

    <!-- Alterar Senha -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Alterar Senha</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="acao" value="alterar_senha">
                
                <div class="form-group">
                    <label class="form-label">Senha Atual</label>
                    <input type="password" name="senha_atual" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Nova Senha</label>
                    <input type="password" name="senha_nova" class="form-input" 
                           minlength="6" required>
                    <small class="form-help">Mínimo de 6 caracteres</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Confirmar Nova Senha</label>
                    <input type="password" name="senha_confirma" class="form-input" 
                           minlength="6" required>
                </div>
                
                <button type="submit" class="btn btn-primary">🔒 Alterar Senha</button>
            </form>
        </div>
    </div>

    <?php if ($_SESSION['usuario_tipo'] === 'admin_empresa'): ?>
    <!-- Dados da Empresa -->
    <div class="card" style="grid-column: 1 / -1;">
        <div class="card-header">
            <h2 class="card-title">Dados da Empresa</h2>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="acao" value="atualizar_empresa">
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Razão Social</label>
                        <input type="text" name="razao_social" class="form-input" 
                               value="<?php echo htmlspecialchars($empresa['razao_social']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Nome Fantasia</label>
                        <input type="text" name="nome_fantasia" class="form-input" 
                               value="<?php echo htmlspecialchars($empresa['nome_fantasia'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">CNPJ</label>
                        <input type="text" name="cnpj" class="form-input" 
                               value="<?php echo htmlspecialchars($empresa['cnpj']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Telefone</label>
                        <input type="text" name="telefone" class="form-input" 
                               value="<?php echo htmlspecialchars($empresa['telefone'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-input" 
                               value="<?php echo htmlspecialchars($empresa['email'] ?? ''); ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Status da Conta</label>
                    <input type="text" class="form-input" 
                           value="<?php 
                           $status_labels = [
                               'trial' => 'Período de Teste',
                               'ativo' => 'Ativo',
                               'suspenso' => 'Suspenso',
                               'cancelado' => 'Cancelado',
                               'aguardando_aprovacao' => 'Aguardando Aprovação'
                           ];
                           echo $status_labels[$empresa['status']] ?? $empresa['status'];
                           ?>" disabled>
                </div>
                
                <button type="submit" class="btn btn-primary">💾 Salvar Alterações</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

