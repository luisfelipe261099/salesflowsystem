<?php
$page_title = 'Teste';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Teste de Layout</h1>
        <p class="page-subtitle">Verificando se CSS está carregando</p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Card de Teste</h3>
    </div>
    <div class="card-body">
        <p>Se você está vendo este card com estilo bonito, o CSS está funcionando!</p>
        
        <div class="stats-grid" style="margin-top: 20px;">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    📊
                </div>
                <div class="stat-content">
                    <div class="stat-label">Teste 1</div>
                    <div class="stat-value">100</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    💰
                </div>
                <div class="stat-content">
                    <div class="stat-label">Teste 2</div>
                    <div class="stat-value">200</div>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 20px;">
            <button class="btn btn-primary">Botão Primary</button>
            <button class="btn btn-secondary">Botão Secondary</button>
            <button class="btn btn-outline">Botão Outline</button>
        </div>
    </div>
</div>

<div style="margin-top: 20px; padding: 20px; background: #f5f5f7; border-radius: 8px;">
    <h3>Debug Info:</h3>
    <p><strong>Base Path:</strong> <?php echo $base_path; ?></p>
    <p><strong>Current Dir:</strong> <?php echo basename(dirname($_SERVER['PHP_SELF'])); ?></p>
    <p><strong>PHP Self:</strong> <?php echo $_SERVER['PHP_SELF']; ?></p>
    
    <h4>CSS Links que deveriam estar carregando:</h4>
    <ul>
        <li><?php echo $base_path; ?>assets/css/design-system.css</li>
        <li><?php echo $base_path; ?>assets/css/layout.css</li>
        <li><?php echo $base_path; ?>assets/css/components.css</li>
        <li><?php echo $base_path; ?>assets/css/mobile-enhancements.css</li>
    </ul>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

