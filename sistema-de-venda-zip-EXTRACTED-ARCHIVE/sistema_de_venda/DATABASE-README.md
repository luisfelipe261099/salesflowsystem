# 📊 SalesFlow - Sistema de Gestão Comercial Multi-Tenant

## 🎯 Visão Geral

Sistema completo de gestão comercial com:
- ✅ **Cadastro de vendedores com 1 dia de trial gratuito**
- ✅ **Aprovação de administrador para ativação permanente**
- ✅ **Multi-tenant (cada empresa isolada)**
- ✅ **Geração de PDF para orçamentos**
- ✅ **Controle completo de vendas, produtos e clientes**

---

## 🗄️ Estrutura do Banco de Dados

### Tabelas Principais:

1. **planos** - Planos de assinatura do sistema
2. **empresas** - Empresas/Tenants cadastradas
3. **usuarios** - Usuários do sistema
4. **clientes** - Clientes de cada empresa
5. **categorias** - Categorias de produtos
6. **produtos** - Catálogo de produtos
7. **orcamentos** - Orçamentos criados
8. **orcamento_itens** - Itens dos orçamentos
9. **vendas** - Vendas realizadas
10. **venda_itens** - Itens das vendas
11. **logs_atividades** - Log de todas as atividades

---

## 🚀 Instalação

### 1. Criar o Banco de Dados

```bash
# Acesse o MySQL
mysql -u root -p

# Execute o script SQL
source database/schema.sql
```

Ou importe via phpMyAdmin:
1. Abra phpMyAdmin
2. Crie um novo banco chamado `salesflow_db`
3. Importe o arquivo `database/schema.sql`

### 2. Instalar Dependências PHP

O sistema usa a biblioteca TCPDF para gerar PDFs. Instale via Composer:

```bash
# Navegue até a pasta do projeto
cd c:\xampp\htdocs\sistema_de_venda

# Instale o Composer (se ainda não tiver)
# Baixe em: https://getcomposer.org/download/

# Instale as dependências
composer require tecnickcom/tcpdf
```

### 3. Configurar o Banco de Dados

Edite o arquivo `config/database.php` e ajuste as credenciais:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'salesflow_db');
define('DB_USER', 'root');
define('DB_PASS', ''); // Sua senha do MySQL
```

### 4. Criar Diretórios Necessários

```bash
# Criar pasta para uploads
mkdir uploads
chmod 755 uploads

# Criar pasta para PDFs
mkdir pdfs
chmod 755 pdfs
```

---

## 👤 Usuário Administrador Padrão

Após importar o banco de dados, você terá um usuário administrador:

- **Email:** admin@salesflow.com
- **Senha:** password

⚠️ **IMPORTANTE:** Altere a senha no primeiro acesso!

---

## 🔐 Fluxo de Cadastro e Aprovação

### 1. Novo Vendedor se Cadastra

```
Vendedor preenche formulário → Sistema cria empresa com status "trial" → 
Trial válido por 1 dia → Vendedor pode usar o sistema normalmente
```

### 2. Trial Expira

```
Após 1 dia → Status muda para "aguardando_aprovacao" → 
Vendedor não consegue mais fazer login → Aguarda aprovação do admin
```

### 3. Administrador Aprova

```
Admin acessa painel → Vê empresas aguardando aprovação → 
Aprova a empresa → Status muda para "ativo" → 
Vendedor pode fazer login normalmente
```

---

## 📄 Geração de PDF de Orçamentos

### Como Funciona:

1. Vendedor cria um orçamento no sistema
2. Clica em "Gerar PDF"
3. Sistema gera PDF com:
   - Logo da empresa
   - Dados completos do orçamento
   - Itens com preços
   - Condições de pagamento
   - Observações
4. PDF é salvo na pasta `pdfs/`
5. Vendedor pode baixar e enviar para o cliente

### Exemplo de Uso:

```php
<?php
require_once 'classes/OrcamentoPDF.php';

$pdf = new OrcamentoPDF();
$resultado = $pdf->gerarPDF($orcamento_id);

if ($resultado['success']) {
    echo "PDF gerado: " . $resultado['url'];
} else {
    echo "Erro: " . $resultado['error'];
}
?>
```

---

## 🔑 Status das Empresas

| Status | Descrição |
|--------|-----------|
| **trial** | Período de teste de 1 dia |
| **aguardando_aprovacao** | Trial expirou, aguardando aprovação do admin |
| **ativo** | Empresa aprovada e ativa |
| **suspenso** | Empresa suspensa temporariamente |
| **cancelado** | Empresa cancelada |

---

## 👥 Tipos de Usuários

| Tipo | Descrição | Permissões |
|------|-----------|------------|
| **admin_sistema** | Administrador do SalesFlow | Acesso total, aprova empresas |
| **admin_empresa** | Administrador da empresa | Gerencia sua empresa |
| **gerente** | Gerente de vendas | Visualiza relatórios, aprova orçamentos |
| **vendedor** | Vendedor | Cria orçamentos e vendas |

---

## 📊 Planos Disponíveis

| Plano | Preço | Usuários | Produtos | Clientes | Orçamentos/mês |
|-------|-------|----------|----------|----------|----------------|
| **Gratuito** | R$ 0,00 | 1 | 50 | 50 | 20 |
| **Básico** | R$ 49,90 | 1 | 200 | 200 | 100 |
| **Profissional** | R$ 99,90 | 3 | 500 | 500 | 300 |
| **Empresarial** | R$ 199,90 | 10 | Ilimitado | Ilimitado | Ilimitado |

---

## 🔒 Segurança

### Recursos Implementados:

✅ **Senhas criptografadas** com bcrypt
✅ **Proteção contra SQL Injection** (prepared statements)
✅ **Bloqueio após 5 tentativas de login** (30 minutos)
✅ **Isolamento de dados** (multi-tenant)
✅ **Log de todas as atividades**
✅ **Validação de CPF/CNPJ**
✅ **Tokens de verificação de email**

---

## 📝 Exemplos de Uso

### Cadastrar Novo Vendedor

```php
<?php
require_once 'classes/Auth.php';

$auth = new Auth();

$dados = [
    'nome_responsavel' => 'João Silva',
    'email' => 'joao@empresa.com',
    'senha' => 'senha123',
    'tipo_pessoa' => 'juridica',
    'razao_social' => 'Empresa ABC Ltda',
    'nome_fantasia' => 'ABC',
    'cnpj' => '12.345.678/0001-90',
    'telefone' => '(11) 98765-4321'
];

$resultado = $auth->registrar($dados);

if ($resultado['success']) {
    echo "Cadastro realizado! Trial até: " . $resultado['data_fim_trial'];
} else {
    print_r($resultado['errors']);
}
?>
```

### Fazer Login

```php
<?php
require_once 'classes/Auth.php';

$auth = new Auth();
$resultado = $auth->login('joao@empresa.com', 'senha123');

if ($resultado['success']) {
    echo "Login realizado com sucesso!";
    // Dados do usuário em $_SESSION
} else {
    echo "Erro: " . $resultado['error'];
}
?>
```

### Verificar se Trial Expirou

```php
<?php
require_once 'config/database.php';

if (!verificarTrial($_SESSION['empresa_id'])) {
    echo "Seu trial expirou! Aguarde aprovação do administrador.";
    // Redirecionar para página de aguardando aprovação
}
?>
```

---

## 🎨 Integração com Frontend

As páginas HTML já criadas devem ser integradas com PHP:

1. **login.html** → `login.php` (processar login)
2. **dashboard.html** → `dashboard.php` (verificar sessão)
3. **orcamentos.html** → `orcamentos.php` (listar orçamentos)
4. **vendas.html** → `vendas.php` (listar vendas)
5. **produtos.html** → `produtos.php` (listar produtos)
6. **clientes.html** → `clientes.php` (listar clientes)

---

## 📧 Próximos Passos

### Funcionalidades a Implementar:

1. ✅ Banco de dados criado
2. ✅ Sistema de autenticação
3. ✅ Geração de PDF
4. ⏳ Painel do administrador para aprovar empresas
5. ⏳ Envio de email com PDF do orçamento
6. ⏳ Sistema de pagamento (integração com gateway)
7. ⏳ Notificações push
8. ⏳ Relatórios avançados
9. ⏳ API REST para integração

---

## 🆘 Suporte

Para dúvidas ou problemas:

1. Verifique os logs em `logs_atividades`
2. Ative o modo debug em `config/database.php`
3. Verifique permissões das pastas `uploads/` e `pdfs/`

---

## 📄 Licença

Sistema proprietário - SalesFlow © 2024

---

**Desenvolvido com ❤️ para vendedores que querem crescer!**

