# 🚀 Guia de Instalação - SalesFlow

## 📋 Pré-requisitos

Antes de instalar o SalesFlow, certifique-se de ter:

- ✅ **PHP 7.4 ou superior**
- ✅ **MySQL 5.7 ou superior** (ou MariaDB 10.2+)
- ✅ **Servidor Web** (Apache, Nginx ou XAMPP)
- ✅ **Composer** (para instalar dependências PHP)
- ✅ **Extensões PHP**:
  - PDO
  - PDO_MySQL
  - JSON
  - MBString
  - OpenSSL

---

## 🔧 Instalação Rápida (Recomendado)

### Opção 1: Instalador Web

1. **Copie os arquivos** para a pasta do seu servidor web:
   ```bash
   # XAMPP
   c:\xampp\htdocs\sistema_de_venda\
   
   # WAMP
   c:\wamp64\www\sistema_de_venda\
   
   # Linux
   /var/www/html/sistema_de_venda/
   ```

2. **Acesse o instalador** no navegador:
   ```
   http://localhost/sistema_de_venda/install.php
   ```

3. **Siga os 3 passos**:
   - ✅ Passo 1: Verificação de requisitos
   - ✅ Passo 2: Configuração do banco de dados
   - ✅ Passo 3: Finalização

4. **Pronto!** Faça login com:
   - **Email:** admin@salesflow.com
   - **Senha:** password

---

## 🛠️ Instalação Manual

### 1. Instalar Dependências

```bash
# Navegue até a pasta do projeto
cd c:\xampp\htdocs\sistema_de_venda

# Instale as dependências via Composer
composer install
```

### 2. Configurar Banco de Dados

**Opção A: Via phpMyAdmin**

1. Acesse: `http://localhost/phpmyadmin`
2. Crie um novo banco de dados: `salesflow_db`
3. Importe o arquivo: `database/schema.sql`

**Opção B: Via Linha de Comando**

```bash
# Acesse o MySQL
mysql -u root -p

# Crie o banco de dados
CREATE DATABASE salesflow_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Use o banco
USE salesflow_db;

# Importe o schema
source database/schema.sql;

# Saia
exit;
```

### 3. Configurar Credenciais

Edite o arquivo `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'salesflow_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Sua senha do MySQL
```

### 4. Criar Diretórios

```bash
# Windows (PowerShell)
New-Item -ItemType Directory -Path uploads, pdfs

# Linux/Mac
mkdir uploads pdfs
chmod 755 uploads pdfs
```

### 5. Acessar o Sistema

Abra no navegador:
```
http://localhost/sistema_de_venda/login.php
```

**Credenciais padrão:**
- Email: `admin@salesflow.com`
- Senha: `password`

⚠️ **IMPORTANTE:** Altere a senha após o primeiro login!

---

## 🌐 Configuração para Produção

### 1. Configurar APP_URL

Edite `config/database.php`:

```php
define('APP_URL', 'https://seudominio.com.br');
define('APP_ENV', 'production');
```

### 2. Configurar SMTP (Email)

```php
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'seu-email@gmail.com');
define('SMTP_PASS', 'sua-senha-app');
define('SMTP_FROM', 'noreply@seudominio.com');
```

### 3. Configurar SSL/HTTPS

**Apache (.htaccess):**

```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

**Nginx:**

```nginx
server {
    listen 80;
    server_name seudominio.com.br;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl;
    server_name seudominio.com.br;
    
    ssl_certificate /path/to/cert.pem;
    ssl_certificate_key /path/to/key.pem;
    
    root /var/www/html/sistema_de_venda;
    index index.php;
    
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }
    
    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
        fastcgi_index index.php;
        include fastcgi_params;
    }
}
```

### 4. Permissões de Arquivos

```bash
# Linux
chown -R www-data:www-data /var/www/html/sistema_de_venda
chmod -R 755 /var/www/html/sistema_de_venda
chmod -R 775 uploads pdfs
```

### 5. Segurança

1. **Delete o instalador:**
   ```bash
   rm install.php
   ```

2. **Proteja arquivos sensíveis:**
   
   Crie `.htaccess` na pasta `config/`:
   ```apache
   Deny from all
   ```

3. **Ative logs de erro:**
   
   Em `config/database.php`:
   ```php
   if (APP_ENV === 'production') {
       ini_set('display_errors', 0);
       ini_set('log_errors', 1);
       ini_set('error_log', __DIR__ . '/../logs/php-errors.log');
   }
   ```

---

## 📱 Testando em Dispositivos Móveis

### Opção 1: Usar IP Local

1. **Descubra seu IP:**
   ```bash
   # Windows
   ipconfig
   
   # Linux/Mac
   ifconfig
   ```

2. **Acesse do celular:**
   ```
   http://192.168.1.100/sistema_de_venda/
   ```

### Opção 2: Usar ngrok (Túnel)

```bash
# Instale o ngrok
# https://ngrok.com/download

# Execute
ngrok http 80

# Acesse a URL fornecida
https://abc123.ngrok.io/sistema_de_venda/
```

---

## 🔍 Solução de Problemas

### Erro: "Access denied for user"

**Solução:** Verifique as credenciais em `config/database.php`

### Erro: "Table doesn't exist"

**Solução:** Importe o arquivo `database/schema.sql` novamente

### Erro: "Class 'TCPDF' not found"

**Solução:** Execute `composer install` para instalar dependências

### Erro: "Permission denied" ao gerar PDF

**Solução:** 
```bash
chmod 775 pdfs
chown www-data:www-data pdfs
```

### Página em branco

**Solução:** Ative exibição de erros em `config/database.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### CSS/JS não carregam

**Solução:** Verifique se `APP_URL` está correto em `config/database.php`

---

## 📊 Estrutura de Pastas

```
sistema_de_venda/
├── assets/
│   ├── css/           # Arquivos CSS
│   └── js/            # Arquivos JavaScript
├── classes/           # Classes PHP
│   ├── Auth.php       # Autenticação
│   └── OrcamentoPDF.php # Geração de PDF
├── config/            # Configurações
│   └── database.php   # Config do banco
├── database/          # Scripts SQL
│   ├── schema.sql     # Schema completo
│   └── queries_uteis.sql # Queries úteis
├── includes/          # Includes PHP
│   ├── header.php     # Header padrão
│   ├── footer.php     # Footer padrão
│   └── session.php    # Gerenciamento de sessão
├── pdfs/              # PDFs gerados
├── uploads/           # Uploads de arquivos
├── cadastro.php       # Página de cadastro
├── login.php          # Página de login
├── dashboard.php      # Dashboard
├── orcamentos.php     # Orçamentos
├── vendas.php         # Vendas
├── produtos.php       # Produtos
├── clientes.php       # Clientes
├── relatorios.php     # Relatórios
├── configuracoes.php  # Configurações
└── install.php        # Instalador
```

---

## 🎓 Próximos Passos

Após a instalação:

1. ✅ Altere a senha do administrador
2. ✅ Configure o SMTP para envio de emails
3. ✅ Cadastre as categorias de produtos
4. ✅ Cadastre seus produtos
5. ✅ Cadastre seus clientes
6. ✅ Crie seu primeiro orçamento
7. ✅ Gere o PDF do orçamento
8. ✅ Converta o orçamento em venda

---

## 📞 Suporte

Para dúvidas ou problemas:

1. Consulte o arquivo `DATABASE-README.md`
2. Verifique os logs em `logs_atividades` no banco de dados
3. Ative o modo debug em `config/database.php`

---

## 🔄 Atualizações

Para atualizar o sistema:

1. Faça backup do banco de dados
2. Faça backup dos arquivos
3. Substitua os arquivos novos
4. Execute migrations se houver
5. Limpe o cache do navegador

---

**Desenvolvido com ❤️ para vendedores que querem crescer!**

