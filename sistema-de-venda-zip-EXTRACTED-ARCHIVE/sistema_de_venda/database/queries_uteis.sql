-- ============================================
-- QUERIES ÚTEIS PARA ADMINISTRAÇÃO
-- SalesFlow - Sistema de Gestão Comercial
-- ============================================

USE salesflow_db;

-- ============================================
-- CONSULTAS PARA ADMINISTRADOR
-- ============================================

-- 1. Listar empresas aguardando aprovação
SELECT 
    e.id,
    e.razao_social,
    e.nome_fantasia,
    e.email,
    e.telefone,
    e.tipo_pessoa,
    CASE 
        WHEN e.tipo_pessoa = 'juridica' THEN e.cnpj
        ELSE e.cpf
    END as documento,
    e.cidade,
    e.estado,
    e.data_inicio_trial,
    e.data_fim_trial,
    DATEDIFF(NOW(), e.data_fim_trial) as dias_desde_expiracao,
    u.nome as responsavel_nome,
    u.email as responsavel_email
FROM empresas e
INNER JOIN usuarios u ON u.empresa_id = e.id AND u.tipo = 'admin_empresa'
WHERE e.status = 'aguardando_aprovacao'
ORDER BY e.created_at DESC;

-- 2. Aprovar empresa (executar após análise)
-- Substitua {EMPRESA_ID} e {ADMIN_ID} pelos valores corretos
UPDATE empresas 
SET 
    status = 'ativo',
    plano_id = 2, -- Plano Básico
    data_ativacao = NOW(),
    aprovado_por = {ADMIN_ID},
    data_aprovacao = NOW(),
    observacoes_admin = 'Empresa aprovada após análise'
WHERE id = {EMPRESA_ID};

-- 3. Listar empresas em trial
SELECT 
    e.id,
    e.razao_social,
    e.email,
    e.data_inicio_trial,
    e.data_fim_trial,
    DATEDIFF(e.data_fim_trial, NOW()) as dias_restantes,
    COUNT(o.id) as total_orcamentos,
    COUNT(v.id) as total_vendas
FROM empresas e
LEFT JOIN orcamentos o ON o.empresa_id = e.id
LEFT JOIN vendas v ON v.empresa_id = e.id
WHERE e.status = 'trial'
GROUP BY e.id
ORDER BY e.data_fim_trial ASC;

-- 4. Estatísticas gerais do sistema
SELECT 
    (SELECT COUNT(*) FROM empresas WHERE status = 'ativo') as empresas_ativas,
    (SELECT COUNT(*) FROM empresas WHERE status = 'trial') as empresas_trial,
    (SELECT COUNT(*) FROM empresas WHERE status = 'aguardando_aprovacao') as empresas_aguardando,
    (SELECT COUNT(*) FROM empresas WHERE status = 'suspenso') as empresas_suspensas,
    (SELECT COUNT(*) FROM usuarios WHERE ativo = TRUE) as usuarios_ativos,
    (SELECT COUNT(*) FROM orcamentos WHERE MONTH(created_at) = MONTH(NOW())) as orcamentos_mes,
    (SELECT COUNT(*) FROM vendas WHERE MONTH(created_at) = MONTH(NOW())) as vendas_mes,
    (SELECT SUM(total) FROM vendas WHERE MONTH(created_at) = MONTH(NOW())) as faturamento_mes;

-- 5. Empresas mais ativas (por número de orçamentos)
SELECT 
    e.razao_social,
    e.email,
    e.status,
    p.nome as plano,
    COUNT(o.id) as total_orcamentos,
    SUM(o.total) as valor_total_orcamentos
FROM empresas e
LEFT JOIN orcamentos o ON o.empresa_id = e.id
LEFT JOIN planos p ON e.plano_id = p.id
WHERE e.status IN ('ativo', 'trial')
GROUP BY e.id
ORDER BY total_orcamentos DESC
LIMIT 20;

-- ============================================
-- CONSULTAS PARA VENDEDORES
-- ============================================

-- 6. Meus orçamentos (substitua {EMPRESA_ID})
SELECT 
    o.numero,
    o.data_emissao,
    o.data_validade,
    c.nome as cliente,
    o.total,
    o.status,
    o.pdf_gerado,
    u.nome as vendedor
FROM orcamentos o
INNER JOIN clientes c ON o.cliente_id = c.id
INNER JOIN usuarios u ON o.usuario_id = u.id
WHERE o.empresa_id = {EMPRESA_ID}
ORDER BY o.created_at DESC;

-- 7. Minhas vendas do mês (substitua {EMPRESA_ID})
SELECT 
    v.numero,
    v.data_venda,
    c.nome as cliente,
    v.total,
    v.forma_pagamento,
    v.status,
    u.nome as vendedor
FROM vendas v
INNER JOIN clientes c ON v.cliente_id = c.id
INNER JOIN usuarios u ON v.usuario_id = u.id
WHERE v.empresa_id = {EMPRESA_ID}
  AND MONTH(v.data_venda) = MONTH(NOW())
  AND YEAR(v.data_venda) = YEAR(NOW())
ORDER BY v.data_venda DESC;

-- 8. Produtos com estoque baixo (substitua {EMPRESA_ID})
SELECT 
    p.codigo,
    p.nome,
    c.nome as categoria,
    p.estoque_atual,
    p.estoque_minimo,
    p.preco_venda
FROM produtos p
LEFT JOIN categorias c ON p.categoria_id = c.id
WHERE p.empresa_id = {EMPRESA_ID}
  AND p.estoque_atual <= p.estoque_minimo
  AND p.ativo = TRUE
ORDER BY p.estoque_atual ASC;

-- 9. Top 10 produtos mais vendidos (substitua {EMPRESA_ID})
SELECT 
    p.nome,
    p.codigo,
    SUM(vi.quantidade) as total_vendido,
    SUM(vi.subtotal) as valor_total,
    COUNT(DISTINCT v.id) as numero_vendas
FROM venda_itens vi
INNER JOIN produtos p ON vi.produto_id = p.id
INNER JOIN vendas v ON vi.venda_id = v.id
WHERE v.empresa_id = {EMPRESA_ID}
  AND v.status = 'pago'
GROUP BY p.id
ORDER BY total_vendido DESC
LIMIT 10;

-- 10. Clientes que mais compraram (substitua {EMPRESA_ID})
SELECT 
    c.nome,
    c.email,
    c.telefone,
    COUNT(v.id) as total_compras,
    SUM(v.total) as valor_total,
    MAX(v.data_venda) as ultima_compra
FROM clientes c
INNER JOIN vendas v ON v.cliente_id = c.id
WHERE c.empresa_id = {EMPRESA_ID}
  AND v.status = 'pago'
GROUP BY c.id
ORDER BY valor_total DESC
LIMIT 20;

-- ============================================
-- RELATÓRIOS FINANCEIROS
-- ============================================

-- 11. Faturamento por mês (últimos 12 meses) - substitua {EMPRESA_ID}
SELECT 
    DATE_FORMAT(data_venda, '%Y-%m') as mes,
    COUNT(*) as total_vendas,
    SUM(total) as faturamento,
    AVG(total) as ticket_medio
FROM vendas
WHERE empresa_id = {EMPRESA_ID}
  AND status = 'pago'
  AND data_venda >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
GROUP BY DATE_FORMAT(data_venda, '%Y-%m')
ORDER BY mes DESC;

-- 12. Taxa de conversão de orçamentos (substitua {EMPRESA_ID})
SELECT 
    COUNT(*) as total_orcamentos,
    SUM(CASE WHEN status = 'convertido' THEN 1 ELSE 0 END) as orcamentos_convertidos,
    SUM(CASE WHEN status = 'aprovado' THEN 1 ELSE 0 END) as orcamentos_aprovados,
    SUM(CASE WHEN status = 'rejeitado' THEN 1 ELSE 0 END) as orcamentos_rejeitados,
    SUM(CASE WHEN status = 'pendente' THEN 1 ELSE 0 END) as orcamentos_pendentes,
    ROUND((SUM(CASE WHEN status = 'convertido' THEN 1 ELSE 0 END) / COUNT(*)) * 100, 2) as taxa_conversao
FROM orcamentos
WHERE empresa_id = {EMPRESA_ID}
  AND data_emissao >= DATE_SUB(NOW(), INTERVAL 3 MONTH);

-- ============================================
-- MANUTENÇÃO E LIMPEZA
-- ============================================

-- 13. Limpar orçamentos expirados (marcar como expirado)
UPDATE orcamentos 
SET status = 'expirado'
WHERE status = 'pendente'
  AND data_validade < CURDATE();

-- 14. Limpar tokens de reset de senha expirados
UPDATE usuarios 
SET token_reset_senha = NULL, token_reset_expira = NULL
WHERE token_reset_expira < NOW();

-- 15. Listar logs de atividades suspeitas (múltiplas tentativas de login)
SELECT 
    e.razao_social,
    u.nome,
    u.email,
    COUNT(*) as tentativas,
    MAX(l.created_at) as ultima_tentativa,
    l.ip_address
FROM logs_atividades l
INNER JOIN usuarios u ON l.usuario_id = u.id
INNER JOIN empresas e ON l.empresa_id = e.id
WHERE l.acao = 'login_falhou'
  AND l.created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
GROUP BY u.id, l.ip_address
HAVING tentativas >= 3
ORDER BY tentativas DESC;

-- ============================================
-- BACKUP E EXPORTAÇÃO
-- ============================================

-- 16. Exportar dados de uma empresa (substitua {EMPRESA_ID})
-- Empresas
SELECT * FROM empresas WHERE id = {EMPRESA_ID};

-- Usuários
SELECT * FROM usuarios WHERE empresa_id = {EMPRESA_ID};

-- Clientes
SELECT * FROM clientes WHERE empresa_id = {EMPRESA_ID};

-- Produtos
SELECT * FROM produtos WHERE empresa_id = {EMPRESA_ID};

-- Orçamentos
SELECT * FROM orcamentos WHERE empresa_id = {EMPRESA_ID};

-- Vendas
SELECT * FROM vendas WHERE empresa_id = {EMPRESA_ID};

-- ============================================
-- VIEWS ÚTEIS
-- ============================================

-- View: Dashboard da empresa
CREATE OR REPLACE VIEW vw_dashboard_empresa AS
SELECT 
    e.id as empresa_id,
    e.razao_social,
    e.status,
    (SELECT COUNT(*) FROM usuarios WHERE empresa_id = e.id AND ativo = TRUE) as total_usuarios,
    (SELECT COUNT(*) FROM clientes WHERE empresa_id = e.id AND ativo = TRUE) as total_clientes,
    (SELECT COUNT(*) FROM produtos WHERE empresa_id = e.id AND ativo = TRUE) as total_produtos,
    (SELECT COUNT(*) FROM orcamentos WHERE empresa_id = e.id AND MONTH(created_at) = MONTH(NOW())) as orcamentos_mes,
    (SELECT COUNT(*) FROM vendas WHERE empresa_id = e.id AND MONTH(created_at) = MONTH(NOW())) as vendas_mes,
    (SELECT SUM(total) FROM vendas WHERE empresa_id = e.id AND MONTH(created_at) = MONTH(NOW()) AND status = 'pago') as faturamento_mes
FROM empresas e;

-- View: Orçamentos pendentes
CREATE OR REPLACE VIEW vw_orcamentos_pendentes AS
SELECT 
    o.id,
    o.numero,
    e.razao_social as empresa,
    c.nome as cliente,
    o.total,
    o.data_emissao,
    o.data_validade,
    DATEDIFF(o.data_validade, CURDATE()) as dias_para_vencer,
    u.nome as vendedor
FROM orcamentos o
INNER JOIN empresas e ON o.empresa_id = e.id
INNER JOIN clientes c ON o.cliente_id = c.id
INNER JOIN usuarios u ON o.usuario_id = u.id
WHERE o.status = 'pendente'
  AND o.data_validade >= CURDATE()
ORDER BY o.data_validade ASC;

-- ============================================
-- PROCEDURES ÚTEIS
-- ============================================

-- Procedure: Converter orçamento em venda
DELIMITER //
CREATE PROCEDURE sp_converter_orcamento_em_venda(
    IN p_orcamento_id INT,
    IN p_forma_pagamento VARCHAR(50),
    IN p_parcelas INT
)
BEGIN
    DECLARE v_empresa_id INT;
    DECLARE v_usuario_id INT;
    DECLARE v_cliente_id INT;
    DECLARE v_total DECIMAL(10,2);
    DECLARE v_numero_venda VARCHAR(50);
    DECLARE v_venda_id INT;
    
    -- Buscar dados do orçamento
    SELECT empresa_id, usuario_id, cliente_id, total
    INTO v_empresa_id, v_usuario_id, v_cliente_id, v_total
    FROM orcamentos
    WHERE id = p_orcamento_id;
    
    -- Gerar número da venda
    SET v_numero_venda = CONCAT('VND-', LPAD(p_orcamento_id, 6, '0'));
    
    -- Criar venda
    INSERT INTO vendas (empresa_id, usuario_id, cliente_id, orcamento_id, numero, data_venda, subtotal, total, forma_pagamento, parcelas, status)
    VALUES (v_empresa_id, v_usuario_id, v_cliente_id, p_orcamento_id, v_numero_venda, CURDATE(), v_total, v_total, p_forma_pagamento, p_parcelas, 'pendente');
    
    SET v_venda_id = LAST_INSERT_ID();
    
    -- Copiar itens do orçamento para a venda
    INSERT INTO venda_itens (venda_id, produto_id, descricao, quantidade, preco_unitario, desconto, subtotal)
    SELECT v_venda_id, produto_id, descricao, quantidade, preco_unitario, desconto, subtotal
    FROM orcamento_itens
    WHERE orcamento_id = p_orcamento_id;
    
    -- Atualizar orçamento
    UPDATE orcamentos
    SET status = 'convertido', convertido_venda_id = v_venda_id, data_conversao = NOW()
    WHERE id = p_orcamento_id;
    
    -- Retornar ID da venda
    SELECT v_venda_id as venda_id;
END //
DELIMITER ;

-- Exemplo de uso:
-- CALL sp_converter_orcamento_em_venda(1, 'pix', 1);

