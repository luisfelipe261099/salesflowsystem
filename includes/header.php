<?php
/**
 * Header padrão do sistema
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/session.php';
verificarLogin();

$usuario = getUsuarioLogado();
$empresa = getEmpresaLogada();
$pagina_atual = basename($_SERVER['PHP_SELF'], '.php');

// Detectar se está em subpasta (admin/ ou cliente/)
$current_dir = basename(dirname($_SERVER['PHP_SELF']));
$is_subdir = ($current_dir === 'cliente' || $current_dir === 'admin');
$base_path = $is_subdir ? '../' : '';

// Definir APP_URL se não estiver definido
if (!defined('APP_URL')) {
    // Detectar protocolo
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';

    // Pegar host
    $host = $_SERVER['HTTP_HOST'];

    // Pegar o diretório base do projeto
    $script_name = $_SERVER['SCRIPT_NAME'];
    // Ex: /sistema_de_venda/cliente/dashboard.php

    $path_parts = explode('/', trim(dirname($script_name), '/'));
    // Ex: ['sistema_de_venda', 'cliente']

    // Remover a pasta cliente/ ou admin/ se estiver nela
    if (end($path_parts) === 'cliente' || end($path_parts) === 'admin') {
        array_pop($path_parts);
    }
    // Ex: ['sistema_de_venda']

    $base_dir = '/' . implode('/', $path_parts);
    // Ex: /sistema_de_venda

    define('APP_URL', $protocol . '://' . $host . $base_dir . '/');
    // Ex: http://localhost/sistema_de_venda/
}

// Links de navegação sempre usam URL absoluta
// Detectar área de navegação
if ($_SESSION['usuario_tipo'] === 'admin_sistema') {
    $nav_base = APP_URL . 'admin/';
    $area_atual = 'admin';
} elseif ($_SESSION['usuario_tipo'] === 'admin_empresa' || (isset($_SESSION['is_admin_empresa']) && $_SESSION['is_admin_empresa'])) {
    // Admin de empresa pode acessar tanto área administrativa quanto área de vendas
    // Detectar em qual área está
    $script_path = $_SERVER['SCRIPT_NAME'];
    if (strpos($script_path, '/admin_empresa/') !== false) {
        $nav_base = APP_URL . 'admin_empresa/';
        $area_atual = 'admin_empresa';
    } else {
        $nav_base = APP_URL . 'cliente/';
        $area_atual = 'cliente';
    }
} else {
    // Vendedor comum - apenas área de vendas
    $nav_base = APP_URL . 'cliente/';
    $area_atual = 'cliente';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="theme-color" content="#007AFF">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    
    <title><?php echo $page_title ?? 'SalesFlow'; ?> - SalesFlow</title>

    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/design-system.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/layout.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/components.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="<?php echo $base_path; ?>assets/css/mobile-enhancements.css?v=<?php echo time(); ?>">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
                    <rect width="32" height="32" rx="8" fill="url(#gradient)"/>
                    <path d="M8 12L16 8L24 12V20L16 24L8 20V12Z" stroke="white" stroke-width="2" fill="none"/>
                    <defs>
                        <linearGradient id="gradient" x1="0" y1="0" x2="32" y2="32">
                            <stop offset="0%" stop-color="#007AFF"/>
                            <stop offset="100%" stop-color="#5856D6"/>
                        </linearGradient>
                    </defs>
                </svg>
            </div>
            <div class="sidebar-brand">
                <div class="sidebar-brand-name">SalesFlow</div>
                <div class="sidebar-brand-tagline">Gestão Comercial</div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <?php if ($_SESSION['usuario_tipo'] === 'admin_sistema'): ?>
                <!-- Menu Admin Sistema -->
                <div class="nav-section">
                    <div class="nav-section-title">Administração</div>

                    <a href="<?php echo $nav_base; ?>dashboard.php" class="nav-item <?php echo $pagina_atual === 'dashboard' ? 'active' : ''; ?>">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Painel Admin</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>empresas.php" class="nav-item <?php echo $pagina_atual === 'empresas' ? 'active' : ''; ?>">
                        <span class="nav-icon">🏢</span>
                        <span class="nav-text">Empresas</span>
                        <?php
                        // Contar empresas aguardando aprovação
                        $db = getDB();
                        $stmt = $db->query("SELECT COUNT(*) FROM empresas WHERE status = 'aguardando_aprovacao' AND id > 1");
                        $aguardando = $stmt->fetchColumn();
                        if ($aguardando > 0):
                        ?>
                        <span class="nav-badge"><?php echo $aguardando; ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="<?php echo $nav_base; ?>usuarios.php" class="nav-item <?php echo $pagina_atual === 'usuarios' ? 'active' : ''; ?>">
                        <span class="nav-icon">👥</span>
                        <span class="nav-text">Usuários</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>planos.php" class="nav-item <?php echo $pagina_atual === 'planos' ? 'active' : ''; ?>">
                        <span class="nav-icon">💎</span>
                        <span class="nav-text">Planos</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Ações Rápidas</div>

                    <a href="<?php echo $nav_base; ?>empresa-cadastrar.php" class="nav-item">
                        <span class="nav-icon">➕</span>
                        <span class="nav-text">Nova Empresa</span>
                    </a>
                </div>
            <?php elseif ($area_atual === 'admin_empresa'): ?>
                <!-- Menu Administrativo da Empresa -->
                <div class="nav-section">
                    <div class="nav-section-title">Gestão</div>

                    <a href="<?php echo $nav_base; ?>dashboard.php" class="nav-item <?php echo $pagina_atual === 'dashboard' ? 'active' : ''; ?>">
                        <span class="nav-icon">📊</span>
                        <span class="nav-text">Dashboard Admin</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>vendedores.php" class="nav-item <?php echo $pagina_atual === 'vendedores' ? 'active' : ''; ?>">
                        <span class="nav-icon">👥</span>
                        <span class="nav-text">Vendedores</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>comissoes.php" class="nav-item <?php echo $pagina_atual === 'comissoes' ? 'active' : ''; ?>">
                        <span class="nav-icon">💵</span>
                        <span class="nav-text">Comissões</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>relatorios.php" class="nav-item <?php echo $pagina_atual === 'relatorios' ? 'active' : ''; ?>">
                        <span class="nav-icon">📈</span>
                        <span class="nav-text">Relatórios</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Configurações</div>

                    <a href="<?php echo $nav_base; ?>plano.php" class="nav-item <?php echo $pagina_atual === 'plano' ? 'active' : ''; ?>">
                        <span class="nav-icon">💎</span>
                        <span class="nav-text">Meu Plano</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>configuracoes.php" class="nav-item <?php echo $pagina_atual === 'configuracoes' ? 'active' : ''; ?>">
                        <span class="nav-icon">⚙️</span>
                        <span class="nav-text">Configurações</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Área de Vendas</div>

                    <a href="<?php echo APP_URL; ?>cliente/dashboard.php" class="nav-item">
                        <span class="nav-icon">🔄</span>
                        <span class="nav-text">Ir para Vendas</span>
                    </a>
                </div>

            <?php else: ?>
                <!-- Menu Cliente / Vendedor -->
                <?php
                // Verificar se usuário tem acesso à área administrativa
                require_once __DIR__ . '/../classes/PlanoManager.php';
                $planoMgr = new PlanoManager();
                $tem_area_admin = $planoMgr->temAreaAdministrativa($_SESSION['empresa_id']);
                $is_admin = $_SESSION['usuario_tipo'] === 'admin_empresa' || (isset($_SESSION['is_admin_empresa']) && $_SESSION['is_admin_empresa']);
                ?>

                <?php if ($tem_area_admin && $is_admin): ?>
                <div class="nav-section">
                    <div class="nav-section-title">Acesso Rápido</div>

                    <a href="<?php echo APP_URL; ?>admin_empresa/dashboard.php" class="nav-item">
                        <span class="nav-icon">🔧</span>
                        <span class="nav-text">Área Administrativa</span>
                    </a>
                </div>
                <?php endif; ?>

                <div class="nav-section">
                    <div class="nav-section-title">Vendas</div>

                    <a href="<?php echo $nav_base; ?>dashboard.php" class="nav-item <?php echo $pagina_atual === 'dashboard' ? 'active' : ''; ?>">
                        <span class="nav-icon">📊</span>
                        <span class="nav-text">Dashboard</span>
                    </a>

                    <a href="<?php echo APP_URL; ?>pdv.php" class="nav-item <?php echo $pagina_atual === 'pdv' ? 'active' : ''; ?>">
                        <span class="nav-icon">🛍️</span>
                        <span class="nav-text">PDV Móvel</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>pdv-vendas.php" class="nav-item <?php echo $pagina_atual === 'pdv-vendas' ? 'active' : ''; ?>">
                        <span class="nav-icon">📊</span>
                        <span class="nav-text">Vendas PDV</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>orcamentos.php" class="nav-item <?php echo $pagina_atual === 'orcamentos' ? 'active' : ''; ?>">
                        <span class="nav-icon">📋</span>
                        <span class="nav-text">Orçamentos</span>
                        <?php
                        // Contar orçamentos pendentes
                        $db = getDB();
                        $stmt = $db->prepare("SELECT COUNT(*) FROM orcamentos WHERE empresa_id = :empresa_id AND status = 'pendente'");
                        $stmt->execute([':empresa_id' => $_SESSION['empresa_id']]);
                        $pendentes = $stmt->fetchColumn();
                        if ($pendentes > 0):
                        ?>
                        <span class="nav-badge"><?php echo $pendentes; ?></span>
                        <?php endif; ?>
                    </a>

                    <a href="<?php echo $nav_base; ?>vendas.php" class="nav-item <?php echo $pagina_atual === 'vendas' ? 'active' : ''; ?>">
                        <span class="nav-icon">💰</span>
                        <span class="nav-text">Vendas</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>clientes.php" class="nav-item <?php echo $pagina_atual === 'clientes' ? 'active' : ''; ?>">
                        <span class="nav-icon">👥</span>
                        <span class="nav-text">Clientes</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>produtos.php" class="nav-item <?php echo $pagina_atual === 'produtos' ? 'active' : ''; ?>">
                        <span class="nav-icon">📦</span>
                        <span class="nav-text">Produtos</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Análises</div>

                    <a href="<?php echo $nav_base; ?>relatorios.php" class="nav-item <?php echo $pagina_atual === 'relatorios' ? 'active' : ''; ?>">
                        <span class="nav-icon">📈</span>
                        <span class="nav-text">Relatórios</span>
                    </a>
                </div>

                <div class="nav-section">
                    <div class="nav-section-title">Sistema</div>

                    <a href="<?php echo $nav_base; ?>chatbot-whatsapp.php" class="nav-item <?php echo $pagina_atual === 'chatbot-whatsapp' ? 'active' : ''; ?>">
                        <span class="nav-icon">🤖</span>
                        <span class="nav-text">Chatbot WhatsApp</span>
                    </a>

                    <a href="<?php echo $nav_base; ?>configuracoes.php" class="nav-item <?php echo $pagina_atual === 'configuracoes' ? 'active' : ''; ?>">
                        <span class="nav-icon">⚙️</span>
                        <span class="nav-text">Configurações</span>
                    </a>
                </div>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <div class="sidebar-user">
                <div class="sidebar-user-avatar">
                    <?php echo strtoupper(substr($usuario['nome'], 0, 2)); ?>
                </div>
                <div class="sidebar-user-info">
                    <div class="sidebar-user-name"><?php echo htmlspecialchars($usuario['nome']); ?></div>
                    <div class="sidebar-user-role">
                        <?php 
                        $roles = [
                            'admin_sistema' => 'Administrador',
                            'admin_empresa' => 'Admin',
                            'gerente' => 'Gerente',
                            'vendedor' => 'Vendedor'
                        ];
                        echo $roles[$usuario['tipo']] ?? 'Usuário';
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <!-- Overlay para mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <header class="main-header">
            <div class="header-left">
                <button class="mobile-menu-toggle" id="menuToggle" aria-label="Toggle menu">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div class="header-search">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                    <input type="text" placeholder="Buscar...">
                </div>
            </div>

            <div class="header-right">
                <button class="header-action" aria-label="Notificações">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
                    </svg>
                    <span class="header-action-badge"></span>
                </button>

                <div class="header-user">
                    <button class="header-user-trigger" id="userMenuTrigger">
                        <div class="header-user-avatar">
                            <?php echo strtoupper(substr($usuario['nome'], 0, 2)); ?>
                        </div>
                        <div class="header-user-info">
                            <div class="header-user-name"><?php echo htmlspecialchars($usuario['nome']); ?></div>
                            <div class="header-user-role">
                                <?php
                                $roles = [
                                    'admin_sistema' => 'Administrador',
                                    'admin_empresa' => 'Admin',
                                    'gerente' => 'Gerente',
                                    'vendedor' => 'Vendedor'
                                ];
                                echo $roles[$usuario['tipo']] ?? 'Usuário';
                                ?>
                            </div>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="header-user-chevron">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
                        </svg>
                    </button>
                    <div class="header-user-dropdown" id="userMenuDropdown">
                        <div class="header-user-dropdown-header">
                            <div class="header-user-dropdown-name"><?php echo htmlspecialchars($usuario['nome']); ?></div>
                            <div class="header-user-dropdown-email"><?php echo htmlspecialchars($usuario['email']); ?></div>
                        </div>
                        <div class="header-user-dropdown-divider"></div>
                        <a href="<?php echo $nav_base; ?>configuracoes.php" class="header-user-dropdown-item">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            Configurações
                        </a>
                        <a href="<?php echo $base_path; ?>logout.php" class="header-user-dropdown-item">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75" />
                            </svg>
                            Sair
                        </a>
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Body -->
        <div class="main-body">

            <!-- Alerta de Trial -->
            <?php exibirAlertaTrial(); ?>

