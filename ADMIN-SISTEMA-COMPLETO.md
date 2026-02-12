# 🔧 ADMINISTRADOR DO SISTEMA - GUIA COMPLETO

## 📋 RESUMO

Sistema completo de administração implementado para o **admin_sistema** gerenciar:
- ✅ Empresas (cadastrar, editar, aprovar, suspender)
- ✅ Usuários (cadastrar, editar, ativar/desativar)
- ✅ Planos (configurar preços, limites, recursos)
- ✅ Controle total do sistema SalesFlow

---

## 🎯 FUNCIONALIDADES DO ADMINISTRADOR

### 1. **Gestão de Empresas**

#### **Listar Empresas** (`admin/empresas.php`)
- Visualizar todas as empresas cadastradas
- Filtrar por status (Trial, Ativo, Aguardando, Suspenso, Cancelado)
- Buscar por nome, CNPJ, email
- Ver estatísticas: usuários, vendas, faturamento
- Ações rápidas: Aprovar, Suspender, Reativar, Editar

#### **Cadastrar Empresa** (`admin/empresa-cadastrar.php`)
- Criar nova empresa no sistema
- Definir plano inicial
- Definir tipo de conta (vendedor_autonomo ou empresa)
- Definir status inicial (Ativo, Trial, Aguardando)
- Criar usuário administrador da empresa
- **Diferencial:** Admin pode criar empresa já ativa (sem trial)

#### **Editar Empresa** (`admin/empresa-editar.php`)
- Alterar dados cadastrais
- Mudar plano (upgrade/downgrade)
- Alterar tipo de conta
- Alterar status
- Ver usuários da empresa
- Adicionar novos usuários

---

### 2. **Gestão de Usuários**

#### **Cadastrar Usuário** (`admin/usuario-cadastrar.php`)
- Adicionar usuário a qualquer empresa
- Definir tipo: Vendedor ou Gestor (admin_empresa)
- Verificar limite de usuários do plano
- Definir se está ativo ou inativo
- Criar senha inicial

#### **Editar Usuário** (`admin/usuario-editar.php`)
- Alterar dados do usuário
- Mudar tipo (Vendedor ↔ Gestor)
- Ativar/Desativar acesso
- Resetar senha
- Ver histórico de acessos

---

### 3. **Gestão de Planos**

#### **Configurar Planos** (`admin/planos.php`)
- Ver todos os planos disponíveis
- Estatísticas de uso por plano
- **Editar Preços:**
  - Alterar valor mensal de cada plano
  - Aplicado para novas assinaturas
  
- **Editar Limites:**
  - Máximo de usuários
  - Máximo de produtos
  - Máximo de clientes
  - Máximo de orçamentos/mês
  
- **Ativar/Desativar Planos:**
  - Ocultar planos não disponíveis
  - Manter empresas existentes no plano

---

## 📁 ARQUIVOS CRIADOS

```
admin/
├── dashboard.php              # Dashboard administrativo (já existia)
├── empresas.php               # Listagem de empresas (atualizado)
├── empresa-cadastrar.php      # Cadastrar nova empresa (NOVO)
├── empresa-editar.php         # Editar empresa (NOVO)
├── usuario-cadastrar.php      # Cadastrar usuário (NOVO)
├── usuario-editar.php         # Editar usuário (NOVO)
├── planos.php                 # Gestão de planos (NOVO)
└── usuarios.php               # Listagem de usuários (já existia)
```

---

## 🔐 CONTROLE DE ACESSO

### Verificação em todas as páginas:
```php
// Verificar se é admin do sistema
if ($_SESSION['usuario_tipo'] !== 'admin_sistema') {
    header('Location: ' . APP_URL . 'cliente/dashboard.php');
    exit;
}
```

### Proteções implementadas:
- ✅ Não permite editar empresa ID 1 (empresa admin)
- ✅ Não permite editar usuário admin_sistema
- ✅ Verifica limites de plano ao adicionar usuários
- ✅ Registra histórico de mudanças de plano

---

## 🎨 INTERFACE DO ADMINISTRADOR

### Menu Lateral (Sidebar):
```
🔧 Administração
   📊 Painel Admin
   🏢 Empresas (com badge de pendentes)
   👥 Usuários
   💎 Planos

➕ Ações Rápidas
   ➕ Nova Empresa
```

### Dashboard:
- Total de empresas
- Empresas aguardando aprovação (com badge)
- Empresas em trial
- Empresas ativas
- Lista de empresas pendentes
- Lista de trials expirando
- Últimas empresas cadastradas

---

## 📊 FLUXOS DE TRABALHO

### **Fluxo 1: Cadastrar Nova Empresa**

1. Admin acessa `admin/empresa-cadastrar.php`
2. Preenche dados da empresa:
   - Tipo de pessoa (Jurídica/Física)
   - Razão social, CNPJ/CPF, email, endereço
3. Seleciona plano (Trial, Simples, Business, Premium)
4. Define tipo de conta:
   - **Vendedor Autônomo:** Sem área administrativa
   - **Empresa:** Com área administrativa
5. Define status inicial:
   - **Ativo:** Já aprovado, sem trial
   - **Trial:** 7 dias de teste
   - **Aguardando:** Precisa aprovação
6. Cria usuário administrador:
   - Nome, email, senha
7. Sistema cria:
   - Registro na tabela `empresas`
   - Registro na tabela `usuarios`
   - Se tipo = empresa → `is_admin_empresa = 1`
   - Se status = ativo → `aprovado_por = admin_id`

---

### **Fluxo 2: Aprovar Empresa Aguardando**

1. Admin vê badge no menu "Empresas" com número de pendentes
2. Acessa `admin/empresas.php`
3. Vê lista de empresas com status "Aguardando Aprovação"
4. Clica em "✅ Aprovar"
5. Sistema:
   - Atualiza `status = 'ativo'`
   - Define `aprovado_por = admin_id`
   - Define `data_aprovacao = NOW()`
6. Empresa pode operar normalmente

---

### **Fluxo 3: Mudar Plano de Empresa**

1. Admin acessa `admin/empresa-editar.php?id=X`
2. Vê informações do plano atual:
   - Nome do plano
   - Preço mensal
   - Usuários cadastrados / Limite
   - Status
3. Seleciona novo plano no dropdown
4. Clica em "💾 Salvar Alterações"
5. Sistema:
   - Atualiza `empresas.plano_id`
   - Cria registro em `assinaturas_historico`
   - Tipo de mudança: upgrade ou downgrade
   - Verifica se empresa está dentro dos novos limites

---

### **Fluxo 4: Adicionar Usuário a Empresa**

1. Admin acessa `admin/empresa-editar.php?id=X`
2. Vê lista de usuários da empresa
3. Clica em "➕ Adicionar Usuário"
4. Redireciona para `admin/usuario-cadastrar.php?empresa_id=X`
5. Sistema verifica limite de usuários do plano
6. Se dentro do limite:
   - Preenche nome, email, senha
   - Define tipo: Vendedor ou Gestor
   - Define se está ativo
7. Sistema cria usuário
8. Redireciona de volta para edição da empresa

---

### **Fluxo 5: Configurar Preços e Limites**

1. Admin acessa `admin/planos.php`
2. Vê cards com todos os planos:
   - Preço atual
   - Total de empresas no plano
   - Empresas ativas
   - Limites atuais
3. **Para alterar preço:**
   - Clica em "💰 Preço"
   - Modal abre
   - Digita novo valor
   - Salva
4. **Para alterar limites:**
   - Clica em "📊 Limites"
   - Modal abre
   - Ajusta: usuários, produtos, clientes, orçamentos
   - Salva
5. **Para ativar/desativar:**
   - Clica no botão de status
   - Plano fica oculto para novos cadastros
   - Empresas existentes mantêm o plano

---

## 🔄 INTEGRAÇÕES

### Com PlanoManager:
```php
$planoManager = new PlanoManager();

// Verificar se pode adicionar usuário
$pode = $planoManager->podeAdicionarUsuario($empresa_id);

// Verificar se tem área administrativa
$tem_admin = $planoManager->temAreaAdministrativa($empresa_id);

// Atualizar plano
$planoManager->atualizarPlano($empresa_id, $novo_plano_id, 'admin');
```

### Com Auth:
```php
$auth = new Auth();

// Registrar empresa e usuário
$resultado = $auth->registrar($dados);
```

---

## 📈 ESTATÍSTICAS E RELATÓRIOS

### Dashboard Admin mostra:
- Total de empresas cadastradas
- Empresas aguardando aprovação
- Empresas em trial
- Empresas ativas
- Empresas próximas de expirar trial
- Últimas empresas cadastradas

### Página de Planos mostra:
- Total de empresas por plano
- Empresas ativas por plano
- Receita potencial (empresas ativas × preço)

---

## ⚙️ CONFIGURAÇÕES ESPECIAIS

### Empresa Admin (ID 1):
- **Não pode ser editada** via interface
- **Não aparece** nas listagens
- Reservada para usuário admin_sistema

### Validações:
- Email único no sistema
- Senha mínima de 6 caracteres
- CNPJ/CPF obrigatório conforme tipo de pessoa
- Verificação de limites de plano

---

## 🚀 COMO USAR

### 1. **Primeiro Acesso:**
```
URL: https://wkprodutosdelimpeza.com.br/salesflow/login.php
Email: admin@salesflow.com (ou o que foi configurado)
Senha: (senha do admin_sistema)
```

### 2. **Cadastrar Primeira Empresa:**
1. Menu → ➕ Nova Empresa
2. Preencher dados
3. Selecionar plano
4. Criar usuário admin da empresa
5. Salvar

### 3. **Gerenciar Planos:**
1. Menu → 💎 Planos
2. Ajustar preços conforme mercado
3. Ajustar limites conforme necessidade
4. Ativar/desativar planos

### 4. **Aprovar Empresas:**
1. Menu → 🏢 Empresas
2. Filtrar por "Aguardando Aprovação"
3. Revisar dados
4. Clicar em "✅ Aprovar"

---

## 🎯 CASOS DE USO

### **Caso 1: Cliente quer plano customizado**
1. Admin cria novo plano em `admin/planos.php`
2. Define preço e limites específicos
3. Cadastra empresa com esse plano
4. Cliente recebe acesso

### **Caso 2: Empresa quer upgrade**
1. Admin acessa edição da empresa
2. Muda plano de Simples → Business
3. Sistema registra mudança
4. Empresa ganha acesso à área administrativa

### **Caso 3: Empresa não pagou**
1. Admin acessa edição da empresa
2. Muda status para "Suspenso"
3. Usuários não conseguem mais fazer login
4. Quando pagar, admin reativa

### **Caso 4: Adicionar vendedor**
1. Empresa no plano Business (50 usuários)
2. Tem 10 usuários cadastrados
3. Admin adiciona mais 1 vendedor
4. Sistema permite (dentro do limite)
5. Se tentar adicionar o 51º, sistema bloqueia

---

## 📝 OBSERVAÇÕES IMPORTANTES

1. **Backup antes de mudanças:**
   - Sempre fazer backup antes de alterar planos
   - Mudanças de preço afetam novas assinaturas

2. **Limites de plano:**
   - Sistema verifica automaticamente
   - Não permite ultrapassar limites
   - Admin pode aumentar limite do plano

3. **Histórico:**
   - Todas as mudanças de plano são registradas
   - Tabela `assinaturas_historico`
   - Útil para auditoria

4. **Segurança:**
   - Senhas são criptografadas (password_hash)
   - Sessões verificadas em todas as páginas
   - SQL injection protegido (prepared statements)

---

## ✅ CHECKLIST DE IMPLEMENTAÇÃO

- [x] Página de cadastro de empresa
- [x] Página de edição de empresa
- [x] Página de cadastro de usuário
- [x] Página de edição de usuário
- [x] Página de gestão de planos
- [x] Atualização do menu admin
- [x] Integração com PlanoManager
- [x] Validações de limites
- [x] Mensagens de sucesso/erro
- [x] Histórico de mudanças
- [x] Proteções de segurança

---

## 🎉 PRONTO PARA USO!

O sistema está completo e pronto para o administrador gerenciar:
- ✅ Empresas
- ✅ Usuários
- ✅ Planos
- ✅ Aprovações
- ✅ Limites
- ✅ Configurações

**Próximo passo:** Executar o SQL de atualização e testar! 🚀

