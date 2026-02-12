<?php
/**
 * Classe para gerenciar operações do PDV (Ponto de Venda)
 * SalesFlow - Sistema de Gestão Comercial
 */

class PDVManager {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Abrir nova sessão de PDV
     */
    public function abrirSessao($usuario_id, $saldo_inicial = 0) {
        try {
            $numero_sessao = 'PDV-' . date('YmdHis') . '-' . rand(1000, 9999);
            
            $sql = "INSERT INTO pdv_sessoes 
                    (usuario_id, numero_sessao, saldo_inicial, status)
                    VALUES (:usuario_id, :numero_sessao, :saldo_inicial, 'aberta')";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':usuario_id' => $usuario_id,
                ':numero_sessao' => $numero_sessao,
                ':saldo_inicial' => $saldo_inicial
            ]);
            
            $sessao_id = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'sessao_id' => $sessao_id,
                'numero_sessao' => $numero_sessao,
                'message' => 'Sessão de PDV aberta com sucesso'
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Obter sessão ativa do usuário
     */
    public function getSessaoAtiva($usuario_id) {
        $sql = "SELECT * FROM pdv_sessoes 
                WHERE usuario_id = :usuario_id AND status = 'aberta'
                ORDER BY data_abertura DESC LIMIT 1";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':usuario_id' => $usuario_id]);
        
        return $stmt->fetch();
    }
    
    /**
     * Criar nova venda no PDV
     */
    public function criarVenda($usuario_id, $sessao_id, $cliente_id = null) {
        try {
            $numero_venda = 'VND-' . date('YmdHis') . '-' . rand(100, 999);
            
            $sql = "INSERT INTO pdv_vendas 
                    (usuario_id, sessao_id, cliente_id, numero_venda, status)
                    VALUES (:usuario_id, :sessao_id, :cliente_id, :numero_venda, 'pendente')";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':usuario_id' => $usuario_id,
                ':sessao_id' => $sessao_id,
                ':cliente_id' => $cliente_id,
                ':numero_venda' => $numero_venda
            ]);
            
            $venda_id = $this->db->lastInsertId();
            
            return [
                'success' => true,
                'venda_id' => $venda_id,
                'numero_venda' => $numero_venda
            ];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Adicionar item à venda
     */
    public function adicionarItem($venda_id, $produto_id, $quantidade, $preco_unitario, $desconto = 0) {
        try {
            // Obter informações do produto
            $sql = "SELECT nome, codigo FROM produtos WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $produto_id]);
            $produto = $stmt->fetch();
            
            if (!$produto) {
                return ['success' => false, 'error' => 'Produto não encontrado'];
            }
            
            $subtotal = ($quantidade * $preco_unitario) - $desconto;
            
            $sql = "INSERT INTO pdv_itens_venda 
                    (venda_id, produto_id, nome_produto, codigo_produto, quantidade, preco_unitario, desconto_item, subtotal)
                    VALUES (:venda_id, :produto_id, :nome_produto, :codigo_produto, :quantidade, :preco_unitario, :desconto, :subtotal)";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':venda_id' => $venda_id,
                ':produto_id' => $produto_id,
                ':nome_produto' => $produto['nome'],
                ':codigo_produto' => $produto['codigo'],
                ':quantidade' => $quantidade,
                ':preco_unitario' => $preco_unitario,
                ':desconto' => $desconto,
                ':subtotal' => $subtotal
            ]);
            
            // Atualizar total da venda
            $this->atualizarTotalVenda($venda_id);
            
            return ['success' => true, 'message' => 'Item adicionado com sucesso'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Atualizar total da venda
     */
    private function atualizarTotalVenda($venda_id) {
        $sql = "SELECT SUM(subtotal) as total FROM pdv_itens_venda WHERE venda_id = :venda_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':venda_id' => $venda_id]);
        $resultado = $stmt->fetch();
        
        $total = $resultado['total'] ?? 0;
        
        $sql = "UPDATE pdv_vendas SET subtotal = :total, total = :total WHERE id = :venda_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':total' => $total,
            ':venda_id' => $venda_id
        ]);
    }
    
    /**
     * Obter itens da venda
     */
    public function getItensVenda($venda_id) {
        $sql = "SELECT * FROM pdv_itens_venda WHERE venda_id = :venda_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':venda_id' => $venda_id]);
        
        return $stmt->fetchAll();
    }
    
    /**
     * Remover item da venda
     */
    public function removerItem($item_id) {
        try {
            // Obter venda_id antes de deletar
            $sql = "SELECT venda_id FROM pdv_itens_venda WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $item_id]);
            $item = $stmt->fetch();
            
            if (!$item) {
                return ['success' => false, 'error' => 'Item não encontrado'];
            }
            
            // Deletar item
            $sql = "DELETE FROM pdv_itens_venda WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $item_id]);
            
            // Atualizar total da venda
            $this->atualizarTotalVenda($item['venda_id']);
            
            return ['success' => true, 'message' => 'Item removido com sucesso'];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Finalizar venda
     */
    public function finalizarVenda($venda_id, $metodo_pagamento, $valor_pago) {
        try {
            $this->db->beginTransaction();
            
            // Obter venda
            $sql = "SELECT * FROM pdv_vendas WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':id' => $venda_id]);
            $venda = $stmt->fetch();
            
            if (!$venda) {
                throw new Exception('Venda não encontrada');
            }
            
            $troco = $valor_pago - $venda['total'];
            
            // Atualizar venda
            $sql = "UPDATE pdv_vendas SET 
                    metodo_pagamento = :metodo,
                    valor_pago = :valor_pago,
                    troco = :troco,
                    status = 'concluida'
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':metodo' => $metodo_pagamento,
                ':valor_pago' => $valor_pago,
                ':troco' => $troco,
                ':id' => $venda_id
            ]);
            
            // Registrar pagamento
            $sql = "INSERT INTO pdv_pagamentos (venda_id, metodo, valor, status)
                    VALUES (:venda_id, :metodo, :valor, 'aprovado')";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':venda_id' => $venda_id,
                ':metodo' => $metodo_pagamento,
                ':valor' => $valor_pago
            ]);
            
            $this->db->commit();
            
            return [
                'success' => true,
                'message' => 'Venda finalizada com sucesso',
                'troco' => $troco
            ];
        } catch (Exception $e) {
            $this->db->rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    /**
     * Buscar produtos
     */
    public function buscarProdutos($usuario_id, $termo = '', $limite = 20) {
        $sql = "SELECT id, codigo, nome, preco_venda, estoque_atual 
                FROM produtos 
                WHERE usuario_id = :usuario_id AND ativo = 1";
        
        if (!empty($termo)) {
            $sql .= " AND (nome LIKE :termo OR codigo LIKE :termo)";
        }
        
        $sql .= " LIMIT :limite";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':usuario_id', $usuario_id, PDO::PARAM_INT);
        
        if (!empty($termo)) {
            $stmt->bindValue(':termo', '%' . $termo . '%', PDO::PARAM_STR);
        }
        
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}

