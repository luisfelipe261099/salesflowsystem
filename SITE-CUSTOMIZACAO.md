# 🎨 Guia de Customização - Site Institucional SalesFlow

Guia completo para customizar o site institucional de acordo com suas necessidades.

## 📝 Customizações Básicas

### 1. Alterar Cores

Edite `assets/css/site-institucional.css` e procure por `:root`:

```css
:root {
    --primary: #007AFF;        /* Azul principal */
    --secondary: #5856D6;      /* Roxo */
    --success: #34C759;        /* Verde */
    --warning: #FF9500;        /* Laranja */
    --danger: #FF3B30;         /* Vermelho */
}
```

**Exemplo:** Mudar para cores vermelhas:
```css
--primary: #FF3B30;
--secondary: #FF6B6B;
```

### 2. Alterar Tipografia

Edite a fonte em `site-institucional.html`:

```html
<!-- Altere esta linha -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<!-- Para outra fonte, por exemplo: -->
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
```

E atualize o CSS:
```css
--font-family: 'Poppins', sans-serif;
```

### 3. Alterar Logo

Edite `site-institucional.html` na navbar:

```html
<!-- Antes -->
<a class="navbar-brand fw-bold" href="#home">
    <span class="logo-icon">◆</span> SalesFlow
</a>

<!-- Depois -->
<a class="navbar-brand fw-bold" href="#home">
    <img src="assets/images/logo.png" alt="Logo" height="40">
</a>
```

### 4. Alterar Textos

Edite diretamente no `site-institucional.html`:

```html
<!-- Hero Title -->
<h1 class="hero-title">Seu Novo Título Aqui</h1>

<!-- Hero Subtitle -->
<p class="hero-subtitle">Sua nova descrição aqui</p>
```

## 🎯 Customizações Avançadas

### 1. Adicionar Nova Seção

1. Copie uma seção existente:
```html
<section id="nova-secao" class="nova-secao py-5">
    <div class="container-fluid px-4 px-lg-5">
        <!-- Seu conteúdo aqui -->
    </div>
</section>
```

2. Adicione CSS em `assets/css/site-institucional.css`:
```css
.nova-secao {
    background-color: #fff;
    padding: var(--spacing-2xl) 0;
}
```

3. Adicione link na navbar:
```html
<li class="nav-item"><a class="nav-link" href="#nova-secao">Nova Seção</a></li>
```

### 2. Alterar Planos de Preço

Edite a seção de pricing em `site-institucional.html`:

```html
<div class="pricing-card">
    <h3>Novo Plano</h3>
    <div class="price">R$ 199,90<span>/mês</span></div>
    <ul class="features-list">
        <li>✓ Feature 1</li>
        <li>✓ Feature 2</li>
        <li>✓ Feature 3</li>
    </ul>
    <a href="cadastro.php" class="btn btn-primary w-100">Começar</a>
</div>
```

### 3. Adicionar Formulário de Contato

Adicione ao HTML:
```html
<section id="contact" class="contact-section py-5">
    <div class="container-fluid px-4 px-lg-5">
        <h2 class="section-title">Entre em Contato</h2>
        <form data-ajax action="enviar-contato.php" method="POST">
            <div class="mb-3">
                <input type="text" class="form-control" name="nome" placeholder="Seu Nome" required>
            </div>
            <div class="mb-3">
                <input type="email" class="form-control" name="email" placeholder="Seu Email" required>
            </div>
            <div class="mb-3">
                <textarea class="form-control" name="mensagem" rows="5" placeholder="Sua Mensagem" required></textarea>
            </div>
            <button type="submit" class="btn btn-primary">Enviar</button>
        </form>
    </div>
</section>
```

### 4. Integrar Google Analytics

Adicione antes de `</head>`:
```html
<!-- Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=GA_ID"></script>
<script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', 'GA_ID');
</script>
```

### 5. Adicionar Chat ao Vivo

Integre Intercom, Zendesk ou similar:
```html
<!-- Intercom -->
<script>
    window.intercomSettings = {
        api_base: "https://api-iam.intercom.io",
        app_id: "YOUR_APP_ID"
    };
</script>
<script async src="https://widget.intercom.io/widget/YOUR_APP_ID"></script>
```

## 🎨 Customizações de Design

### 1. Alterar Espaçamento

Edite as variáveis em `:root`:
```css
--spacing-md: 16px;  /* Padrão */
--spacing-lg: 24px;  /* Padrão */
```

### 2. Alterar Border Radius

```css
--radius-sm: 8px;
--radius-md: 12px;
--radius-lg: 16px;
--radius-xl: 20px;
```

### 3. Alterar Sombras

```css
--shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.1);
--shadow-md: 0 4px 12px rgba(0, 0, 0, 0.1);
--shadow-lg: 0 12px 32px rgba(0, 0, 0, 0.15);
```

### 4. Alterar Animações

Edite em `assets/js/site-institucional.js`:
```javascript
// Mudar duração das animações
const duration = 2000; // em ms

// Mudar easing
cubic-bezier(0.4, 0, 0.2, 1)
```

## 📱 Customizações Mobile

### 1. Alterar Breakpoints

Edite em `assets/css/site-institucional.css`:
```css
@media (max-width: 768px) {
    /* Estilos para mobile */
}

@media (max-width: 576px) {
    /* Estilos para mobile pequeno */
}
```

### 2. Alterar Menu Mobile

Edite em `site-institucional.html`:
```html
<button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
    <span class="navbar-toggler-icon"></span>
</button>
```

## 🔧 Customizações JavaScript

### 1. Adicionar Evento Personalizado

Edite `assets/js/site-institucional.js`:
```javascript
document.addEventListener('DOMContentLoaded', () => {
    // Seu código aqui
    console.log('Site carregado!');
});
```

### 2. Adicionar Validação de Formulário

```javascript
function validateForm(form) {
    const email = form.querySelector('input[type="email"]');
    if (!validateEmail(email.value)) {
        Notification.error('Email inválido');
        return false;
    }
    return true;
}
```

### 3. Adicionar Rastreamento de Eventos

```javascript
document.querySelectorAll('.btn-primary').forEach(btn => {
    btn.addEventListener('click', () => {
        gtag('event', 'button_click', {
            'button_name': btn.textContent
        });
    });
});
```

## 🚀 Otimizações de Performance

### 1. Minificar CSS

Use ferramentas como:
- CSS Minifier
- Sass
- PostCSS

### 2. Minificar JavaScript

Use ferramentas como:
- UglifyJS
- Terser
- Webpack

### 3. Otimizar Imagens

```bash
# Converter PNG para WebP
cwebp image.png -o image.webp

# Comprimir JPEG
jpegoptim image.jpg
```

### 4. Lazy Loading

```html
<img src="placeholder.jpg" data-src="image.jpg" alt="Descrição">
```

## 📊 Customizações de Conteúdo

### 1. Alterar Depoimentos

Edite a seção de testimonials:
```html
<div class="testimonial-card">
    <div class="stars">★★★★★</div>
    <p>"Seu depoimento aqui"</p>
    <div class="testimonial-author">
        <strong>Nome do Cliente</strong>
        <small>Cargo/Empresa</small>
    </div>
</div>
```

### 2. Alterar FAQ

Edite o accordion:
```html
<div class="accordion-item">
    <h2 class="accordion-header">
        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
            Sua Pergunta Aqui?
        </button>
    </h2>
    <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
        <div class="accordion-body">
            Sua resposta aqui
        </div>
    </div>
</div>
```

### 3. Alterar Estatísticas

Edite a seção de stats:
```html
<div class="stat-card">
    <div class="stat-number" data-target="1000">0</div>
    <div class="stat-label">Sua Métrica</div>
</div>
```

## 🔒 Segurança

### 1. Adicionar HTTPS

Configure SSL no seu servidor.

### 2. Adicionar Headers de Segurança

```html
<!-- No .htaccess ou nginx.conf -->
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
```

### 3. Validar Formulários

```javascript
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}
```

## 📚 Recursos Úteis

- [Bootstrap Docs](https://getbootstrap.com/docs)
- [MDN Web Docs](https://developer.mozilla.org)
- [CSS Tricks](https://css-tricks.com)
- [JavaScript.info](https://javascript.info)

## 🎯 Checklist de Customização

- [ ] Alterar cores
- [ ] Alterar logo
- [ ] Alterar textos
- [ ] Alterar planos de preço
- [ ] Adicionar formulário de contato
- [ ] Integrar analytics
- [ ] Testar responsividade
- [ ] Testar performance
- [ ] Testar acessibilidade
- [ ] Deploy em produção

## 💡 Dicas

1. **Sempre faça backup** antes de fazer alterações
2. **Teste em múltiplos navegadores** após customizar
3. **Use DevTools** para debugar problemas
4. **Mantenha o design consistente** com o sistema de design
5. **Documente suas mudanças** para referência futura

---

**Pronto para customizar seu site! 🚀**

