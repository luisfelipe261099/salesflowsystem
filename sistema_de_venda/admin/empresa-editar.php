<?php
/**
 * Admin - Editar Empresa
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

require_once __DIR__ . '/../classes/PlanoManager.php';

$page_title = 'Editar Empresa';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = '';
$erro = '';
$empresa_id = (int)($_GET['id'] ?? 0);

if ($empresa_id <= 1) {
    header('Location: empresas.php');
    exit;
}

$planoManager = new PlanoManager();

// Buscar dados da empresa
$stmt = $db->prepare("
    SELECT e.*,
           p.nome as plano_nome,
           p.preco_mensal as plano_preco,
           (SELECT COUNT(*) FROM usuarios WHERE empresa_id = e.id) as total_usuarios
    FROM empresas e
    LEFT JOIN planos p ON e.plano_id = p.id
    WHERE e.id = :id
");
$stmt->execute([':id' => $empresa_id]);
$empresa = $stmt->fetch();

if (!$empresa) {
    header('Location: empresas.php');
    exit;
}

// Buscar planos disponíveis
$planos = $db->query("SELECT * FROM planos WHERE ativo = 1 ORDER BY preco_mensal ASC")->fetchAll();

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $db->beginTransaction();
        
        // Atualizar dados da empresa
        $stmt = $db->prepare("
            UPDATE empresas SET
                razao_social = :razao_social,
                nome_fantasia = :nome_fantasia,
                email = :email,
                telefone = :telefone,
                cep = :cep,
                endereco = :endereco,
                numero = :numero,
                complemento = :complemento,
                bairro = :bairro,
                cidade = :cidade,
                estado = :estado,
                status = :status,
                tipo_conta = :tipo_conta,
                updated_at = NOW()
            WHERE id = :id
        ");
        
        $stmt->execute([
            ':razao_social' => $_POST['razao_social'],
            ':nome_fantasia' => $_POST['nome_fantasia'] ?? '',
            ':email' => $_POST['email'],
            ':telefone' => $_POST['telefone'] ?? '',
            ':cep' => $_POST['cep'] ?? '',
            ':endereco' => $_POST['endereco'] ?? '',
            ':numero' => $_POST['numero'] ?? '',
            ':complemento' => $_POST['complemento'] ?? '',
            ':bairro' => $_POST['bairro'] ?? '',
            ':cidade' => $_POST['cidade'] ?? '',
            ':estado' => $_POST['estado'] ?? '',
            ':status' => $_POST['status'],
            ':tipo_conta' => $_POST['tipo_conta'],
            ':id' => $empresa_id
        ]);
        
        // Verificar se mudou o plano
        $novo_plano_id = (int)$_POST['plano_id'];
        if ($novo_plano_id != $empresa['plano_id']) {
            $planoManager->atualizarPlano($empresa_id, $novo_plano_id, 'admin');
        }
        
        $db->commit();
        $_SESSION['mensagem_sucesso'] = 'Empresa atualizada com sucesso!';
        header('Location: empresas.php');
        exit;
        
    } catch(Exception $e) {
        $db->rollBack();
        $erro = 'Erro ao atualizar empresa: ' . $e->getMessage();
    }
}

// Buscar usuários da empresa
$stmt = $db->prepare("
    SELECT * FROM usuarios 
    WHERE empresa_id = :empresa_id 
    ORDER BY is_admin_empresa DESC, nome ASC
");
$stmt->execute([':empresa_id' => $empresa_id]);
$usuarios = $stmt->fetchAll();
?>

<?php if ($erro): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($erro); ?></div>
<?php endif; ?>

<div class="page-header">
    <div>
        <h1 class="page-title">✏️ Editar Empresa</h1>
        <p class="page-subtitle"><?php echo htmlspecialchars($empresa['razao_social']); ?></p>
    </div>
    <div>
        <a href="empresas.php" class="btn btn-secondary">← Voltar</a>
    </div>
</div>

<!-- Informações do Plano Atual -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">💎 Plano Atual</h2>
    </div>
    <div class="card-body">
        <div class="metrics-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));">
            <div class="metric-card">
                <div class="metric-label">Plano</div>
                <div class="metric-value" style="font-size: 1.5rem;"><?php echo htmlspecialchars($empresa['plano_nome']); ?></div>
                <div class="metric-footer">R$ <?php echo number_format($empresa['plano_preco'], 2, ',', '.'); ?>/mês</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">Usuários</div>
                <div class="metric-value" style="font-size: 1.5rem;">
                    <?php echo $empresa['total_usuarios']; ?> / 
                    <?php 
                    $plano_info = $planoManager->getPlano($empresa['plano_id']);
                    echo $plano_info['max_usuarios']; 
                    ?>
                </div>
                <div class="metric-footer">Usuários cadastrados</div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">Status</div>
                <div class="metric-value" style="font-size: 1.5rem;">
                    <?php
                    $status_labels = [
                        'trial' => '🧪 Trial',
                        'ativo' => '✅ Ativo',
                        'aguardando_aprovacao' => '⏳ Aguardando',
                        'suspenso' => '⏸️ Suspenso',
                        'cancelado' => '❌ Cancelado'
                    ];
                    echo $status_labels[$empresa['status']] ?? $empresa['status'];
                    ?>
                </div>
            </div>
            
            <div class="metric-card">
                <div class="metric-label">Tipo de Conta</div>
                <div class="metric-value" style="font-size: 1.5rem;">
                    <?php echo $empresa['tipo_conta'] === 'vendedor_autonomo' ? '👤 Autônomo' : '🏢 Empresa'; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Formulário de Edição -->
<form method="POST" class="form">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">📋 Dados da Empresa</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Razão Social / Nome Completo *</label>
                    <input type="text" name="razao_social" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['razao_social']); ?>" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Nome Fantasia / Apelido</label>
                    <input type="text" name="nome_fantasia" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['nome_fantasia'] ?? ''); ?>">
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['email']); ?>" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['telefone'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">CEP</label>
                    <input type="text" name="cep" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['cep'] ?? ''); ?>">
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Endereço</label>
                    <input type="text" name="endereco" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['endereco'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Número</label>
                    <input type="text" name="numero" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['numero'] ?? ''); ?>">
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Complemento</label>
                    <input type="text" name="complemento" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['complemento'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Bairro</label>
                    <input type="text" name="bairro" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['bairro'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Cidade</label>
                    <input type="text" name="cidade" class="form-input" 
                           value="<?php echo htmlspecialchars($empresa['cidade'] ?? ''); ?>">
                </div>

                <div class="form-group">
                    <label class="form-label">Estado</label>
                    <input type="text" name="estado" class="form-input" maxlength="2"
                           value="<?php echo htmlspecialchars($empresa['estado'] ?? ''); ?>">
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">💎 Plano e Configurações</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Plano *</label>
                    <select name="plano_id" class="form-input" required>
                        <?php foreach ($planos as $plano): ?>
                            <option value="<?php echo $plano['id']; ?>" 
                                    <?php echo $plano['id'] == $empresa['plano_id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($plano['nome']); ?> - 
                                R$ <?php echo number_format($plano['preco_mensal'], 2, ',', '.'); ?>/mês
                                (<?php echo $plano['max_usuarios']; ?> usuário<?php echo $plano['max_usuarios'] > 1 ? 's' : ''; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Tipo de Conta *</label>
                    <select name="tipo_conta" class="form-input" required>
                        <option value="vendedor_autonomo" <?php echo $empresa['tipo_conta'] === 'vendedor_autonomo' ? 'selected' : ''; ?>>
                            Vendedor Autônomo (sem área administrativa)
                        </option>
                        <option value="empresa" <?php echo $empresa['tipo_conta'] === 'empresa' ? 'selected' : ''; ?>>
                            Empresa (com área administrativa)
                        </option>
                    </select>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Status *</label>
                    <select name="status" class="form-input" required>
                        <option value="ativo" <?php echo $empresa['status'] === 'ativo' ? 'selected' : ''; ?>>Ativo</option>
                        <option value="trial" <?php echo $empresa['status'] === 'trial' ? 'selected' : ''; ?>>Trial</option>
                        <option value="aguardando_aprovacao" <?php echo $empresa['status'] === 'aguardando_aprovacao' ? 'selected' : ''; ?>>Aguardando Aprovação</option>
                        <option value="suspenso" <?php echo $empresa['status'] === 'suspenso' ? 'selected' : ''; ?>>Suspenso</option>
                        <option value="cancelado" <?php echo $empresa['status'] === 'cancelado' ? 'selected' : ''; ?>>Cancelado</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">💾 Salvar Alterações</button>
        <a href="empresas.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<!-- Usuários da Empresa -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">👥 Usuários (<?php echo count($usuarios); ?>)</h2>
        <a href="usuario-cadastrar.php?empresa_id=<?php echo $empresa_id; ?>" class="btn btn-primary btn-sm">
            ➕ Adicionar Usuário
        </a>
    </div>
    <div class="card-body">
        <?php if (empty($usuarios)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">👥</div>
                <div class="empty-state-title">Nenhum usuário cadastrado</div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Email</th>
                            <th>Tipo</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($usuario['nome']); ?></strong>
                                <?php if ($usuario['is_admin_empresa']): ?>
                                    <span class="badge badge-primary">Admin</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                            <td>
                                <?php
                                $tipos = [
                                    'admin_empresa' => 'Gestor',
                                    'vendedor' => 'Vendedor'
                                ];
                                echo $tipos[$usuario['tipo']] ?? $usuario['tipo'];
                                ?>
                            </td>
                            <td>
                                <span class="badge <?php echo $usuario['ativo'] ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $usuario['ativo'] ? 'Ativo' : 'Inativo'; ?>
                                </span>
                            </td>
                            <td>
                                <a href="usuario-editar.php?id=<?php echo $usuario['id']; ?>" class="btn btn-sm btn-secondary">
                                    ✏️ Editar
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

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

