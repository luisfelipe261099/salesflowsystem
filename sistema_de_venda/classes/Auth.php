<?php
/**
 * Classe de Autenticação e Cadastro
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/../config/database.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    /**
     * Registrar novo vendedor com trial de 1 dia
     */
    public function registrar($dados) {
        try {
            $this->db->beginTransaction();
            
            // Validações
            $erros = $this->validarDadosRegistro($dados);
            if (!empty($erros)) {
                return ['success' => false, 'errors' => $erros];
            }
            
            // Verificar se email já existe
            if ($this->emailExiste($dados['email'])) {
                return ['success' => false, 'errors' => ['email' => 'Este email já está cadastrado']];
            }
            
            // Verificar se CPF/CNPJ já existe
            if ($dados['tipo_pessoa'] === 'fisica' && $this->cpfExiste($dados['cpf'])) {
                return ['success' => false, 'errors' => ['cpf' => 'Este CPF já está cadastrado']];
            }
            
            if ($dados['tipo_pessoa'] === 'juridica' && $this->cnpjExiste($dados['cnpj'])) {
                return ['success' => false, 'errors' => ['cnpj' => 'Este CNPJ já está cadastrado']];
            }
            
            // Calcular data fim do trial (7 dias)
            $data_inicio_trial = date('Y-m-d H:i:s');
            $data_fim_trial = date('Y-m-d H:i:s', strtotime('+7 days'));

            // Definir plano_id e tipo_conta
            $plano_id = isset($dados['plano_id']) ? (int)$dados['plano_id'] : 1; // 1 = Trial
            $tipo_conta = isset($dados['tipo_conta']) ? $dados['tipo_conta'] : 'vendedor_autonomo';

            // Inserir empresa
            $sql_empresa = "INSERT INTO empresas (
                razao_social, nome_fantasia, tipo_pessoa, tipo_conta, cnpj, cpf,
                email, telefone, celular,
                cep, logradouro, numero, complemento, bairro, cidade, estado,
                status, plano_id, data_inicio_trial, data_fim_trial
            ) VALUES (
                :razao_social, :nome_fantasia, :tipo_pessoa, :tipo_conta, :cnpj, :cpf,
                :email, :telefone, :celular,
                :cep, :logradouro, :numero, :complemento, :bairro, :cidade, :estado,
                'trial', :plano_id, :data_inicio_trial, :data_fim_trial
            )";

            $stmt = $this->db->prepare($sql_empresa);
            $stmt->execute([
                ':razao_social' => $dados['razao_social'],
                ':nome_fantasia' => $dados['nome_fantasia'] ?? $dados['razao_social'],
                ':tipo_pessoa' => $dados['tipo_pessoa'],
                ':tipo_conta' => $tipo_conta,
                ':cnpj' => $dados['tipo_pessoa'] === 'juridica' ? preg_replace('/[^0-9]/', '', $dados['cnpj']) : null,
                ':cpf' => $dados['tipo_pessoa'] === 'fisica' ? preg_replace('/[^0-9]/', '', $dados['cpf']) : null,
                ':email' => $dados['email'],
                ':telefone' => $dados['telefone'] ?? null,
                ':celular' => $dados['celular'] ?? null,
                ':cep' => $dados['cep'] ?? null,
                ':logradouro' => $dados['logradouro'] ?? null,
                ':numero' => $dados['numero'] ?? null,
                ':complemento' => $dados['complemento'] ?? null,
                ':bairro' => $dados['bairro'] ?? null,
                ':cidade' => $dados['cidade'] ?? null,
                ':estado' => $dados['estado'] ?? null,
                ':plano_id' => $plano_id,
                ':data_inicio_trial' => $data_inicio_trial,
                ':data_fim_trial' => $data_fim_trial
            ]);
            
            $empresa_id = $this->db->lastInsertId();

            // Definir tipo de usuário baseado no tipo de conta
            // vendedor_autonomo (Plano Simples) = vendedor (sem área admin)
            // empresa (Business/Premium) = admin_empresa (com área admin)
            $tipo_usuario = $tipo_conta === 'vendedor_autonomo' ? 'vendedor' : 'admin_empresa';
            $is_admin_empresa = $tipo_conta === 'empresa' ? 1 : 0;

            // Inserir usuário
            $sql_usuario = "INSERT INTO usuarios (
                empresa_id, nome, email, senha, tipo, is_admin_empresa, ativo, email_verificado, token_verificacao
            ) VALUES (
                :empresa_id, :nome, :email, :senha, :tipo, :is_admin_empresa, TRUE, FALSE, :token
            )";

            $token_verificacao = gerarToken();
            $senha_hash = hashSenha($dados['senha']);

            $stmt = $this->db->prepare($sql_usuario);
            $stmt->execute([
                ':empresa_id' => $empresa_id,
                ':nome' => $dados['nome_responsavel'],
                ':email' => $dados['email'],
                ':senha' => $senha_hash,
                ':tipo' => $tipo_usuario,
                ':is_admin_empresa' => $is_admin_empresa,
                ':token' => $token_verificacao
            ]);
            
            $usuario_id = $this->db->lastInsertId();
            
            // Log de atividade
            logAtividade($empresa_id, $usuario_id, 'cadastro', 'auth', 'Novo cadastro realizado - Trial iniciado');
            
            $this->db->commit();
            
            // Enviar email de verificação (implementar depois)
            // $this->enviarEmailVerificacao($dados['email'], $token_verificacao);
            
            return [
                'success' => true,
                'message' => 'Cadastro realizado com sucesso! Você tem 7 dias de teste gratuito.',
                'empresa_id' => $empresa_id,
                'usuario_id' => $usuario_id,
                'data_fim_trial' => $data_fim_trial,
                'tipo_conta' => $tipo_conta
            ];
            
        } catch(PDOException $e) {
            $this->db->rollBack();
            error_log("Erro ao registrar: " . $e->getMessage());
            return ['success' => false, 'errors' => ['geral' => 'Erro ao processar cadastro. Tente novamente.']];
        }
    }
    
    /**
     * Login de usuário
     */
    public function login($email, $senha, $lembrar = false) {
        try {
            // Buscar usuário
            $sql = "SELECT u.*, e.status as empresa_status, e.data_fim_trial, e.razao_social as empresa_nome
                    FROM usuarios u
                    INNER JOIN empresas e ON u.empresa_id = e.id
                    WHERE u.email = :email AND u.ativo = TRUE";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();
            
            if (!$usuario) {
                return ['success' => false, 'error' => 'Email ou senha incorretos'];
            }
            
            // Verificar se está bloqueado
            if ($usuario['bloqueado_ate'] && strtotime($usuario['bloqueado_ate']) > time()) {
                return ['success' => false, 'error' => 'Conta temporariamente bloqueada. Tente novamente mais tarde.'];
            }
            
            // Verificar senha
            if (!verificarSenha($senha, $usuario['senha'])) {
                // Incrementar tentativas de login
                $this->incrementarTentativasLogin($usuario['id']);
                return ['success' => false, 'error' => 'Email ou senha incorretos'];
            }
            
            // Verificar status da empresa
            if ($usuario['empresa_status'] === 'trial') {
                // Verificar se trial expirou
                if (strtotime($usuario['data_fim_trial']) < time()) {
                    // Atualizar status para aguardando aprovação
                    $sql = "UPDATE empresas SET status = 'aguardando_aprovacao' WHERE id = :id";
                    $stmt = $this->db->prepare($sql);
                    $stmt->execute([':id' => $usuario['empresa_id']]);
                    
                    return [
                        'success' => false, 
                        'error' => 'Seu período de teste expirou. Aguarde a aprovação do administrador para continuar usando o sistema.'
                    ];
                }
            } elseif ($usuario['empresa_status'] === 'aguardando_aprovacao') {
                return [
                    'success' => false,
                    'error' => 'Sua conta está aguardando aprovação do administrador.'
                ];
            } elseif ($usuario['empresa_status'] === 'suspenso') {
                return [
                    'success' => false,
                    'error' => 'Sua conta está suspensa. Entre em contato com o suporte.'
                ];
            } elseif ($usuario['empresa_status'] === 'cancelado') {
                return [
                    'success' => false,
                    'error' => 'Sua conta foi cancelada.'
                ];
            }
            
            // Login bem-sucedido
            // Resetar tentativas de login
            $sql = "UPDATE usuarios SET tentativas_login = 0, ultimo_acesso = NOW(), ip_ultimo_acesso = :ip WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ':id' => $usuario['id']
            ]);
            
            // Iniciar sessão
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['empresa_id'] = $usuario['empresa_id'];
            $_SESSION['usuario_nome'] = $usuario['nome'];
            $_SESSION['usuario_email'] = $usuario['email'];
            $_SESSION['usuario_tipo'] = $usuario['tipo'];
            $_SESSION['empresa_nome'] = $usuario['empresa_nome'];
            $_SESSION['empresa_status'] = $usuario['empresa_status'];
            
            if ($usuario['empresa_status'] === 'trial') {
                $_SESSION['data_fim_trial'] = $usuario['data_fim_trial'];
            }
            
            // Log de atividade
            logAtividade($usuario['empresa_id'], $usuario['id'], 'login', 'auth', 'Login realizado com sucesso');
            
            return [
                'success' => true,
                'message' => 'Login realizado com sucesso!',
                'usuario' => [
                    'id' => $usuario['id'],
                    'nome' => $usuario['nome'],
                    'email' => $usuario['email'],
                    'tipo' => $usuario['tipo'],
                    'empresa_id' => $usuario['empresa_id'],
                    'empresa_status' => $usuario['empresa_status']
                ]
            ];
            
        } catch(PDOException $e) {
            error_log("Erro ao fazer login: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erro ao processar login. Tente novamente.'];
        }
    }
    
    /**
     * Logout
     */
    public function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Log de atividade
        if (isset($_SESSION['empresa_id']) && isset($_SESSION['usuario_id'])) {
            logAtividade($_SESSION['empresa_id'], $_SESSION['usuario_id'], 'logout', 'auth', 'Logout realizado');
        }
        
        session_destroy();
        return ['success' => true];
    }
    
    /**
     * Validar dados de registro
     */
    private function validarDadosRegistro($dados) {
        $erros = [];
        
        // Nome responsável
        if (empty($dados['nome_responsavel'])) {
            $erros['nome_responsavel'] = 'Nome do responsável é obrigatório';
        }
        
        // Email
        if (empty($dados['email'])) {
            $erros['email'] = 'Email é obrigatório';
        } elseif (!validarEmail($dados['email'])) {
            $erros['email'] = 'Email inválido';
        }
        
        // Senha
        if (empty($dados['senha'])) {
            $erros['senha'] = 'Senha é obrigatória';
        } elseif (strlen($dados['senha']) < 6) {
            $erros['senha'] = 'Senha deve ter no mínimo 6 caracteres';
        }
        
        // Tipo pessoa
        if (empty($dados['tipo_pessoa']) || !in_array($dados['tipo_pessoa'], ['fisica', 'juridica'])) {
            $erros['tipo_pessoa'] = 'Tipo de pessoa inválido';
        }
        
        // Razão social
        if (empty($dados['razao_social'])) {
            $erros['razao_social'] = 'Razão social é obrigatória';
        }
        
        // CPF ou CNPJ
        if ($dados['tipo_pessoa'] === 'fisica') {
            if (empty($dados['cpf'])) {
                $erros['cpf'] = 'CPF é obrigatório';
            } elseif (!validarCPF($dados['cpf'])) {
                $erros['cpf'] = 'CPF inválido';
            }
        } else {
            if (empty($dados['cnpj'])) {
                $erros['cnpj'] = 'CNPJ é obrigatório';
            } elseif (!validarCNPJ($dados['cnpj'])) {
                $erros['cnpj'] = 'CNPJ inválido';
            }
        }
        
        return $erros;
    }
    
    /**
     * Verificar se email já existe
     */
    private function emailExiste($email) {
        $sql = "SELECT COUNT(*) FROM empresas WHERE email = :email";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $email]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Verificar se CPF já existe
     */
    private function cpfExiste($cpf) {
        $cpf = preg_replace('/[^0-9]/', '', $cpf);
        $sql = "SELECT COUNT(*) FROM empresas WHERE cpf = :cpf";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cpf' => $cpf]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Verificar se CNPJ já existe
     */
    private function cnpjExiste($cnpj) {
        $cnpj = preg_replace('/[^0-9]/', '', $cnpj);
        $sql = "SELECT COUNT(*) FROM empresas WHERE cnpj = :cnpj";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':cnpj' => $cnpj]);
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Incrementar tentativas de login
     */
    private function incrementarTentativasLogin($usuario_id) {
        $sql = "UPDATE usuarios SET tentativas_login = tentativas_login + 1 WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $usuario_id]);
        
        // Se atingiu 5 tentativas, bloquear por 30 minutos
        $sql = "SELECT tentativas_login FROM usuarios WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $usuario_id]);
        $tentativas = $stmt->fetchColumn();
        
        if ($tentativas >= 5) {
            $sql = "UPDATE usuarios SET bloqueado_ate = DATE_ADD(NOW(), INTERVAL 30 MINUTE) WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $usuario_id]);
        }
    }
}

