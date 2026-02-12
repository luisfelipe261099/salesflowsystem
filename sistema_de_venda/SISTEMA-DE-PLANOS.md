# 💎 SISTEMA DE PLANOS - SalesFlow

## 📋 RESUMO

Sistema completo de planos de assinatura implementado com 3 níveis:

1. **Plano Simples** (R$ 99,90/mês) - Vendedor autônomo
2. **Plano Business** (R$ 399,90/mês) - Até 50 vendedores
3. **Plano Premium** (R$ 499,90/mês) - Até 200 vendedores

---

## 🎯 DIFERENÇAS ENTRE OS PLANOS

### 💼 PLANO SIMPLES (R$ 99,90/mês)
**Público:** Vendedor autônomo individual

**Características:**
- ✅ 1 usuário (o próprio vendedor)
- ✅ Produtos ilimitados
- ✅ Clientes ilimitados
- ✅ Vendas e orçamentos ilimitados
- ✅ Relatórios completos
- ✅ PDF personalizado
- ✅ Chatbot WhatsApp
- ✅ Controle de estoque
- ❌ **SEM área administrativa** (apenas área de vendas)
- ❌ SEM gestão de equipe
- ❌ SEM comissões

**Interface:**
- Acessa apenas: `cliente/` (área de vendas)
- Tipo de usuário: `vendedor`
- Tipo de conta: `vendedor_autonomo`

---

### 🚀 PLANO BUSINESS (R$ 399,90/mês)
**Público:** Pequenas empresas com equipe de vendas

**Características:**
- ✅ Até 50 vendedores
- ✅ Produtos ilimitados
- ✅ Clientes ilimitados
- ✅ Vendas e orçamentos ilimitados
- ✅ **Área administrativa completa**
- ✅ Gestão de vendedores
- ✅ Relatórios por vendedor
- ✅ Comissões e metas
- ✅ Dashboard gerencial
- ✅ Chatbot WhatsApp
- ✅ Suporte prioritário

**Interface:**
- Gestor acessa: `admin_empresa/` (área administrativa) + `cliente/` (área de vendas)
- Vendedores acessam: `cliente/` (apenas área de vendas)
- Tipo de usuário gestor: `admin_empresa`
- Tipo de conta: `empresa`

---

### 👑 PLANO PREMIUM (R$ 499,90/mês)
**Público:** Grandes empresas

**Características:**
- ✅ Até 200 vendedores
- ✅ Tudo do Plano Business
- ✅ API para integrações
- ✅ Relatórios avançados
- ✅ Exportação de dados
- ✅ Suporte prioritário + WhatsApp

**Interface:**
- Mesma do Business, com recursos adicionais

---

## 🗂️ ESTRUTURA DE PASTAS

```
salesflow/
├── planos.php                      # Página de seleção de planos
├── cadastro.php                    # Cadastro com seleção de plano
├── login.php                       # Login
│
├── cliente/                        # Área de vendas (todos os usuários)
│   ├── dashboard.php
│   ├── vendas.php
│   ├── orcamentos.php
│   ├── produtos.php
│   ├── clientes.php
│   ├── relatorios.php
│   └── configuracoes.php
│
├── admin_empresa/                  # Área administrativa (Business/Premium)
│   ├── dashboard.php               # Dashboard administrativo
│   ├── vendedores.php              # Gestão de vendedores
│   ├── comissoes.php               # Gestão de comissões
│   ├── relatorios.php              # Relatórios gerenciais
│   ├── plano.php                   # Gerenciar plano/assinatura
│   └── configuracoes.php           # Configurações da empresa
│
├── admin/                          # Área do super admin (SalesFlow)
│   ├── dashboard.php
│   ├── empresas.php
│   └── usuarios.php
│
├── classes/
│   ├── PlanoManager.php            # Gerenciamento de planos
│   ├── Auth.php                    # Autenticação (atualizado)
│   └── Database.php
│
└── database/
    └── update-planos.sql           # Script de atualização do BD
```

---

## 🗄️ BANCO DE DADOS

### Tabelas Criadas/Atualizadas:

#### 1. **planos**
```sql
- id
- nome (Simples, Business, Premium)
- descricao
- preco_mensal
- max_usuarios (1, 50, 200)
- max_produtos
- max_clientes
- max_orcamentos_mes
- recursos (JSON)
- ativo
```

#### 2. **empresas** (campos adicionados)
```sql
- tipo_conta (vendedor_autonomo, empresa)
- data_vencimento_assinatura
- metodo_pagamento
- status_pagamento
```

#### 3. **usuarios** (campos adicionados)
```sql
- is_admin_empresa (0 ou 1)
```

#### 4. **assinaturas_historico** (nova)
```sql
- id
- empresa_id
- plano_id
- plano_anterior_id
- tipo_mudanca (upgrade, downgrade, renovacao, cancelamento, ativacao)
- valor_pago
- metodo_pagamento
- data_inicio
- data_fim
- status
```

#### 5. **uso_recursos** (nova)
```sql
- id
- empresa_id
- mes_referencia
- total_usuarios
- total_produtos
- total_clientes
- total_orcamentos
- total_vendas
- total_pdfs_gerados
- total_whatsapp_enviados
```

---

## 🔐 CONTROLE DE ACESSO

### Tipos de Usuário:

1. **admin_sistema**
   - Super administrador do SalesFlow
   - Acessa: `admin/`
   - Gerencia todas as empresas

2. **admin_empresa**
   - Gestor da empresa (Business/Premium)
   - Acessa: `admin_empresa/` + `cliente/`
   - Gerencia vendedores e comissões
   - `is_admin_empresa = 1`

3. **vendedor**
   - Vendedor comum ou autônomo (Simples)
   - Acessa: `cliente/`
   - Apenas área de vendas
   - `is_admin_empresa = 0`

### Verificações de Acesso:

```php
// Verificar se tem área administrativa
$planoManager = new PlanoManager();
$tem_area_admin = $planoManager->temAreaAdministrativa($empresa_id);

// Verificar se pode adicionar usuário
$resultado = $planoManager->podeAdicionarUsuario($empresa_id);

// Verificar se tem recurso específico
$tem_chatbot = $planoManager->temRecurso($empresa_id, 'chatbot_whatsapp');
```

---

## 🚀 FLUXO DE CADASTRO

### 1. Usuário acessa `planos.php`
- Visualiza os 3 planos disponíveis
- Clica em "Escolher Plano"

### 2. Redireciona para `cadastro.php?plano=X`
- **Se Plano Simples (ID=2):**
  - Tipo de conta: `vendedor_autonomo`
  - Tipo de pessoa: `fisica` (fixo)
  - Cria usuário tipo: `vendedor`
  
- **Se Business/Premium (ID=3 ou 4):**
  - Tipo de conta: `empresa`
  - Tipo de pessoa: `juridica` ou `fisica` (escolhe)
  - Cria usuário tipo: `admin_empresa`

### 3. Após cadastro
- Trial de 7 dias ativado
- Redireciona para login
- Após login, vai para área correspondente

---

## 📱 NAVEGAÇÃO

### Menu para Vendedor Autônomo (Plano Simples):
```
📊 Dashboard
📋 Orçamentos
💰 Vendas
👥 Clientes
📦 Produtos
📈 Relatórios
🤖 Chatbot WhatsApp
⚙️ Configurações
```

### Menu para Gestor (Business/Premium):
```
ÁREA ADMINISTRATIVA:
📊 Dashboard Admin
👥 Vendedores
💵 Comissões
📈 Relatórios
💎 Meu Plano
⚙️ Configurações
🔄 Ir para Vendas

ÁREA DE VENDAS:
(mesmo menu do vendedor autônomo)
```

---

## ⚙️ INSTALAÇÃO

### 1. Executar SQL no banco de produção:

```bash
# Acessar phpMyAdmin
# Selecionar banco: u182607388_salesflow_db
# Importar arquivo: database/update-planos.sql
```

### 2. Verificar arquivos criados:

```
✅ classes/PlanoManager.php
✅ planos.php
✅ admin_empresa/dashboard.php
✅ database/update-planos.sql
```

### 3. Arquivos modificados:

```
✅ cadastro.php
✅ classes/Auth.php
✅ includes/header.php
✅ config/database.php
```

---

## 🧪 TESTES

### Teste 1: Plano Simples
1. Acessar: `https://wkprodutosdelimpeza.com.br/salesflow/planos.php`
2. Clicar em "Escolher Simples"
3. Preencher cadastro
4. Fazer login
5. Verificar: Deve ir para `cliente/dashboard.php`
6. Verificar: Menu NÃO deve ter "Área Administrativa"

### Teste 2: Plano Business
1. Acessar: `https://wkprodutosdelimpeza.com.br/salesflow/planos.php`
2. Clicar em "Escolher Business"
3. Preencher cadastro
4. Fazer login
5. Verificar: Deve ir para `cliente/dashboard.php`
6. Verificar: Menu DEVE ter "Área Administrativa"
7. Clicar em "Área Administrativa"
8. Verificar: Deve ir para `admin_empresa/dashboard.php`

### Teste 3: Limites de Usuários
1. Login como gestor (Business)
2. Tentar adicionar 51º vendedor
3. Verificar: Deve mostrar erro de limite atingido

---

## 📊 RECURSOS POR PLANO

| Recurso | Simples | Business | Premium |
|---------|---------|----------|---------|
| Vendedores | 1 | 50 | 200 |
| Área Admin | ❌ | ✅ | ✅ |
| Comissões | ❌ | ✅ | ✅ |
| API | ❌ | ❌ | ✅ |
| Chatbot WhatsApp | ✅ | ✅ | ✅ |
| Relatórios | Completo | Avançado | Avançado |
| Suporte | Email | Prioritário | WhatsApp 24/7 |

---

## 🔄 PRÓXIMAS IMPLEMENTAÇÕES

### Fase 2 (Pendente):
- [ ] Página de gerenciamento de vendedores (`admin_empresa/vendedores.php`)
- [ ] Página de comissões (`admin_empresa/comissoes.php`)
- [ ] Página de gerenciamento de plano (`admin_empresa/plano.php`)
- [ ] Sistema de pagamento/cobrança
- [ ] Notificações de vencimento
- [ ] Upgrade/downgrade de plano
- [ ] Relatórios gerenciais avançados

---

## 📞 SUPORTE

Para dúvidas ou problemas:
1. Verificar logs de erro do PHP
2. Verificar console do navegador
3. Verificar se SQL foi executado corretamente
4. Verificar permissões de pastas

---

**Implementado em:** 08/11/2025  
**Versão:** 1.0  
**Status:** ✅ Pronto para testes

