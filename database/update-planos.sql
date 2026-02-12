-- ============================================
-- ATUALIZAÇÃO DE PLANOS - SalesFlow
-- ============================================
-- Data: 2025-11-08
-- Descrição: Atualizar estrutura de planos para:
--   - Plano Simples (R$ 99,90) - 1 vendedor autônomo
--   - Plano Business (R$ 399,90) - até 50 vendedores
--   - Plano Premium (R$ 499,90) - até 200 vendedores
-- ============================================

USE u182607388_salesflow_db;

-- ============================================
-- 1. LIMPAR PLANOS ANTIGOS
-- ============================================

TRUNCATE TABLE planos;

-- ============================================
-- 2. INSERIR NOVOS PLANOS
-- ============================================

INSERT INTO planos (id, nome, descricao, preco_mensal, max_usuarios, max_produtos, max_clientes, max_orcamentos_mes, recursos, ativo, created_at, updated_at) VALUES
(1, 'Trial', 'Período de teste gratuito por 7 dias', 0.00, 1, 100, 100, 50, 
'{"relatorios": "basico", "pdf_personalizado": true, "chatbot_whatsapp": false, "area_administrativa": false, "comissoes": false, "api": false, "suporte": "email"}', 
1, NOW(), NOW()),

(2, 'Simples', 'Plano para vendedor autônomo individual', 99.90, 1, 999999, 999999, 999999, 
'{"relatorios": "completo", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": false, "comissoes": false, "api": false, "suporte": "email", "estoque": true, "backup_automatico": true}', 
1, NOW(), NOW()),

(3, 'Business', 'Plano para empresas com até 50 vendedores', 399.90, 50, 999999, 999999, 999999, 
'{"relatorios": "avancado", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": true, "comissoes": true, "api": false, "suporte": "prioritario", "estoque": true, "backup_automatico": true, "dashboard_gerencial": true, "metas": true, "permissoes": true}', 
1, NOW(), NOW()),

(4, 'Premium', 'Plano para grandes empresas com até 200 vendedores', 499.90, 200, 999999, 999999, 999999, 
'{"relatorios": "avancado", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": true, "comissoes": true, "api": true, "suporte": "prioritario_whatsapp", "estoque": true, "backup_automatico": true, "dashboard_gerencial": true, "metas": true, "permissoes": true, "exportacao_dados": true, "integracao_erp": true}', 
1, NOW(), NOW());

-- ============================================
-- 3. ADICIONAR NOVOS CAMPOS NA TABELA EMPRESAS (se não existirem)
-- ============================================

-- Adicionar campo para identificar tipo de conta
ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS tipo_conta ENUM('vendedor_autonomo', 'empresa') DEFAULT 'vendedor_autonomo' AFTER tipo_pessoa;

-- Adicionar campo para data de vencimento da assinatura
ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS data_vencimento_assinatura DATE NULL AFTER data_fim_trial;

-- Adicionar campo para método de pagamento
ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS metodo_pagamento ENUM('boleto', 'cartao_credito', 'pix', 'transferencia') NULL AFTER data_vencimento_assinatura;

-- Adicionar campo para status de pagamento
ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS status_pagamento ENUM('em_dia', 'pendente', 'atrasado', 'cancelado') DEFAULT 'em_dia' AFTER metodo_pagamento;

-- ============================================
-- 4. ATUALIZAR TABELA DE USUÁRIOS
-- ============================================

-- Adicionar campo para identificar se é administrador da empresa
ALTER TABLE usuarios 
ADD COLUMN IF NOT EXISTS is_admin_empresa TINYINT(1) DEFAULT 0 AFTER tipo;

-- Atualizar tipos de usuário existentes
-- admin_sistema: Administrador do SalesFlow (super admin)
-- admin_empresa: Administrador/Gestor da empresa (acessa área administrativa)
-- vendedor: Vendedor comum (acessa apenas área de vendas)

-- ============================================
-- 5. CRIAR TABELA DE HISTÓRICO DE ASSINATURAS
-- ============================================

CREATE TABLE IF NOT EXISTS assinaturas_historico (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT NOT NULL,
    plano_id INT NOT NULL,
    plano_anterior_id INT NULL,
    tipo_mudanca ENUM('upgrade', 'downgrade', 'renovacao', 'cancelamento', 'ativacao') NOT NULL,
    valor_pago DECIMAL(10,2) NOT NULL,
    metodo_pagamento ENUM('boleto', 'cartao_credito', 'pix', 'transferencia') NULL,
    data_inicio DATE NOT NULL,
    data_fim DATE NULL,
    status ENUM('ativo', 'cancelado', 'expirado') DEFAULT 'ativo',
    observacoes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    FOREIGN KEY (plano_id) REFERENCES planos(id),
    FOREIGN KEY (plano_anterior_id) REFERENCES planos(id),
    
    INDEX idx_empresa (empresa_id),
    INDEX idx_plano (plano_id),
    INDEX idx_data_inicio (data_inicio),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. CRIAR TABELA DE LIMITES DE USO
-- ============================================

CREATE TABLE IF NOT EXISTS uso_recursos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    empresa_id INT NOT NULL,
    mes_referencia DATE NOT NULL,
    total_usuarios INT DEFAULT 0,
    total_produtos INT DEFAULT 0,
    total_clientes INT DEFAULT 0,
    total_orcamentos INT DEFAULT 0,
    total_vendas INT DEFAULT 0,
    total_pdfs_gerados INT DEFAULT 0,
    total_whatsapp_enviados INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (empresa_id) REFERENCES empresas(id) ON DELETE CASCADE,
    
    UNIQUE KEY unique_empresa_mes (empresa_id, mes_referencia),
    INDEX idx_empresa (empresa_id),
    INDEX idx_mes (mes_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. ATUALIZAR EMPRESAS EXISTENTES
-- ============================================

-- Definir empresas existentes como Trial
UPDATE empresas 
SET plano_id = 1, 
    tipo_conta = 'vendedor_autonomo',
    data_vencimento_assinatura = DATE_ADD(CURDATE(), INTERVAL 7 DAY),
    status_pagamento = 'em_dia'
WHERE plano_id IS NULL OR plano_id NOT IN (1, 2, 3, 4);

-- ============================================
-- 8. ATUALIZAR USUÁRIOS EXISTENTES
-- ============================================

-- Marcar usuários admin_empresa como administradores
UPDATE usuarios 
SET is_admin_empresa = 1 
WHERE tipo = 'admin_empresa';

-- ============================================
-- CONCLUÍDO
-- ============================================

SELECT 'Atualização de planos concluída com sucesso!' AS status;

-- Verificar planos criados
SELECT id, nome, preco_mensal, max_usuarios FROM planos ORDER BY id;

