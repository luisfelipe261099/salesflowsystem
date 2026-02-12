-- ============================================
-- RESET DO BANCO DE DADOS - SALESFLOW
-- ATENÇÃO: Este script apaga TODOS os dados!
-- ============================================

-- Desabilitar verificação de chaves estrangeiras
SET FOREIGN_KEY_CHECKS = 0;

-- Dropar todas as tabelas se existirem
DROP TABLE IF EXISTS logs_atividades;
DROP TABLE IF EXISTS venda_itens;
DROP TABLE IF EXISTS vendas;
DROP TABLE IF EXISTS orcamento_itens;
DROP TABLE IF EXISTS orcamentos;
DROP TABLE IF EXISTS produtos;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS empresas;
DROP TABLE IF EXISTS planos;

-- Reabilitar verificação de chaves estrangeiras
SET FOREIGN_KEY_CHECKS = 1;

-- Mensagem de sucesso
SELECT 'Banco de dados limpo com sucesso! Execute o schema.sql para recriar as tabelas.' AS mensagem;

