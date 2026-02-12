# 📖 Guia de Uso - SalesFlow

## 🚀 Início Rápido

### 1. Instalação

Acesse o instalador web:
```
http://localhost/sistema_de_venda/install.php
```

Siga os 3 passos:
1. ✅ Verificação de requisitos
2. ✅ Configuração do banco de dados
3. ✅ Finalização

### 2. Primeiro Acesso

**Login Administrador do Sistema:**
- URL: `http://localhost/sistema_de_venda/login.php`
- Email: `admin@salesflow.com`
- Senha: `password`

⚠️ **IMPORTANTE:** Altere a senha após o primeiro login!

---

## 👥 Tipos de Usuários

### 1. Administrador do Sistema (admin_sistema)
- Acessa: `admin/dashboard.php`
- Pode:
  - ✅ Aprovar/rejeitar empresas
  - ✅ Gerenciar todas as empresas
  - ✅ Ver estatísticas globais
  - ✅ Configurar planos
  - ✅ Acessar relatórios gerais

### 2. Administrador da Empresa (admin_empresa)
- Acessa: `cliente/dashboard.php`
- Pode:
  - ✅ Gerenciar usuários da empresa
  - ✅ Criar/editar orçamentos
  - ✅ Gerenciar produtos
  - ✅ Gerenciar clientes
  - ✅ Ver relatórios da empresa
  - ✅ Configurar dados da empresa

### 3. Vendedor (vendedor)
- Acessa: `cliente/dashboard.php`
- Pode:
  - ✅ Criar orçamentos
  - ✅ Ver seus orçamentos
  - ✅ Gerar PDFs
  - ✅ Ver clientes
  - ✅ Ver produtos

---

## 🆓 Sistema de Trial

### Como Funciona

1. **Cadastro Novo Vendedor:**
   - Acesse: `cadastro.php`
   - Preencha os dados da empresa
   - Recebe **1 dia de trial grátis**
   - Status inicial: `trial`

2. **Durante o Trial:**
   - Acesso completo ao sistema
   - Pode criar orçamentos, produtos, clientes
   - Pode gerar PDFs
   - Alerta quando falta 1 dia para expirar

3. **Após Expiração do Trial:**
   - Status muda para: `aguardando_aprovacao`
   - Não pode mais fazer login
   - Aguarda aprovação do administrador

4. **Aprovação pelo Admin:**
   - Admin acessa: `admin/dashboard.php`
   - Vê empresas pendentes
   - Aprova ou rejeita
   - Se aprovado: status muda para `ativo`

---

## 📋 Fluxo de Trabalho

### Para Vendedores

#### 1. Cadastrar Produtos
```
cliente/produtos.php → Novo Produto
```
- Preencha código, nome, preço
- Defina estoque mínimo
- Escolha categoria
- Salve

#### 2. Cadastrar Clientes
```
cliente/clientes.php → Novo Cliente
```
- Escolha Pessoa Física ou Jurídica
- Preencha CPF/CNPJ
- Adicione endereço
- Salve

#### 3. Criar Orçamento
```
cliente/orcamentos.php → Novo Orçamento
```
- Selecione o cliente
- Defina data de validade
- Adicione produtos (múltiplos itens)
- Sistema calcula totais automaticamente
- Salve

#### 4. Gerar PDF
```
cliente/orcamentos.php → Ver PDF ou Gerar PDF
```
- Clique em "Gerar PDF" no orçamento
- PDF é criado automaticamente
- Pode baixar ou enviar por email

#### 5. Converter em Venda
```
cliente/orcamentos.php → Converter
```
- Orçamento aprovado vira venda
- Estoque é baixado automaticamente
- Status muda para "convertido"

---

## 🏢 Para Administradores do Sistema

### Aprovar Empresas

1. Acesse: `admin/dashboard.php`
2. Veja lista de "Empresas Aguardando Aprovação"
3. Clique em "✓ Aprovar" ou "✗ Rejeitar"
4. Empresa aprovada pode fazer login normalmente

### Gerenciar Empresas

```
admin/empresas.php
```
- Ver todas as empresas
- Filtrar por status
- Suspender/reativar empresas
- Ver estatísticas de uso

### Relatórios

```
admin/relatorios.php
```
- Empresas cadastradas por período
- Taxa de conversão trial → ativo
- Receita total
- Empresas mais ativas

---

## 📊 Estrutura de Pastas

```
sistema_de_venda/
├── admin/                  # Área administrativa
│   ├── dashboard.php       # Dashboard do admin
│   ├── empresas.php        # Gerenciar empresas
│   └── ...
├── cliente/                # Área do cliente
│   ├── dashboard.php       # Dashboard do cliente
│   ├── orcamentos.php      # Orçamentos
│   ├── produtos.php        # Produtos
│   ├── clientes.php        # Clientes
│   └── ...
├── api/                    # APIs REST (futuro)
├── assets/                 # CSS, JS, imagens
├── classes/                # Classes PHP
├── config/                 # Configurações
├── database/               # Scripts SQL
├── includes/               # Includes PHP
├── pdfs/                   # PDFs gerados
├── uploads/                # Uploads
├── index.php               # Redirecionamento inteligente
├── login.php               # Login
├── cadastro.php            # Cadastro
└── install.php             # Instalador
```

---

## 🔒 Segurança

### Senhas
- Todas as senhas são criptografadas com **bcrypt**
- Nunca armazenadas em texto plano
- Hash de 60 caracteres no banco

### SQL Injection
- Todas as queries usam **prepared statements**
- Parâmetros sempre escapados
- PDO com modo de erro exception

### XSS Protection
- Todos os outputs usam `htmlspecialchars()`
- Headers de segurança configurados
- CSP (Content Security Policy) opcional

### CSRF Protection
- Tokens CSRF em todos os formulários
- Validação no servidor
- Tokens únicos por sessão

### Logs de Auditoria
- Todas as ações são registradas
- Tabela `logs_atividades`
- Inclui: IP, user agent, dados antes/depois

---

## 📱 Mobile

O sistema é **100% responsivo**:

### Características Mobile
- ✅ Touch targets de 44x44px
- ✅ Font-size 16px (sem zoom no iOS)
- ✅ Safe Area para iPhone X+
- ✅ Menu lateral deslizante
- ✅ Layouts adaptados
- ✅ Gestos touch otimizados

### Testar no Celular

**Opção 1: IP Local**
```
http://192.168.1.100/sistema_de_venda/
```

**Opção 2: ngrok**
```bash
ngrok http 80
# Acesse a URL fornecida
```

---

## 🎨 Personalização

### Cores do Sistema

Edite `assets/css/design-system.css`:

```css
:root {
    --color-primary: #007AFF;      /* Azul principal */
    --color-secondary: #5856D6;    /* Roxo */
    --color-success: #34C759;      /* Verde */
    --color-warning: #FF9500;      /* Laranja */
    --color-danger: #FF3B30;       /* Vermelho */
}
```

### Logo da Empresa

1. Faça upload em `configuracoes.php`
2. Logo salvo em `uploads/logos/`
3. Aparece no PDF automaticamente

---

## 📄 Geração de PDF

### Como Funciona

1. Usa biblioteca **TCPDF**
2. Template HTML personalizado
3. Inclui logo da empresa
4. Tabela de itens
5. Totais e condições de pagamento

### Personalizar Template

Edite `classes/OrcamentoPDF.php`:

```php
private function gerarHTML($orcamento, $itens) {
    // Customize o HTML aqui
}
```

---

## 🔧 Manutenção

### Backup do Banco

```bash
# Via linha de comando
mysqldump -u root -p salesflow_db > backup.sql

# Via phpMyAdmin
Exportar → SQL → Executar
```

### Limpar Logs Antigos

```sql
DELETE FROM logs_atividades 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

### Expirar Orçamentos Antigos

```sql
UPDATE orcamentos 
SET status = 'expirado' 
WHERE data_validade < CURDATE() 
AND status = 'pendente';
```

---

## 🐛 Solução de Problemas

### Erro: "Session already started"
**Solução:** Verifique se não há `session_start()` duplicado

### Erro: "Class not found"
**Solução:** Execute `composer install`

### PDF não gera
**Solução:** 
```bash
chmod 775 pdfs
chown www-data:www-data pdfs
```

### CSS não carrega
**Solução:** Verifique caminhos relativos após mover arquivos

---

## 📞 Suporte

### Logs do Sistema

Ver logs de atividades:
```sql
SELECT * FROM logs_atividades 
ORDER BY created_at DESC 
LIMIT 100;
```

### Debug Mode

Ative em `config/database.php`:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

---

## 🎯 Próximas Funcionalidades

- [ ] Envio de email com PDF
- [ ] Integração com WhatsApp
- [ ] Relatórios avançados
- [ ] Gráficos interativos
- [ ] Exportar para Excel
- [ ] API REST completa
- [ ] App mobile nativo
- [ ] Integração com ERP

---

**Desenvolvido com ❤️ para vendedores que querem crescer!**

