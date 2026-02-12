# 🚀 SalesFlow - Sistema de Gestão Comercial SaaS

Sistema moderno e elegante de gestão comercial com design inspirado na Apple, desenvolvido para ser alugado como SaaS para vendedores de diversas empresas.

## ✨ Características

### 🎨 Design Moderno
- **Interface Apple-Inspired**: Design clean, elegante e minimalista
- **Totalmente Responsivo**: Funciona perfeitamente em celular, tablet, iPad e desktop
- **Animações Suaves**: Transições e animações fluidas para melhor UX
- **Dark Mode Ready**: Preparado para implementação de tema escuro
- **Mobile-First**: Otimizado para dispositivos móveis com touch targets de 44x44px

### 📱 Multi-Dispositivo (100% Otimizado)
- ✅ Desktop (1920px+)
- ✅ Laptop (1366px - 1920px)
- ✅ Tablet (768px - 1024px)
- ✅ iPad (1024px)
- ✅ Mobile (320px - 768px)
- ✅ iPhone SE, 12, 13, 14, Pro Max
- ✅ Android (todos os tamanhos)
- ✅ Portrait e Landscape modes
- ✅ Safe Area support (iPhone X+)

### 🎯 Funcionalidades Principais

#### 📊 Dashboard
- Métricas em tempo real
- Gráficos interativos (Chart.js)
- Atividades recentes
- Indicadores de performance

#### 📋 Gestão de Orçamentos
- Criação rápida de orçamentos
- Sistema de aprovação
- Conversão para vendas
- Filtros avançados
- Status tracking

#### 💰 Gestão de Vendas
- Controle completo de vendas
- Múltiplas formas de pagamento
- Baixa automática no estoque
- Histórico detalhado

#### 📦 Controle de Estoque
- Cadastro de produtos
- Controle de quantidade
- Alertas de estoque baixo
- Organização por empresa

#### 👥 Gestão de Clientes
- Cadastro completo
- Histórico de compras
- Dados de contato
- Segmentação

#### 📈 Relatórios e Analytics
- Relatórios customizáveis
- Exportação de dados
- Gráficos e métricas
- Análise de performance

## 🗂️ Estrutura do Projeto

```
sistema_de_venda/
├── assets/
│   ├── css/
│   │   ├── design-system.css        # Variáveis e sistema de design
│   │   ├── components.css           # Componentes reutilizáveis
│   │   ├── layout.css               # Layout principal (sidebar, header)
│   │   └── mobile-enhancements.css  # Otimizações mobile
│   └── js/
│       ├── app.js                   # Funcionalidades globais
│       ├── dashboard.js             # Gráficos do dashboard
│       └── icons.js                 # Biblioteca de ícones SVG
├── login.html                   # Tela de login
├── dashboard.html               # Dashboard principal
├── orcamentos.html              # Gestão de orçamentos
├── vendas.html                  # Gestão de vendas (a criar)
├── clientes.html                # Gestão de clientes (a criar)
├── produtos.html                # Gestão de produtos (a criar)
├── relatorios.html              # Relatórios (a criar)
├── configuracoes.html           # Configurações (a criar)
├── README.md                    # Documentação principal
└── MOBILE-IMPROVEMENTS.md       # Guia de melhorias mobile
```

## 🎨 Design System

### Cores Principais
- **Primary**: #007AFF (Azul Apple)
- **Secondary**: #5856D6 (Roxo)
- **Success**: #34C759 (Verde)
- **Warning**: #FF9500 (Laranja)
- **Danger**: #FF3B30 (Vermelho)

### Tipografia
- **Fonte**: SF Pro Display, -apple-system, BlinkMacSystemFont
- **Tamanhos**: 12px - 48px (escala modular)
- **Pesos**: 300, 400, 500, 600, 700

### Espaçamentos
- Sistema de espaçamento de 4px
- Escala: 4px, 8px, 12px, 16px, 20px, 24px, 32px, 40px, 48px, 64px, 80px

### Componentes
- Botões (Primary, Secondary, Outline, Ghost)
- Cards
- Inputs e Forms
- Badges
- Tabelas
- Modais
- Alerts
- Dropdowns

## 🚀 Como Usar

### 1. Abrir o Sistema
Simplesmente abra os arquivos HTML no navegador:
- `login.html` - Tela de login
- `dashboard.html` - Dashboard principal
- `orcamentos.html` - Gestão de orçamentos

### 2. Navegação
- **Desktop**: Use a sidebar lateral para navegar
- **Mobile**: Clique no menu hambúrguer para abrir a sidebar

### 3. Funcionalidades JavaScript
O sistema inclui várias funções utilitárias:

```javascript
// Notificações
Notification.success('Operação realizada com sucesso!');
Notification.error('Erro ao processar');
Notification.warning('Atenção!');
Notification.info('Informação importante');

// Modais
Modal.open('meuModal');
Modal.close('meuModal');
Modal.closeAll();

// Formatação
Format.currency(1500);        // R$ 1.500,00
Format.date(new Date());      // 08/11/2024
Format.phone('11999999999');  // (11) 99999-9999
Format.cpf('12345678900');    // 123.456.789-00

// Validação
Validate.email('teste@email.com');
Validate.cpf('12345678900');
Validate.phone('11999999999');

// Loading
Loading.show('Carregando...');
Loading.hide();
```

## 📦 Dependências

### Bibliotecas Externas
- **Chart.js 4.4.0**: Gráficos interativos
  ```html
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
  ```

### Sem Dependências Pesadas
- Não usa jQuery
- Não usa Bootstrap
- CSS e JavaScript puros
- Leve e performático

## 🎯 Próximos Passos

### Telas a Criar
- [ ] Vendas (vendas.html)
- [ ] Clientes (clientes.html)
- [ ] Produtos (produtos.html)
- [ ] Relatórios (relatorios.html)
- [ ] Configurações (configuracoes.html)

### Backend (PHP/MySQL)
1. Sistema de autenticação
2. API REST para CRUD
3. Integração com banco de dados
4. Sistema de permissões
5. Multi-tenancy (SaaS)

### Funcionalidades Avançadas
- [ ] Dark Mode
- [ ] Notificações em tempo real
- [ ] Chat interno
- [ ] Integração com WhatsApp
- [ ] Assinatura digital
- [ ] Exportação de PDF
- [ ] Integração com sistemas de pagamento
- [ ] Dashboard customizável

## 🔒 Segurança

### Implementar no Backend
- Autenticação JWT
- Proteção CSRF
- Sanitização de inputs
- Prepared statements
- Rate limiting
- Logs de auditoria

## 📱 Compatibilidade

### Navegadores Suportados
- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ Opera 76+

### Dispositivos Testados
- ✅ iPhone (iOS 14+)
- ✅ iPad (iPadOS 14+)
- ✅ Android (8.0+)
- ✅ Desktop (Windows, macOS, Linux)

## 💡 Dicas de Desenvolvimento

### CSS
- Use variáveis CSS para manter consistência
- Siga o design system estabelecido
- Mantenha componentes reutilizáveis
- Use mobile-first approach

### JavaScript
- Mantenha funções pequenas e focadas
- Use async/await para operações assíncronas
- Valide dados no frontend e backend
- Trate erros adequadamente

### Performance
- Minimize requisições HTTP
- Use lazy loading para imagens
- Implemente cache quando possível
- Otimize imagens e assets

## 📄 Licença

Este projeto é proprietário e destinado ao uso comercial como SaaS.

## 👨‍💻 Desenvolvimento

Sistema desenvolvido com foco em:
- **UX/UI Moderno**: Interface intuitiva e agradável
- **Performance**: Carregamento rápido e responsivo
- **Escalabilidade**: Preparado para crescer
- **Manutenibilidade**: Código limpo e organizado

---

**Versão**: 1.0.0  
**Última Atualização**: 08/11/2024

