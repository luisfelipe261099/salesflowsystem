# 🚀 Guia de Deploy - Site Institucional SalesFlow

Instruções passo a passo para publicar o site em produção.

---

## 📋 PRÉ-REQUISITOS

- [ ] Domínio registrado
- [ ] Hosting contratado
- [ ] Acesso FTP/SSH
- [ ] Certificado SSL (recomendado)
- [ ] Arquivos do site prontos

---

## 🌐 OPÇÃO 1: HOSTING COMPARTILHADO (FTP)

### Passo 1: Preparar Arquivos

1. Crie uma pasta chamada `site-salesflow`
2. Copie todos os arquivos:
   ```
   site-salesflow/
   ├── site-institucional.html
   ├── assets/
   │   ├── css/
   │   ├── js/
   │   └── images/
   └── README.md
   ```

### Passo 2: Compactar

1. Clique com botão direito na pasta
2. Selecione "Enviar para" → "Pasta compactada"
3. Arquivo `site-salesflow.zip` será criado

### Passo 3: Upload via FTP

1. Abra seu cliente FTP (FileZilla, WinSCP, etc)
2. Conecte com suas credenciais:
   - Host: seu-dominio.com
   - Usuário: seu-usuario
   - Senha: sua-senha
   - Porta: 21

3. Navegue até a pasta `public_html`
4. Faça upload do arquivo `site-salesflow.zip`

### Passo 4: Descompactar

1. No painel de controle (cPanel, Plesk, etc)
2. Vá para "Gerenciador de Arquivos"
3. Clique com botão direito em `site-salesflow.zip`
4. Selecione "Extrair"

### Passo 5: Configurar

1. Acesse `seu-dominio.com/site-salesflow/site-institucional.html`
2. Teste todas as funcionalidades
3. Verifique responsividade

---

## 🔧 OPÇÃO 2: VPS COM GIT

### Passo 1: Preparar Repositório

```bash
# No seu computador
git init site-salesflow
cd site-salesflow
git add .
git commit -m "Initial commit"
```

### Passo 2: Conectar ao VPS

```bash
# SSH no VPS
ssh usuario@seu-vps.com

# Criar pasta
mkdir -p /var/www/site-salesflow
cd /var/www/site-salesflow

# Clonar repositório
git clone seu-repositorio.git .
```

### Passo 3: Configurar Nginx

```nginx
server {
    listen 80;
    server_name seu-dominio.com;
    
    root /var/www/site-salesflow;
    index site-institucional.html;
    
    location / {
        try_files $uri $uri/ =404;
    }
    
    # Cache estático
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf|eot)$ {
        expires 1y;
        add_header Cache-Control "public, immutable";
    }
}
```

### Passo 4: Reiniciar Nginx

```bash
sudo systemctl restart nginx
```

### Passo 5: Configurar SSL

```bash
# Instalar Certbot
sudo apt-get install certbot python3-certbot-nginx

# Gerar certificado
sudo certbot certonly --nginx -d seu-dominio.com

# Renovação automática
sudo systemctl enable certbot.timer
```

---

## ☁️ OPÇÃO 3: VERCEL

### Passo 1: Criar Conta

1. Acesse [vercel.com](https://vercel.com)
2. Clique em "Sign Up"
3. Conecte com GitHub/GitLab/Bitbucket

### Passo 2: Importar Projeto

1. Clique em "New Project"
2. Selecione seu repositório
3. Clique em "Import"

### Passo 3: Configurar

1. Framework: "Other"
2. Root Directory: "."
3. Build Command: deixe em branco
4. Output Directory: deixe em branco

### Passo 4: Deploy

1. Clique em "Deploy"
2. Aguarde o build completar
3. Seu site estará em `seu-projeto.vercel.app`

### Passo 5: Domínio Customizado

1. Vá para "Settings" → "Domains"
2. Adicione seu domínio
3. Configure DNS conforme instruções

---

## 🌐 OPÇÃO 4: NETLIFY

### Passo 1: Criar Conta

1. Acesse [netlify.com](https://netlify.com)
2. Clique em "Sign up"
3. Conecte com GitHub

### Passo 2: Deploy

1. Clique em "New site from Git"
2. Selecione seu repositório
3. Clique em "Deploy site"

### Passo 3: Configurar

1. Build command: deixe em branco
2. Publish directory: "."

### Passo 4: Domínio

1. Vá para "Domain settings"
2. Clique em "Add custom domain"
3. Configure DNS

---

## ☁️ OPÇÃO 5: AWS S3 + CloudFront

### Passo 1: Criar Bucket S3

```bash
aws s3 mb s3://seu-dominio.com
```

### Passo 2: Upload de Arquivos

```bash
aws s3 sync . s3://seu-dominio.com --delete
```

### Passo 3: Configurar Website

```bash
aws s3 website s3://seu-dominio.com \
    --index-document site-institucional.html \
    --error-document site-institucional.html
```

### Passo 4: CloudFront

1. Crie distribuição CloudFront
2. Aponte para seu bucket S3
3. Configure domínio customizado

---

## 🔒 PÓS-DEPLOY

### 1. Verificar HTTPS

```bash
# Testar SSL
curl -I https://seu-dominio.com
```

### 2. Testar Performance

1. Acesse [PageSpeed Insights](https://pagespeed.web.dev)
2. Insira seu domínio
3. Verifique score

### 3. Testar Responsividade

1. Abra em diferentes dispositivos
2. Teste menu mobile
3. Verifique imagens

### 4. Configurar Analytics

Adicione ao `site-institucional.html`:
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

### 5. Configurar Monitoramento

Use ferramentas como:
- Uptime Robot
- Pingdom
- New Relic

---

## 🔧 CONFIGURAÇÕES RECOMENDADAS

### Headers de Segurança

```
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
```

### Cache

```
Cache-Control: public, max-age=31536000
```

### Compressão

```
Content-Encoding: gzip
```

---

## 📊 MONITORAMENTO

### Métricas Importantes

- [ ] Uptime (99.9%+)
- [ ] Tempo de resposta (< 200ms)
- [ ] Taxa de erro (< 0.1%)
- [ ] Bounce rate
- [ ] Conversão

### Ferramentas

- Google Analytics
- Hotjar
- Sentry
- New Relic

---

## 🐛 TROUBLESHOOTING

### Problema: Página em branco

**Solução:**
1. Verifique permissões de arquivo (644)
2. Verifique permissões de pasta (755)
3. Verifique logs do servidor

### Problema: CSS/JS não carregam

**Solução:**
1. Verifique caminhos relativos
2. Verifique MIME types
3. Limpe cache do navegador

### Problema: Imagens não aparecem

**Solução:**
1. Verifique caminho das imagens
2. Verifique permissões
3. Verifique formato

### Problema: Lento

**Solução:**
1. Ative compressão GZIP
2. Configure cache
3. Otimize imagens
4. Use CDN

---

## ✅ CHECKLIST PRÉ-LAUNCH

- [ ] Todos os links funcionam
- [ ] Formulários funcionam
- [ ] Responsividade OK
- [ ] Performance OK
- [ ] SSL configurado
- [ ] Analytics configurado
- [ ] Backup configurado
- [ ] Monitoramento ativo
- [ ] Email de contato funciona
- [ ] Testes finais OK

---

## 📞 SUPORTE

### Problemas Comuns

1. **Domínio não resolve**
   - Aguarde propagação DNS (até 48h)
   - Verifique registros DNS

2. **Certificado SSL inválido**
   - Aguarde validação
   - Verifique domínio

3. **Performance lenta**
   - Ative cache
   - Use CDN
   - Otimize imagens

---

## 🎉 CONCLUSÃO

Seu site está pronto para produção!

**Próximos passos:**
1. ✅ Deploy
2. ✅ Testar
3. ✅ Monitorar
4. ✅ Otimizar
5. ✅ Escalar

---

**Boa sorte com seu SalesFlow! 🚀**

**Versão**: 1.0.0  
**Data**: 12/11/2024

