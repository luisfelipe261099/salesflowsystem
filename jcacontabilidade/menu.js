// Menu Mobile Hamburger
document.addEventListener('DOMContentLoaded', function() {
    // Criar botão hamburger se não existir
    const header = document.querySelector('.header-content');
    const nav = document.querySelector('.main-nav');
    
    if (header && nav) {
        // Verificar se o botão já existe
        let menuToggle = document.querySelector('.menu-toggle');
        
        if (!menuToggle) {
            // Criar botão hamburger
            menuToggle = document.createElement('button');
            menuToggle.className = 'menu-toggle';
            menuToggle.setAttribute('aria-label', 'Menu');
            menuToggle.innerHTML = '<span></span><span></span><span></span>';
            
            // Inserir antes do nav
            header.insertBefore(menuToggle, nav);
        }
        
        // Toggle menu
        menuToggle.addEventListener('click', function() {
            this.classList.toggle('active');
            nav.classList.toggle('active');
            document.body.style.overflow = nav.classList.contains('active') ? 'hidden' : '';
        });
        
        // Fechar menu ao clicar em um link
        const navLinks = nav.querySelectorAll('a');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                menuToggle.classList.remove('active');
                nav.classList.remove('active');
                document.body.style.overflow = '';
            });
        });
        
        // Fechar menu ao clicar fora
        document.addEventListener('click', function(event) {
            if (!nav.contains(event.target) && !menuToggle.contains(event.target)) {
                menuToggle.classList.remove('active');
                nav.classList.remove('active');
                document.body.style.overflow = '';
            }
        });
    }
});

