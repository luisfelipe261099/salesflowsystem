<?php
/**
 * Configuração de Chatbot WhatsApp
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Chatbot WhatsApp';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$empresa_id = $_SESSION['empresa_id'];
$usuario_id = $_SESSION['usuario_id'];
?>

<div class="page-header">
    <div>
        <h1 class="page-title">🤖 Chatbot WhatsApp</h1>
        <p class="page-subtitle">Configure seu assistente virtual para WhatsApp</p>
    </div>
    <div class="page-actions">
        <a href="dashboard.php" class="btn btn-secondary">← Voltar</a>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <div class="empty-state">
            <div class="empty-state-icon" style="font-size: 80px;">🚧</div>
            <div class="empty-state-title" style="font-size: 28px; margin-top: 24px;">Funcionalidade em Desenvolvimento</div>
            <div class="empty-state-description" style="max-width: 600px; margin: 16px auto; font-size: 16px; line-height: 1.6;">
                <p style="margin-bottom: 16px;">
                    Estamos desenvolvendo uma integração completa com WhatsApp Business API para automatizar seu atendimento!
                </p>
                
                <div style="text-align: left; background: #f0f9ff; padding: 24px; border-radius: 12px; margin: 24px 0;">
                    <h3 style="color: #0369a1; margin-bottom: 16px;">📋 Recursos Planejados:</h3>
                    <ul style="list-style: none; padding: 0;">
                        <li style="padding: 8px 0; border-bottom: 1px solid #bae6fd;">
                            ✅ <strong>Respostas Automáticas</strong> - Configure mensagens automáticas para perguntas frequentes
                        </li>
                        <li style="padding: 8px 0; border-bottom: 1px solid #bae6fd;">
                            ✅ <strong>Envio de Orçamentos</strong> - Envie orçamentos diretamente pelo WhatsApp
                        </li>
                        <li style="padding: 8px 0; border-bottom: 1px solid #bae6fd;">
                            ✅ <strong>Catálogo de Produtos</strong> - Compartilhe seu catálogo com clientes
                        </li>
                        <li style="padding: 8px 0; border-bottom: 1px solid #bae6fd;">
                            ✅ <strong>Notificações de Vendas</strong> - Receba alertas de novas vendas
                        </li>
                        <li style="padding: 8px 0; border-bottom: 1px solid #bae6fd;">
                            ✅ <strong>Lembretes de Pagamento</strong> - Envie lembretes automáticos para clientes
                        </li>
                        <li style="padding: 8px 0;">
                            ✅ <strong>Relatórios de Atendimento</strong> - Acompanhe métricas de conversação
                        </li>
                    </ul>
                </div>
                
                <div style="background: #fef3c7; padding: 20px; border-radius: 12px; border-left: 4px solid #f59e0b; margin: 24px 0;">
                    <p style="margin: 0; color: #92400e;">
                        <strong>💡 Dica:</strong> Esta funcionalidade estará disponível em breve! 
                        Enquanto isso, você pode usar o WhatsApp Web para enviar orçamentos manualmente.
                    </p>
                </div>
            </div>
            
            <div style="margin-top: 32px; display: flex; gap: 12px; justify-content: center;">
                <a href="dashboard.php" class="btn btn-primary">Voltar ao Dashboard</a>
                <a href="orcamentos.php" class="btn btn-outline">Ver Orçamentos</a>
            </div>
        </div>
    </div>
</div>

<style>
.empty-state {
    text-align: center;
    padding: 60px 20px;
}

.empty-state-icon {
    font-size: 64px;
    margin-bottom: 16px;
    opacity: 0.8;
}

.empty-state-title {
    font-size: 24px;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 8px;
}

.empty-state-description {
    font-size: 15px;
    color: var(--text-secondary);
    max-width: 500px;
    margin: 0 auto;
}
</style>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

