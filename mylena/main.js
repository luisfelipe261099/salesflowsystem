document.addEventListener("DOMContentLoaded", function() {
    // Fecha o menu hamburguer após clicar em um link (melhor UX no mobile)
    var navLinks = document.querySelectorAll('.navbar-nav .nav-link');
    var navbarCollapse = document.getElementById('navbarNav');
    var bsCollapse = new bootstrap.Collapse(navbarCollapse, {
        toggle: false
    });

    navLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            // Verifica se o menu está aberto antes de tentar fechar
            if (navbarCollapse.classList.contains('show')) {
                bsCollapse.hide();
            }
        });
    });
});