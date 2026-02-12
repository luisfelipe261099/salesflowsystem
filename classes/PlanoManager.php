<?php
/**
 * Classe para gerenciar planos e limites de uso
 */

class PlanoManager {
    private $db;
    
    // IDs dos planos
    const PLANO_TRIAL = 1;
    const PLANO_SIMPLES = 2;
    const PLANO_BUSINESS = 3;
    const PLANO_PREMIUM = 4;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Obter informações do plano da empresa
     */
    public function getPlanoEmpresa($empresa_id) {
        $sql = "SELECT e.*, p.* 
                FROM empresas e
                LEFT JOIN planos p ON e.plano_id = p.id
                WHERE e.id = :empresa_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':empresa_id' => $empresa_id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Verificar se empresa pode adicionar mais usuários
     */
    public function podeAdicionarUsuario($empresa_id) {
        $plano = $this->getPlanoEmpresa($empresa_id);
        
        if (!$plano) {
            return ['success' => false, 'error' => 'Plano não encontrado'];
        }
        
        // Contar usuários ativos
        $sql = "SELECT COUNT(*) as total FROM usuarios 
                WHERE empresa_id = :empresa_id AND ativo = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':empresa_id' => $empresa_id]);
        $result = $stmt->fetch();
        
        $total_usuarios = $result['total'];
        $max_usuarios = $plano['max_usuarios'];
        
        if ($total_usuarios >= $max_usuarios) {
            return [
                'success' => false, 
                'error' => "Limite de usuários atingido. Seu plano permite até {$max_usuarios} usuário(s). Faça upgrade do plano.",
                'atual' => $total_usuarios,
                'maximo' => $max_usuarios
            ];
        }
        
        return [
            'success' => true,
            'atual' => $total_usuarios,
            'maximo' => $max_usuarios,
            'disponivel' => $max_usuarios - $total_usuarios
        ];
    }
    
    /**
     * Verificar se empresa tem acesso a área administrativa
     */
    public function temAreaAdministrativa($empresa_id) {
        $plano = $this->getPlanoEmpresa($empresa_id);
        
        if (!$plano) {
            return false;
        }
        
        // Apenas Business e Premium têm área administrativa
        return in_array($plano['plano_id'], [self::PLANO_BUSINESS, self::PLANO_PREMIUM]);
    }
    
    /**
     * Verificar se empresa tem acesso a recurso específico
     */
    public function temRecurso($empresa_id, $recurso) {
        $plano = $this->getPlanoEmpresa($empresa_id);
        
        if (!$plano || !$plano['recursos']) {
            return false;
        }
        
        $recursos = json_decode($plano['recursos'], true);
        
        if (!isset($recursos[$recurso])) {
            return false;
        }
        
        return $recursos[$recurso] === true || $recursos[$recurso] === 'true';
    }
    
    /**
     * Obter todos os planos disponíveis
     */
    public function getTodosPlanos() {
        $sql = "SELECT * FROM planos WHERE ativo = 1 AND id > 1 ORDER BY preco_mensal ASC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Obter detalhes de um plano específico
     */
    public function getPlano($plano_id) {
        $sql = "SELECT * FROM planos WHERE id = :id AND ativo = 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $plano_id]);
        return $stmt->fetch();
    }
    
    /**
     * Atualizar plano da empresa
     */
    public function atualizarPlano($empresa_id, $novo_plano_id, $metodo_pagamento = null) {
        try {
            $this->db->beginTransaction();
            
            // Obter plano atual
            $empresa = $this->getPlanoEmpresa($empresa_id);
            $plano_anterior_id = $empresa['plano_id'];
            
            // Obter novo plano
            $novo_plano = $this->getPlano($novo_plano_id);
            
            if (!$novo_plano) {
                throw new Exception('Plano não encontrado');
            }
            
            // Verificar se é upgrade ou downgrade
            $tipo_mudanca = 'ativacao';
            if ($plano_anterior_id) {
                $tipo_mudanca = $novo_plano['preco_mensal'] > $empresa['preco_mensal'] ? 'upgrade' : 'downgrade';
            }
            
            // Atualizar empresa
            $data_vencimento = date('Y-m-d', strtotime('+30 days'));
            
            $sql = "UPDATE empresas SET 
                    plano_id = :plano_id,
                    status = 'ativo',
                    data_ativacao = NOW(),
                    data_vencimento_assinatura = :data_vencimento,
                    metodo_pagamento = :metodo_pagamento,
                    status_pagamento = 'em_dia',
                    updated_at = NOW()
                    WHERE id = :empresa_id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':plano_id' => $novo_plano_id,
                ':data_vencimento' => $data_vencimento,
                ':metodo_pagamento' => $metodo_pagamento,
                ':empresa_id' => $empresa_id
            ]);
            
            // Registrar no histórico
            $sql = "INSERT INTO assinaturas_historico 
                    (empresa_id, plano_id, plano_anterior_id, tipo_mudanca, valor_pago, metodo_pagamento, data_inicio, data_fim, status)
                    VALUES 
                    (:empresa_id, :plano_id, :plano_anterior_id, :tipo_mudanca, :valor_pago, :metodo_pagamento, NOW(), :data_fim, 'ativo')";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':empresa_id' => $empresa_id,
                ':plano_id' => $novo_plano_id,
                ':plano_anterior_id' => $plano_anterior_id,
                ':tipo_mudanca' => $tipo_mudanca,
                ':valor_pago' => $novo_plano['preco_mensal'],
                ':metodo_pagamento' => $metodo_pagamento,
                ':data_fim' => $data_vencimento
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Plano atualizado com sucesso!',
                'plano' => $novo_plano,
                'data_vencimento' => $data_vencimento
            ];
            
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Verificar se assinatura está vencida
     */
    public function verificarVencimento($empresa_id) {
        $empresa = $this->getPlanoEmpresa($empresa_id);
        
        if (!$empresa || $empresa['plano_id'] == self::PLANO_TRIAL) {
            return ['vencido' => false];
        }
        
        if (!$empresa['data_vencimento_assinatura']) {
            return ['vencido' => false];
        }
        
        $data_vencimento = strtotime($empresa['data_vencimento_assinatura']);
        $hoje = strtotime(date('Y-m-d'));
        
        if ($hoje > $data_vencimento) {
            // Atualizar status
            $sql = "UPDATE empresas SET 
                    status = 'suspenso',
                    status_pagamento = 'atrasado'
                    WHERE id = :empresa_id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':empresa_id' => $empresa_id]);
            
            return [
                'vencido' => true,
                'data_vencimento' => $empresa['data_vencimento_assinatura'],
                'dias_atraso' => floor(($hoje - $data_vencimento) / 86400)
            ];
        }
        
        // Verificar se está próximo do vencimento (5 dias)
        $dias_restantes = floor(($data_vencimento - $hoje) / 86400);
        
        return [
            'vencido' => false,
            'proximo_vencimento' => $dias_restantes <= 5,
            'dias_restantes' => $dias_restantes,
            'data_vencimento' => $empresa['data_vencimento_assinatura']
        ];
    }
    
    /**
     * Registrar uso de recursos
     */
    public function registrarUso($empresa_id, $tipo_recurso) {
        $mes_referencia = date('Y-m-01');
        
        // Verificar se já existe registro para o mês
        $sql = "SELECT id FROM uso_recursos 
                WHERE empresa_id = :empresa_id AND mes_referencia = :mes_referencia";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':mes_referencia' => $mes_referencia
        ]);
        
        $registro = $stmt->fetch();
        
        if ($registro) {
            // Atualizar contador
            $sql = "UPDATE uso_recursos SET 
                    total_{$tipo_recurso} = total_{$tipo_recurso} + 1,
                    updated_at = NOW()
                    WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $registro['id']]);
        } else {
            // Criar novo registro
            $sql = "INSERT INTO uso_recursos 
                    (empresa_id, mes_referencia, total_{$tipo_recurso})
                    VALUES (:empresa_id, :mes_referencia, 1)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':empresa_id' => $empresa_id,
                ':mes_referencia' => $mes_referencia
            ]);
        }
    }
    
    /**
     * Obter uso de recursos do mês
     */
    public function getUsoMes($empresa_id) {
        $mes_referencia = date('Y-m-01');
        
        $sql = "SELECT * FROM uso_recursos 
                WHERE empresa_id = :empresa_id AND mes_referencia = :mes_referencia";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':empresa_id' => $empresa_id,
            ':mes_referencia' => $mes_referencia
        ]);
        
        return $stmt->fetch();
    }
}

