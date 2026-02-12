<?php
/**
 * Clientes
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Clientes';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];
$usuario_id = $_SESSION['usuario_id'];

$acao = $_GET['acao'] ?? 'listar';
$mensagem = '';
$erro = '';

// Deletar cliente
if ($acao === 'deletar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    
    try {
        $stmt = $db->prepare("UPDATE clientes SET ativo = FALSE WHERE id = :id AND empresa_id = :empresa_id");
        $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
        
        logAtividade($empresa_id, $usuario_id, 'deletar', 'clientes', "Cliente #$id desativado");
        
        $mensagem = 'Cliente desativado com sucesso!';
        $acao = 'listar';
    } catch(PDOException $e) {
        $erro = 'Erro ao desativar cliente: ' . $e->getMessage();
    }
}

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($acao, ['novo', 'editar'])) {
    try {
        $dados = [
            'tipo_pessoa' => $_POST['tipo_pessoa'],
            'nome' => $_POST['nome'],
            'razao_social' => $_POST['razao_social'] ?? null,
            'cpf' => $_POST['tipo_pessoa'] === 'fisica' ? preg_replace('/[^0-9]/', '', $_POST['cpf']) : null,
            'cnpj' => $_POST['tipo_pessoa'] === 'juridica' ? preg_replace('/[^0-9]/', '', $_POST['cnpj']) : null,
            'email' => $_POST['email'] ?? null,
            'telefone' => $_POST['telefone'] ?? null,
            'celular' => $_POST['celular'] ?? null,
            'cep' => $_POST['cep'] ?? null,
            'logradouro' => $_POST['logradouro'] ?? null,
            'numero' => $_POST['numero'] ?? null,
            'complemento' => $_POST['complemento'] ?? null,
            'bairro' => $_POST['bairro'] ?? null,
            'cidade' => $_POST['cidade'] ?? null,
            'estado' => $_POST['estado'] ?? null,
            'observacoes' => $_POST['observacoes'] ?? null
        ];
        
        if ($acao === 'novo') {
            $sql = "INSERT INTO clientes (empresa_id, tipo_pessoa, nome, razao_social, cpf, cnpj, email, telefone, celular,
                    cep, logradouro, numero, complemento, bairro, cidade, estado, observacoes)
                    VALUES (:empresa_id, :tipo_pessoa, :nome, :razao_social, :cpf, :cnpj, :email, :telefone, :celular,
                    :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :estado, :observacoes)";
            
            $stmt = $db->prepare($sql);
            $stmt->execute(array_merge([':empresa_id' => $empresa_id], $dados));
            
            logAtividade($empresa_id, $usuario_id, 'criar', 'clientes', "Cliente {$dados['nome']} criado");
            
            $mensagem = 'Cliente cadastrado com sucesso!';
        } else {
            $id = (int)$_POST['id'];
            
            $sql = "UPDATE clientes SET tipo_pessoa = :tipo_pessoa, nome = :nome, razao_social = :razao_social,
                    cpf = :cpf, cnpj = :cnpj, email = :email, telefone = :telefone, celular = :celular,
                    cep = :cep, logradouro = :logradouro, numero = :numero, complemento = :complemento,
                    bairro = :bairro, cidade = :cidade, estado = :estado, observacoes = :observacoes
                    WHERE id = :id AND empresa_id = :empresa_id";
            
            $stmt = $db->prepare($sql);
            $stmt->execute(array_merge($dados, [':id' => $id, ':empresa_id' => $empresa_id]));
            
            logAtividade($empresa_id, $usuario_id, 'editar', 'clientes', "Cliente {$dados['nome']} editado");
            
            $mensagem = 'Cliente atualizado com sucesso!';
        }
        
        $acao = 'listar';
    } catch(PDOException $e) {
        $erro = 'Erro ao salvar cliente: ' . $e->getMessage();
    }
}

// Listar clientes
if ($acao === 'listar') {
    $busca = $_GET['busca'] ?? '';
    
    $sql = "SELECT * FROM clientes WHERE empresa_id = :empresa_id AND ativo = TRUE";
    $params = [':empresa_id' => $empresa_id];
    
    if ($busca) {
        $sql .= " AND (nome LIKE :busca OR razao_social LIKE :busca OR email LIKE :busca OR cpf LIKE :busca OR cnpj LIKE :busca)";
        $params[':busca'] = "%$busca%";
    }
    
    $sql .= " ORDER BY nome ASC";
    
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $clientes = $stmt->fetchAll();
}

// Buscar cliente para edição
$cliente = null;
if ($acao === 'editar' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $db->prepare("SELECT * FROM clientes WHERE id = :id AND empresa_id = :empresa_id");
    $stmt->execute([':id' => $id, ':empresa_id' => $empresa_id]);
    $cliente = $stmt->fetch();
    
    if (!$cliente) {
        header('Location: clientes.php');
        exit;
    }
}
?>

<?php if ($mensagem): ?>
    <div class="alert alert-success" style="margin-bottom: 20px;">
        ✅ <?php echo htmlspecialchars($mensagem); ?>
    </div>
<?php endif; ?>

<?php if ($erro): ?>
    <div class="alert alert-error" style="margin-bottom: 20px;">
        ❌ <?php echo htmlspecialchars($erro); ?>
    </div>
<?php endif; ?>

<?php if ($acao === 'listar'): ?>

<div class="page-header">
    <div>
        <h1 class="page-title">Clientes</h1>
        <p class="page-subtitle">Gerencie seus clientes</p>
    </div>
    <div class="page-actions">
        <a href="clientes.php?acao=novo" class="btn btn-primary">
            <span class="icon">➕</span>
            Novo Cliente
        </a>
    </div>
</div>

<!-- Busca -->
<div class="card" style="margin-bottom: 24px;">
    <div class="card-body">
        <form method="GET" action="">
            <div class="search-form">
                <input type="search" name="busca" placeholder="Buscar por nome, email, CPF ou CNPJ..."
                       class="form-input" value="<?php echo htmlspecialchars($busca); ?>" style="flex: 1;">
                <button type="submit" class="btn btn-secondary">🔍 Buscar</button>
                <a href="clientes.php" class="btn btn-outline">✖️ Limpar</a>
            </div>
        </form>
    </div>
</div>

<style>
.search-form {
    display: flex;
    gap: 12px;
}

@media (max-width: 768px) {
    .search-form {
        flex-direction: column;
    }

    .search-form input {
        width: 100%;
    }

    .search-form button,
    .search-form a {
        width: 100%;
        justify-content: center;
    }
}
</style>

<!-- Lista de Clientes -->
<div class="card">
    <div class="card-body">
        <?php if (empty($clientes)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">👥</div>
                <div class="empty-state-title">Nenhum cliente encontrado</div>
                <div class="empty-state-description">
                    <?php if ($busca): ?>
                        Tente ajustar os termos de busca
                    <?php else: ?>
                        Cadastre seu primeiro cliente para começar
                    <?php endif; ?>
                </div>
                <a href="clientes.php?acao=novo" class="btn btn-primary">Cadastrar Cliente</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nome</th>
                            <th>Tipo</th>
                            <th>CPF/CNPJ</th>
                            <th>Email</th>
                            <th>Telefone</th>
                            <th>Cidade</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($clientes as $cli): ?>
                        <tr>
                            <td data-label="Nome"><strong><?php echo htmlspecialchars($cli['razao_social'] ?? $cli['nome']); ?></strong></td>
                            <td data-label="Tipo">
                                <span class="badge <?php echo $cli['tipo_pessoa'] === 'juridica' ? 'badge-primary' : 'badge-secondary'; ?>">
                                    <?php echo $cli['tipo_pessoa'] === 'juridica' ? 'PJ' : 'PF'; ?>
                                </span>
                            </td>
                            <td data-label="CPF/CNPJ">
                                <?php
                                if ($cli['tipo_pessoa'] === 'juridica' && $cli['cnpj']) {
                                    echo formatarCNPJ($cli['cnpj']);
                                } elseif ($cli['tipo_pessoa'] === 'fisica' && $cli['cpf']) {
                                    echo formatarCPF($cli['cpf']);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td data-label="Email"><?php echo htmlspecialchars($cli['email'] ?? '-'); ?></td>
                            <td data-label="Telefone"><?php echo htmlspecialchars($cli['celular'] ?? $cli['telefone'] ?? '-'); ?></td>
                            <td data-label="Cidade"><?php echo htmlspecialchars($cli['cidade'] ?? '-'); ?></td>
                            <td>
                                <div class="action-buttons">
                                    <a href="clientes.php?acao=editar&id=<?php echo $cli['id']; ?>"
                                       class="btn btn-sm btn-outline" title="Editar">
                                        ✏️ Editar
                                    </a>
                                    <a href="clientes.php?acao=deletar&id=<?php echo $cli['id']; ?>"
                                       class="btn btn-sm btn-danger" title="Desativar"
                                       onclick="return confirm('Tem certeza que deseja desativar este cliente?')">
                                        🗑️ Deletar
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

<?php elseif ($acao === 'novo' || $acao === 'editar'): ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?php echo $acao === 'novo' ? 'Novo Cliente' : 'Editar Cliente'; ?></h1>
        <p class="page-subtitle">Preencha os dados do cliente</p>
    </div>
</div>

<form method="POST" action="">
    <?php if ($cliente): ?>
        <input type="hidden" name="id" value="<?php echo $cliente['id']; ?>">
    <?php endif; ?>
    
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Informações Básicas</h3>
        </div>
        <div class="card-body">
            <div class="form-group">
                <label class="form-label">Tipo de Pessoa *</label>
                <div class="radio-group">
                    <label class="radio-label">
                        <input type="radio" name="tipo_pessoa" value="juridica" 
                               <?php echo (!$cliente || $cliente['tipo_pessoa'] === 'juridica') ? 'checked' : ''; ?>
                               onchange="toggleTipoPessoa()">
                        <span>Pessoa Jurídica</span>
                    </label>
                    <label class="radio-label">
                        <input type="radio" name="tipo_pessoa" value="fisica"
                               <?php echo ($cliente && $cliente['tipo_pessoa'] === 'fisica') ? 'checked' : ''; ?>
                               onchange="toggleTipoPessoa()">
                        <span>Pessoa Física</span>
                    </label>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Nome / Nome Fantasia *</label>
                    <input type="text" name="nome" class="form-input" required
                           value="<?php echo htmlspecialchars($cliente['nome'] ?? ''); ?>">
                </div>
                
                <div class="form-group" id="grupoRazaoSocial">
                    <label class="form-label">Razão Social</label>
                    <input type="text" name="razao_social" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['razao_social'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group" id="grupoCNPJ">
                    <label class="form-label">CNPJ *</label>
                    <input type="text" name="cnpj" class="form-input" id="inputCNPJ"
                           value="<?php echo $cliente['cnpj'] ? formatarCNPJ($cliente['cnpj']) : ''; ?>">
                </div>
                
                <div class="form-group" id="grupoCPF" style="display: none;">
                    <label class="form-label">CPF *</label>
                    <input type="text" name="cpf" class="form-input" id="inputCPF"
                           value="<?php echo $cliente['cpf'] ? formatarCPF($cliente['cpf']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['email'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Telefone</label>
                    <input type="tel" name="telefone" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['telefone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Celular</label>
                    <input type="tel" name="celular" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['celular'] ?? ''); ?>">
                </div>
            </div>
        </div>
    </div>
    
    <div class="card" style="margin-top: 24px;">
        <div class="card-header">
            <h3 class="card-title">Endereço</h3>
        </div>
        <div class="card-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">CEP</label>
                    <input type="text" name="cep" class="form-input" id="cep"
                           value="<?php echo htmlspecialchars($cliente['cep'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Logradouro</label>
                    <input type="text" name="logradouro" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['logradouro'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Número</label>
                    <input type="text" name="numero" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['numero'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Complemento</label>
                    <input type="text" name="complemento" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['complemento'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Bairro</label>
                    <input type="text" name="bairro" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['bairro'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Cidade</label>
                    <input type="text" name="cidade" class="form-input"
                           value="<?php echo htmlspecialchars($cliente['cidade'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-input">
                        <option value="">Selecione...</option>
                        <?php
                        $estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
                        foreach ($estados as $uf) {
                            $selected = ($cliente && $cliente['estado'] === $uf) ? 'selected' : '';
                            echo "<option value='$uf' $selected>$uf</option>";
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Observações</label>
                <textarea name="observacoes" class="form-input" rows="4"><?php echo htmlspecialchars($cliente['observacoes'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>
    
    <div class="form-actions" style="margin-top: 24px;">
        <button type="submit" class="btn btn-primary">Salvar Cliente</button>
        <a href="clientes.php" class="btn btn-outline">Cancelar</a>
    </div>
</form>

<script>
function toggleTipoPessoa() {
    const tipoPessoa = document.querySelector('input[name="tipo_pessoa"]:checked').value;
    const grupoCNPJ = document.getElementById('grupoCNPJ');
    const grupoCPF = document.getElementById('grupoCPF');
    const grupoRazaoSocial = document.getElementById('grupoRazaoSocial');
    const inputCNPJ = document.getElementById('inputCNPJ');
    const inputCPF = document.getElementById('inputCPF');
    
    if (tipoPessoa === 'juridica') {
        grupoCNPJ.style.display = 'block';
        grupoCPF.style.display = 'none';
        grupoRazaoSocial.style.display = 'block';
        inputCNPJ.required = true;
        inputCPF.required = false;
    } else {
        grupoCNPJ.style.display = 'none';
        grupoCPF.style.display = 'block';
        grupoRazaoSocial.style.display = 'none';
        inputCNPJ.required = false;
        inputCPF.required = true;
    }
}

// Inicializar
toggleTipoPessoa();
</script>

<?php endif; ?>

<style>
.radio-group {
    display: flex;
    gap: var(--spacing-4);
}

.radio-label {
    display: flex;
    align-items: center;
    gap: var(--spacing-2);
    cursor: pointer;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

