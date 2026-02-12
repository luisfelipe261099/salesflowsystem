document.addEventListener('DOMContentLoaded', () => {
    // 1. Lógica do Botão de Redirecionamento
    const presentBtn = document.getElementById('open-present-btn');

    // Altere 'pi.html' para o nome correto do arquivo do site principal, se necessário.
    const siteUrl = 'pi.html';

    presentBtn.addEventListener('click', () => {
        // Redireciona para o site
        window.location.href = siteUrl;
    });

    // 2. Lógica dos Fogos de Artifício (Código Simples)
    const canvas = document.getElementById('birthday-canvas');
    const ctx = canvas.getContext('2d');

    // Função para redimensionar o canvas
    function resizeCanvas() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    window.addEventListener('resize', resizeCanvas);
    resizeCanvas();

    // Classe para um único "partícula" de fogo
    class FireworkParticle {
        constructor(x, y, radius, color, velocity) {
            this.x = x;
            this.y = y;
            this.radius = radius;
            this.color = color;
            this.velocity = velocity;
            this.alpha = 1; // Transparência
            this.friction = 0.99;
            this.gravity = 0.05;
        }

        draw() {
            ctx.save();
            ctx.globalAlpha = this.alpha;
            ctx.beginPath();
            ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2, false);
            ctx.fillStyle = this.color;
            ctx.fill();
            ctx.restore();
        }

        update() {
            this.velocity.x *= this.friction;
            this.velocity.y *= this.friction;
            this.velocity.y += this.gravity;
            this.x += this.velocity.x;
            this.y += this.velocity.y;
            this.alpha -= 0.01;
            this.draw();
        }
    }

    let particles = [];
    const colors = ['#D8A5B3', '#8EAC9A', '#ffffff', '#ff6347', '#ffd700']; // Cores dos fogos

    function createFirework(x, y) {
        const particleCount = 60;
        const angleIncrement = (Math.PI * 2) / particleCount;
        const randomColor = colors[Math.floor(Math.random() * colors.length)];

        for (let i = 0; i < particleCount; i++) {
            const angle = angleIncrement * i;
            const velocity = {
                x: Math.cos(angle) * Math.random() * 8,
                y: Math.sin(angle) * Math.random() * 8
            };
            particles.push(new FireworkParticle(x, y, 2, randomColor, velocity));
        }
    }

    // Loop de animação
    function animate() {
        requestAnimationFrame(animate);
        // Diminui a opacidade do frame anterior para criar o rastro
        ctx.fillStyle = 'rgba(242, 242, 242, 0.1)';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        particles.forEach((particle, index) => {
            if (particle.alpha <= 0) {
                particles.splice(index, 1);
            } else {
                particle.update();
            }
        });
    }

    // Disparar fogos periodicamente
    setInterval(() => {
        const x = Math.random() * canvas.width;
        // Mantém os fogos na metade superior da tela
        const y = Math.random() * (canvas.height / 2);
        createFirework(x, y);
    }, 700);

    animate();
});