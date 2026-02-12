<?php
/**
 * Admin - Cadastrar Nova Empresa
 */

require_once __DIR__ . '/../includes/session.php';
verificarLogin();

// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}

require_once __DIR__ . '/../classes/Auth.php';
require_once __DIR__ . '/../classes/PlanoManager.php';

$page_title = 'Cadastrar Empresa';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$mensagem = '';
$erro = '';

// Buscar planos disponíveis
$planoManager = new PlanoManager();
$planos = $db->query("SELECT * FROM planos WHERE ativo = 1 ORDER BY preco_mensal ASC")->fetchAll();

// Processar formulário
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $auth = new Auth();
        
        // Preparar dados
        $dados = [
            'tipo_pessoa' => $_POST['tipo_pessoa'],
            'razao_social' => $_POST['razao_social'],
            'nome_fantasia' => $_POST['nome_fantasia'] ?? '',
            'cnpj' => $_POST['cnpj'] ?? null,
            'cpf' => $_POST['cpf'] ?? null,
            'email' => $_POST['email'],
            'telefone' => $_POST['telefone'] ?? '',
            'cep' => $_POST['cep'] ?? '',
            'endereco' => $_POST['endereco'] ?? '',
            'numero' => $_POST['numero'] ?? '',
            'complemento' => $_POST['complemento'] ?? '',
            'bairro' => $_POST['bairro'] ?? '',
            'cidade' => $_POST['cidade'] ?? '',
            'estado' => $_POST['estado'] ?? '',
            'plano_id' => (int)$_POST['plano_id'],
            'tipo_conta' => $_POST['tipo_conta'],
            'status' => $_POST['status'] ?? 'ativo', // Admin pode criar já ativo
            
            // Dados do usuário administrador
            'nome' => $_POST['nome_usuario'],
            'email_usuario' => $_POST['email_usuario'],
            'senha' => $_POST['senha'],
            'confirmar_senha' => $_POST['confirmar_senha']
        ];
        
        // Validações
        if ($dados['senha'] !== $dados['confirmar_senha']) {
            throw new Exception('As senhas não coincidem');
        }
        
        if (strlen($dados['senha']) < 6) {
            throw new Exception('A senha deve ter no mínimo 6 caracteres');
        }
        
        // Registrar empresa e usuário
        $resultado = $auth->registrar($dados);
        
        if ($resultado['success']) {
            // Se admin criou como ativo, atualizar status
            if ($dados['status'] === 'ativo') {
                $stmt = $db->prepare("
                    UPDATE empresas 
                    SET status = 'ativo',
                        aprovado_por = :admin_id,
                        data_aprovacao = NOW()
                    WHERE id = :empresa_id
                ");
                $stmt->execute([
                    ':admin_id' => $_SESSION['usuario_id'],
                    ':empresa_id' => $resultado['empresa_id']
                ]);
            }
            
            $_SESSION['mensagem_sucesso'] = 'Empresa cadastrada com sucesso!';
            header('Location: empresas.php');
            exit;
        } else {
            $erro = $resultado['error'];
        }
        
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
        <h1 class="page-title">➕ Cadastrar Nova Empresa</h1>
        <p class="page-subtitle">Crie uma nova empresa no sistema</p>
    </div>
    <div>
        <a href="empresas.php" class="btn btn-secondary">← Voltar</a>
    </div>
</div>

<form method="POST" class="form">
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">📋 Dados da Empresa</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <!-- Tipo de Pessoa -->
                <div class="form-group" style="grid-column: 1 / -1;">
                    <label class="form-label">Tipo de Pessoa *</label>
                    <div style="display: flex; gap: 16px;">
                        <label style="display: flex; align-items: center; gap: 8px;">
                            <input type="radio" name="tipo_pessoa" value="juridica" required onchange="toggleTipoPessoa()">
                            <span>Pessoa Jurídica (CNPJ)</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px;">
                            <input type="radio" name="tipo_pessoa" value="fisica" required onchange="toggleTipoPessoa()">
                            <span>Pessoa Física (CPF)</span>
                        </label>
                    </div>
                </div>

                <!-- Razão Social / Nome -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Razão Social / Nome Completo *</label>
                    <input type="text" name="razao_social" class="form-input" required>
                </div>

                <!-- Nome Fantasia -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Nome Fantasia / Apelido</label>
                    <input type="text" name="nome_fantasia" class="form-input">
                </div>

                <!-- CNPJ -->
                <div class="form-group campo-cnpj" style="grid-column: span 2; display: none;">
                    <label class="form-label">CNPJ *</label>
                    <input type="text" name="cnpj" class="form-input" maxlength="18">
                </div>

                <!-- CPF -->
                <div class="form-group campo-cpf" style="grid-column: span 2; display: none;">
                    <label class="form-label">CPF *</label>
                    <input type="text" name="cpf" class="form-input" maxlength="14">
                </div>

                <!-- Email -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Email da Empresa *</label>
                    <input type="email" name="email" class="form-input" required>
                </div>

                <!-- Telefone -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Telefone</label>
                    <input type="text" name="telefone" class="form-input" maxlength="15">
                </div>

                <!-- CEP -->
                <div class="form-group">
                    <label class="form-label">CEP</label>
                    <input type="text" name="cep" class="form-input" maxlength="9">
                </div>

                <!-- Endereço -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Endereço</label>
                    <input type="text" name="endereco" class="form-input">
                </div>

                <!-- Número -->
                <div class="form-group">
                    <label class="form-label">Número</label>
                    <input type="text" name="numero" class="form-input">
                </div>

                <!-- Complemento -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Complemento</label>
                    <input type="text" name="complemento" class="form-input">
                </div>

                <!-- Bairro -->
                <div class="form-group">
                    <label class="form-label">Bairro</label>
                    <input type="text" name="bairro" class="form-input">
                </div>

                <!-- Cidade -->
                <div class="form-group">
                    <label class="form-label">Cidade</label>
                    <input type="text" name="cidade" class="form-input">
                </div>

                <!-- Estado -->
                <div class="form-group">
                    <label class="form-label">Estado</label>
                    <select name="estado" class="form-input">
                        <option value="">Selecione...</option>
                        <option value="AC">AC</option>
                        <option value="AL">AL</option>
                        <option value="AP">AP</option>
                        <option value="AM">AM</option>
                        <option value="BA">BA</option>
                        <option value="CE">CE</option>
                        <option value="DF">DF</option>
                        <option value="ES">ES</option>
                        <option value="GO">GO</option>
                        <option value="MA">MA</option>
                        <option value="MT">MT</option>
                        <option value="MS">MS</option>
                        <option value="MG">MG</option>
                        <option value="PA">PA</option>
                        <option value="PB">PB</option>
                        <option value="PR">PR</option>
                        <option value="PE">PE</option>
                        <option value="PI">PI</option>
                        <option value="RJ">RJ</option>
                        <option value="RN">RN</option>
                        <option value="RS">RS</option>
                        <option value="RO">RO</option>
                        <option value="RR">RR</option>
                        <option value="SC">SC</option>
                        <option value="SP">SP</option>
                        <option value="SE">SE</option>
                        <option value="TO">TO</option>
                    </select>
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
                <!-- Plano -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Plano *</label>
                    <select name="plano_id" class="form-input" required>
                        <option value="">Selecione o plano...</option>
                        <?php foreach ($planos as $plano): ?>
                            <option value="<?php echo $plano['id']; ?>">
                                <?php echo htmlspecialchars($plano['nome']); ?> - 
                                R$ <?php echo number_format($plano['preco_mensal'], 2, ',', '.'); ?>/mês
                                (<?php echo $plano['max_usuarios']; ?> usuário<?php echo $plano['max_usuarios'] > 1 ? 's' : ''; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Tipo de Conta -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Tipo de Conta *</label>
                    <select name="tipo_conta" class="form-input" required>
                        <option value="vendedor_autonomo">Vendedor Autônomo (sem área administrativa)</option>
                        <option value="empresa">Empresa (com área administrativa)</option>
                    </select>
                </div>

                <!-- Status -->
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Status Inicial *</label>
                    <select name="status" class="form-input" required>
                        <option value="ativo">Ativo (já aprovado)</option>
                        <option value="trial">Trial (período de teste)</option>
                        <option value="aguardando_aprovacao">Aguardando Aprovação</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">👤 Usuário Administrador</h2>
        </div>
        <div class="card-body">
            <div class="form-grid">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Nome Completo *</label>
                    <input type="text" name="nome_usuario" class="form-input" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Email de Login *</label>
                    <input type="email" name="email_usuario" class="form-input" required>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Senha *</label>
                    <input type="password" name="senha" class="form-input" required minlength="6">
                    <small class="form-help">Mínimo de 6 caracteres</small>
                </div>

                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Confirmar Senha *</label>
                    <input type="password" name="confirmar_senha" class="form-input" required minlength="6">
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary">✅ Cadastrar Empresa</button>
        <a href="empresas.php" class="btn btn-secondary">Cancelar</a>
    </div>
</form>

<script>
function toggleTipoPessoa() {
    const tipoPessoa = document.querySelector('input[name="tipo_pessoa"]:checked')?.value;
    const campoCnpj = document.querySelectorAll('.campo-cnpj');
    const campoCpf = document.querySelectorAll('.campo-cpf');
    const inputCnpj = document.querySelector('input[name="cnpj"]');
    const inputCpf = document.querySelector('input[name="cpf"]');
    
    if (tipoPessoa === 'juridica') {
        campoCnpj.forEach(el => el.style.display = 'block');
        campoCpf.forEach(el => el.style.display = 'none');
        inputCnpj.required = true;
        inputCpf.required = false;
        inputCpf.value = '';
    } else if (tipoPessoa === 'fisica') {
        campoCnpj.forEach(el => el.style.display = 'none');
        campoCpf.forEach(el => el.style.display = 'block');
        inputCnpj.required = false;
        inputCpf.required = true;
        inputCnpj.value = '';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

