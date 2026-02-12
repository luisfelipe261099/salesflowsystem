<?php
/**
 * Admin - Gestão de Planos
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

$page_title = 'Gestão de Planos';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = '';
$erro = '';

// Processar ações
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    
    if ($acao === 'atualizar_preco') {
        try {
            $plano_id = (int)$_POST['plano_id'];
            $novo_preco = (float)$_POST['preco_mensal'];
            
            $stmt = $db->prepare("UPDATE planos SET preco_mensal = :preco, updated_at = NOW() WHERE id = :id");
            $stmt->execute([
                ':preco' => $novo_preco,
                ':id' => $plano_id
            ]);
            
            $mensagem = 'Preço atualizado com sucesso!';
        } catch(Exception $e) {
            $erro = 'Erro ao atualizar preço: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'atualizar_limites') {
        try {
            $plano_id = (int)$_POST['plano_id'];
            
            $stmt = $db->prepare("
                UPDATE planos SET 
                    max_usuarios = :max_usuarios,
                    max_produtos = :max_produtos,
                    max_clientes = :max_clientes,
                    max_orcamentos_mes = :max_orcamentos_mes,
                    updated_at = NOW()
                WHERE id = :id
            ");
            
            $stmt->execute([
                ':max_usuarios' => (int)$_POST['max_usuarios'],
                ':max_produtos' => (int)$_POST['max_produtos'],
                ':max_clientes' => (int)$_POST['max_clientes'],
                ':max_orcamentos_mes' => (int)$_POST['max_orcamentos_mes'],
                ':id' => $plano_id
            ]);
            
            $mensagem = 'Limites atualizados com sucesso!';
        } catch(Exception $e) {
            $erro = 'Erro ao atualizar limites: ' . $e->getMessage();
        }
    }
    
    elseif ($acao === 'toggle_ativo') {
        try {
            $plano_id = (int)$_POST['plano_id'];
            $ativo = (int)$_POST['ativo'];
            
            $stmt = $db->prepare("UPDATE planos SET ativo = :ativo, updated_at = NOW() WHERE id = :id");
            $stmt->execute([
                ':ativo' => $ativo,
                ':id' => $plano_id
            ]);
            
            $mensagem = $ativo ? 'Plano ativado!' : 'Plano desativado!';
        } catch(Exception $e) {
            $erro = 'Erro ao alterar status: ' . $e->getMessage();
        }
    }
}

// Buscar planos
$planos = $db->query("SELECT * FROM planos ORDER BY preco_mensal ASC")->fetchAll();

// Buscar estatísticas de uso por plano
$stats = [];
foreach ($planos as $plano) {
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_empresas,
               SUM(CASE WHEN status = 'ativo' THEN 1 ELSE 0 END) as empresas_ativas
        FROM empresas 
        WHERE plano_id = :plano_id AND id > 1
    ");
    $stmt->execute([':plano_id' => $plano['id']]);
    $stats[$plano['id']] = $stmt->fetch();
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
        <h1 class="page-title">💎 Gestão de Planos</h1>
        <p class="page-subtitle">Configure preços, limites e recursos dos planos</p>
    </div>
</div>

<!-- Cards de Planos -->
<div class="metrics-grid">
    <?php foreach ($planos as $plano): ?>
        <div class="card">
            <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h2 class="card-title" style="color: white; margin: 0;">
                    <?php echo htmlspecialchars($plano['nome']); ?>
                </h2>
                <div style="font-size: 2rem; font-weight: bold;">
                    R$ <?php echo number_format($plano['preco_mensal'], 2, ',', '.'); ?>
                    <small style="font-size: 0.8rem; font-weight: normal;">/mês</small>
                </div>
            </div>
            <div class="card-body">
                <!-- Estatísticas -->
                <div style="margin-bottom: 16px; padding: 12px; background: #f5f5f7; border-radius: 8px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span>Total de Empresas:</span>
                        <strong><?php echo $stats[$plano['id']]['total_empresas']; ?></strong>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>Empresas Ativas:</span>
                        <strong style="color: #34c759;"><?php echo $stats[$plano['id']]['empresas_ativas']; ?></strong>
                    </div>
                </div>

                <!-- Limites -->
                <div style="margin-bottom: 16px;">
                    <h3 style="font-size: 0.9rem; font-weight: 600; margin-bottom: 8px;">Limites:</h3>
                    <ul style="list-style: none; padding: 0; margin: 0;">
                        <li style="padding: 4px 0;">👥 <?php echo number_format($plano['max_usuarios']); ?> usuários</li>
                        <li style="padding: 4px 0;">📦 <?php echo number_format($plano['max_produtos']); ?> produtos</li>
                        <li style="padding: 4px 0;">👤 <?php echo number_format($plano['max_clientes']); ?> clientes</li>
                        <li style="padding: 4px 0;">📋 <?php echo number_format($plano['max_orcamentos_mes']); ?> orçamentos/mês</li>
                    </ul>
                </div>

                <!-- Status -->
                <div style="margin-bottom: 16px;">
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="acao" value="toggle_ativo">
                        <input type="hidden" name="plano_id" value="<?php echo $plano['id']; ?>">
                        <input type="hidden" name="ativo" value="<?php echo $plano['ativo'] ? 0 : 1; ?>">
                        <button type="submit" class="btn btn-sm <?php echo $plano['ativo'] ? 'btn-success' : 'btn-secondary'; ?>" 
                                style="width: 100%;">
                            <?php echo $plano['ativo'] ? '✅ Ativo' : '❌ Inativo'; ?>
                        </button>
                    </form>
                </div>

                <!-- Botões de Ação -->
                <div style="display: flex; gap: 8px;">
                    <button onclick="editarPreco(<?php echo $plano['id']; ?>, '<?php echo $plano['nome']; ?>', <?php echo $plano['preco_mensal']; ?>)" 
                            class="btn btn-sm btn-primary" style="flex: 1;">
                        💰 Preço
                    </button>
                    <button onclick="editarLimites(<?php echo $plano['id']; ?>, '<?php echo $plano['nome']; ?>', <?php echo $plano['max_usuarios']; ?>, <?php echo $plano['max_produtos']; ?>, <?php echo $plano['max_clientes']; ?>, <?php echo $plano['max_orcamentos_mes']; ?>)" 
                            class="btn btn-sm btn-secondary" style="flex: 1;">
                        📊 Limites
                    </button>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Modal Editar Preço -->
<div id="modalPreco" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div class="card" style="width: 90%; max-width: 500px; margin: 0;">
        <div class="card-header">
            <h2 class="card-title" id="modalPrecoTitulo">Editar Preço</h2>
        </div>
        <form method="POST">
            <div class="card-body">
                <input type="hidden" name="acao" value="atualizar_preco">
                <input type="hidden" name="plano_id" id="modalPrecoId">
                
                <div class="form-group">
                    <label class="form-label">Preço Mensal (R$)</label>
                    <input type="number" name="preco_mensal" id="modalPrecoValor" 
                           class="form-input" step="0.01" min="0" required>
                </div>
            </div>
            <div class="card-footer" style="display: flex; gap: 8px; justify-content: flex-end;">
                <button type="button" onclick="fecharModal('modalPreco')" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">💾 Salvar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Editar Limites -->
<div id="modalLimites" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
    <div class="card" style="width: 90%; max-width: 500px; margin: 0;">
        <div class="card-header">
            <h2 class="card-title" id="modalLimitesTitulo">Editar Limites</h2>
        </div>
        <form method="POST">
            <div class="card-body">
                <input type="hidden" name="acao" value="atualizar_limites">
                <input type="hidden" name="plano_id" id="modalLimitesId">
                
                <div class="form-grid">
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Máximo de Usuários</label>
                        <input type="number" name="max_usuarios" id="modalLimitesUsuarios" 
                               class="form-input" min="1" required>
                    </div>
                    
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Máximo de Produtos</label>
                        <input type="number" name="max_produtos" id="modalLimitesProdutos" 
                               class="form-input" min="0" required>
                    </div>
                    
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Máximo de Clientes</label>
                        <input type="number" name="max_clientes" id="modalLimitesClientes" 
                               class="form-input" min="0" required>
                    </div>
                    
                    <div class="form-group" style="grid-column: span 2;">
                        <label class="form-label">Máximo de Orçamentos/Mês</label>
                        <input type="number" name="max_orcamentos_mes" id="modalLimitesOrcamentos" 
                               class="form-input" min="0" required>
                    </div>
                </div>
            </div>
            <div class="card-footer" style="display: flex; gap: 8px; justify-content: flex-end;">
                <button type="button" onclick="fecharModal('modalLimites')" class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">💾 Salvar</button>
            </div>
        </form>
    </div>
</div>

<script>
function editarPreco(id, nome, preco) {
    document.getElementById('modalPrecoId').value = id;
    document.getElementById('modalPrecoTitulo').textContent = 'Editar Preço - ' + nome;
    document.getElementById('modalPrecoValor').value = preco;
    document.getElementById('modalPreco').style.display = 'flex';
}

function editarLimites(id, nome, usuarios, produtos, clientes, orcamentos) {
    document.getElementById('modalLimitesId').value = id;
    document.getElementById('modalLimitesTitulo').textContent = 'Editar Limites - ' + nome;
    document.getElementById('modalLimitesUsuarios').value = usuarios;
    document.getElementById('modalLimitesProdutos').value = produtos;
    document.getElementById('modalLimitesClientes').value = clientes;
    document.getElementById('modalLimitesOrcamentos').value = orcamentos;
    document.getElementById('modalLimites').style.display = 'flex';
}

function fecharModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// Fechar modal ao clicar fora
document.getElementById('modalPreco').addEventListener('click', function(e) {
    if (e.target === this) fecharModal('modalPreco');
});

document.getElementById('modalLimites').addEventListener('click', function(e) {
    if (e.target === this) fecharModal('modalLimites');
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

