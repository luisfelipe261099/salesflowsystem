-- ============================================
-- ATUALIZAÇÃO SIMPLES DE PLANOS - SalesFlow
-- ============================================
-- Data: 2025-11-08
-- Descrição: Atualização segura sem perder dados
-- ============================================

USE u182607388_salesflow_db;

-- ============================================
-- 1. ADICIONAR NOVOS CAMPOS (se não existirem)
-- ============================================

-- Campos na tabela empresas
ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS tipo_conta ENUM('vendedor_autonomo', 'empresa') DEFAULT 'vendedor_autonomo' AFTER tipo_pessoa;

ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS data_vencimento_assinatura DATE NULL AFTER data_fim_trial;

ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS metodo_pagamento ENUM('boleto', 'cartao_credito', 'pix', 'transferencia') NULL AFTER data_vencimento_assinatura;

ALTER TABLE empresas 
ADD COLUMN IF NOT EXISTS status_pagamento ENUM('em_dia', 'pendente', 'atrasado', 'cancelado') DEFAULT 'em_dia' AFTER metodo_pagamento;

-- Campo na tabela usuarios
ALTER TABLE usuarios 
ADD COLUMN IF NOT EXISTS is_admin_empresa TINYINT(1) DEFAULT 0 AFTER tipo;

-- ============================================
-- 2. ATUALIZAR/INSERIR PLANOS
-- ============================================

-- Atualizar ou inserir Plano Trial (ID 1)
INSERT INTO planos (id, nome, descricao, preco_mensal, max_usuarios, max_produtos, max_clientes, max_orcamentos_mes, recursos, ativo, created_at, updated_at) 
VALUES (1, 'Trial', 'Período de teste gratuito por 7 dias', 0.00, 1, 100, 100, 50, 
'{"relatorios": "basico", "pdf_personalizado": true, "chatbot_whatsapp": false, "area_administrativa": false, "comissoes": false, "api": false, "suporte": "email"}', 
1, NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    nome = 'Trial',
    descricao = 'Período de teste gratuito por 7 dias',
    preco_mensal = 0.00,
    max_usuarios = 1,
    max_produtos = 100,
    max_clientes = 100,
    max_orcamentos_mes = 50,
    recursos = '{"relatorios": "basico", "pdf_personalizado": true, "chatbot_whatsapp": false, "area_administrativa": false, "comissoes": false, "api": false, "suporte": "email"}',
    updated_at = NOW();

-- Atualizar ou inserir Plano Simples (ID 2)
INSERT INTO planos (id, nome, descricao, preco_mensal, max_usuarios, max_produtos, max_clientes, max_orcamentos_mes, recursos, ativo, created_at, updated_at) 
VALUES (2, 'Simples', 'Plano para vendedor autônomo individual', 99.90, 1, 999999, 999999, 999999, 
'{"relatorios": "completo", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": false, "comissoes": false, "api": false, "suporte": "email", "estoque": true, "backup_automatico": true}', 
1, NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    nome = 'Simples',
    descricao = 'Plano para vendedor autônomo individual',
    preco_mensal = 99.90,
    max_usuarios = 1,
    max_produtos = 999999,
    max_clientes = 999999,
    max_orcamentos_mes = 999999,
    recursos = '{"relatorios": "completo", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": false, "comissoes": false, "api": false, "suporte": "email", "estoque": true, "backup_automatico": true}',
    updated_at = NOW();

-- Atualizar ou inserir Plano Business (ID 3)
INSERT INTO planos (id, nome, descricao, preco_mensal, max_usuarios, max_produtos, max_clientes, max_orcamentos_mes, recursos, ativo, created_at, updated_at) 
VALUES (3, 'Business', 'Plano para empresas com até 50 vendedores', 399.90, 50, 999999, 999999, 999999, 
'{"relatorios": "avancado", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": true, "comissoes": true, "api": false, "suporte": "prioritario", "estoque": true, "backup_automatico": true, "dashboard_gerencial": true, "metas": true, "permissoes": true}', 
1, NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    nome = 'Business',
    descricao = 'Plano para empresas com até 50 vendedores',
    preco_mensal = 399.90,
    max_usuarios = 50,
    max_produtos = 999999,
    max_clientes = 999999,
    max_orcamentos_mes = 999999,
    recursos = '{"relatorios": "avancado", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": true, "comissoes": true, "api": false, "suporte": "prioritario", "estoque": true, "backup_automatico": true, "dashboard_gerencial": true, "metas": true, "permissoes": true}',
    updated_at = NOW();

-- Atualizar ou inserir Plano Premium (ID 4)
INSERT INTO planos (id, nome, descricao, preco_mensal, max_usuarios, max_produtos, max_clientes, max_orcamentos_mes, recursos, ativo, created_at, updated_at) 
VALUES (4, 'Premium', 'Plano para grandes empresas com até 200 vendedores', 499.90, 200, 999999, 999999, 999999, 
'{"relatorios": "avancado", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": true, "comissoes": true, "api": true, "suporte": "prioritario_whatsapp", "estoque": true, "backup_automatico": true, "dashboard_gerencial": true, "metas": true, "permissoes": true, "exportacao_dados": true, "integracao_erp": true}', 
1, NOW(), NOW())
ON DUPLICATE KEY UPDATE 
    nome = 'Premium',
    descricao = 'Plano para grandes empresas com até 200 vendedores',
    preco_mensal = 499.90,
    max_usuarios = 200,
    max_produtos = 999999,
    max_clientes = 999999,
    max_orcamentos_mes = 999999,
    recursos = '{"relatorios": "avancado", "pdf_personalizado": true, "chatbot_whatsapp": true, "area_administrativa": true, "comissoes": true, "api": true, "suporte": "prioritario_whatsapp", "estoque": true, "backup_automatico": true, "dashboard_gerencial": true, "metas": true, "permissoes": true, "exportacao_dados": true, "integracao_erp": true}',
    updated_at = NOW();

-- ============================================
-- 3. CRIAR TABELAS NOVAS (se não existirem)
-- ============================================

-- Tabela de histórico de assinaturas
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
    
    INDEX idx_empresa (empresa_id),
    INDEX idx_plano (plano_id),
    INDEX idx_data_inicio (data_inicio),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de uso de recursos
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
    
    UNIQUE KEY unique_empresa_mes (empresa_id, mes_referencia),
    INDEX idx_empresa (empresa_id),
    INDEX idx_mes (mes_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. ATUALIZAR DADOS EXISTENTES
-- ============================================

-- Atualizar empresas que estão em trial para ter vencimento
UPDATE empresas 
SET data_vencimento_assinatura = DATE_ADD(data_fim_trial, INTERVAL 0 DAY),
    status_pagamento = 'em_dia'
WHERE plano_id = 1 AND data_vencimento_assinatura IS NULL;

-- Marcar usuários admin_empresa como administradores
UPDATE usuarios 
SET is_admin_empresa = 1 
WHERE tipo = 'admin_empresa';

-- ============================================
-- CONCLUÍDO
-- ============================================

SELECT '✅ Atualização concluída com sucesso!' AS status;

-- Verificar planos
SELECT id, nome, preco_mensal, max_usuarios FROM planos ORDER BY id;

