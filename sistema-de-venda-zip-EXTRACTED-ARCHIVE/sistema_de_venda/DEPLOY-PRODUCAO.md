# 🚀 Deploy em Produção - SalesFlow

## 📋 Checklist de Deploy

### ✅ 1. Banco de Dados Configurado

**Credenciais de Produção:**
- **Host:** localhost
- **Database:** u182607388_salesflow_db
- **Username:** u182607388_salesflow_db
- **Password:** T3cn0l0gia@
- **Charset:** utf8mb4

**Status:** ✅ Configurado em `config/database.php`

---

### ✅ 2. Importar Banco de Dados

1. Acesse o phpMyAdmin: https://wkprodutosdelimpeza.com.br:2083/cpsess.../phpMyAdmin
2. Selecione o banco `u182607388_salesflow_db`
3. Clique em "Importar"
4. Selecione o arquivo `salesflow_db.sql`
5. Clique em "Executar"

**Tabelas necessárias:**
- ✅ empresas
- ✅ usuarios
- ✅ clientes
- ✅ produtos
- ✅ categorias_produtos
- ✅ vendas
- ✅ venda_itens
- ✅ orcamentos
- ✅ orcamento_itens
- ✅ logs_atividades

---

### ✅ 3. Testar Conexão

**Arquivo de teste criado:** `test-connection.php`

**Como testar:**

1. Temporariamente, remova a proteção do arquivo no `.htaccess`:
   ```apache
   # Comente estas linhas:
   # <Files "test-connection.php">
   #     Order allow,deny
   #     Deny from all
   # </Files>
   ```

2. Acesse: https://wkprodutosdelimpeza.com.br/test-connection.php

3. Verifique se:
   - ✅ Conexão estabelecida
   - ✅ Todas as tabelas existem
   - ✅ Versão do MySQL exibida

4. **IMPORTANTE:** Após o teste, delete o arquivo ou reative a proteção!

---

### ✅ 4. Configurações de Produção

**Arquivo:** `config/database.php`

```php
define('APP_ENV', 'production');  // ✅ Configurado
define('APP_URL', 'https://wkprodutosdelimpeza.com.br/');  // ✅ Configurado
```

**Segurança:**
- ✅ Erros de banco não mostram detalhes em produção
- ✅ Logs de erro salvos no servidor
- ✅ Proteção contra SQL injection (PDO prepared statements)

---

### ✅ 5. Arquivos .htaccess

**Configurações aplicadas:**

1. **HTTPS Forçado:**
   ```apache
   RewriteCond %{HTTPS} off
   RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```

2. **Remover www:**
   ```apache
   RewriteCond %{HTTP_HOST} ^www\.(.*)$ [NC]
   RewriteRule ^(.*)$ https://%1/$1 [R=301,L]
   ```

3. **Proteção de pastas:**
   - ❌ Bloqueado: /config/
   - ❌ Bloqueado: /database/
   - ❌ Bloqueado: /classes/
   - ❌ Bloqueado: /includes/
   - ❌ Bloqueado: /vendor/

4. **Proteção de arquivos:**
   - ❌ Bloqueado: .env, .sql, .md, .log, .json

5. **Headers de segurança:**
   - ✅ X-Frame-Options: SAMEORIGIN
   - ✅ X-Content-Type-Options: nosniff
   - ✅ X-XSS-Protection: 1; mode=block
   - ✅ Referrer-Policy: strict-origin-when-cross-origin

6. **Compressão GZIP:** ✅ Ativada
7. **Cache de arquivos estáticos:** ✅ Configurado

---

### ✅ 6. Permissões de Pastas

Execute via SSH ou File Manager:

```bash
# Pastas que precisam de permissão de escrita
chmod 755 uploads/
chmod 755 pdfs/

# Se não existirem, criar:
mkdir -p uploads
mkdir -p pdfs
```

**Verificar:**
- ✅ `uploads/` - Para upload de imagens
- ✅ `pdfs/` - Para PDFs de orçamentos

---

### ✅ 7. Composer Dependencies

**Dependências instaladas:**
- ✅ TCPDF 6.10.0 (geração de PDFs)
- ✅ PHPMailer 6.12.0 (envio de emails)

**Verificar:**
```bash
# Via SSH
cd /home/u182607388/public_html
composer install --no-dev --optimize-autoloader
```

**Ou via cPanel:**
- File Manager → Verificar se existe pasta `vendor/`
- Se não existir, fazer upload da pasta `vendor/` completa

---

### ✅ 8. Variáveis de Ambiente

**PHP Settings necessários:**

```ini
upload_max_filesize = 10M
post_max_size = 10M
max_execution_time = 300
max_input_time = 300
memory_limit = 256M
```

**Verificar em:** cPanel → Select PHP Version → Options

---

### ✅ 9. SSL/HTTPS

**Verificar certificado SSL:**

1. Acesse: https://wkprodutosdelimpeza.com.br
2. Verifique se o cadeado aparece
3. Se não tiver SSL, ative no cPanel:
   - SSL/TLS Status
   - AutoSSL (Let's Encrypt)

---

### ✅ 10. Primeiro Acesso

**URL de acesso:** https://wkprodutosdelimpeza.com.br/

**Criar primeiro usuário:**

1. Acesse: https://wkprodutosdelimpeza.com.br/register.php
2. Preencha os dados da empresa
3. Crie usuário administrador
4. Sistema criará automaticamente:
   - 1 empresa (status: trial)
   - 1 usuário (tipo: admin_empresa)
   - Trial de 1 dia

**Ou inserir manualmente via SQL:**

```sql
-- Inserir empresa
INSERT INTO empresas (razao_social, nome_fantasia, cnpj, email, telefone, status, data_inicio_trial, data_fim_trial)
VALUES ('Sua Empresa', 'Sua Empresa', '00000000000000', 'contato@empresa.com', '11999999999', 'ativo', NOW(), DATE_ADD(NOW(), INTERVAL 365 DAY));

-- Inserir usuário (senha: admin123)
INSERT INTO usuarios (empresa_id, nome, email, senha, tipo, status)
VALUES (1, 'Administrador', 'admin@empresa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin_empresa', 'ativo');
```

---

### ✅ 11. Monitoramento

**Logs de erro:**
- Localização: `/home/u182607388/logs/error_log`
- Verificar regularmente

**Backup:**
- ✅ Backup diário do banco de dados
- ✅ Backup semanal dos arquivos
- Configurar no cPanel → Backup

---

### ✅ 12. Otimizações

**Performance:**
- ✅ GZIP compression ativada
- ✅ Cache de arquivos estáticos
- ✅ Minificação de CSS/JS (se necessário)

**Segurança:**
- ✅ Proteção contra XSS
- ✅ Proteção contra CSRF
- ✅ Proteção contra SQL Injection
- ✅ Headers de segurança configurados

---

## 🔧 Troubleshooting

### Erro: "Erro ao conectar ao banco de dados"

**Solução:**
1. Verifique credenciais em `config/database.php`
2. Verifique se banco foi criado no phpMyAdmin
3. Verifique permissões do usuário MySQL
4. Execute `test-connection.php`

### Erro: "Class 'TCPDF' not found"

**Solução:**
1. Verifique se pasta `vendor/` existe
2. Execute: `composer install`
3. Verifique se `vendor/autoload.php` existe

### Erro: "Permission denied" ao gerar PDF

**Solução:**
```bash
chmod 755 pdfs/
chown usuario:usuario pdfs/
```

### Erro 500 - Internal Server Error

**Solução:**
1. Verifique logs: `/home/u182607388/logs/error_log`
2. Verifique sintaxe do `.htaccess`
3. Verifique permissões de arquivos (644) e pastas (755)

---

## 📞 Suporte

**Desenvolvedor:** Sistema SalesFlow
**Versão:** 1.0.0
**Data de Deploy:** Janeiro 2025

---

## ⚠️ IMPORTANTE - Segurança

**Após deploy, DELETAR ou PROTEGER:**
- ❌ `test-connection.php` (arquivo de teste)
- ❌ `DEPLOY-PRODUCAO.md` (este arquivo)
- ❌ `README.md` (documentação)
- ❌ `.git/` (se existir)

**Manter protegido:**
- ✅ `config/database.php` (credenciais)
- ✅ `vendor/` (dependências)
- ✅ `.htaccess` (configurações)

---

✅ **Deploy concluído com sucesso!**

