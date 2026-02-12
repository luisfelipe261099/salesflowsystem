<?php
/**
 * Página de Detalhes da Venda PDV
 * SalesFlow - Sistema de Gestão Comercial
 */

$page_title = 'Detalhes da Venda PDV';
require_once __DIR__ . '/../includes/header.php';

$db = getDB();
$usuario_id = $_SESSION['usuario_id'];
$venda_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$venda_id) {
    header('Location: pdv-vendas.php');
    exit;
}

// Obter venda
$stmt = $db->prepare("
    SELECT pv.*, ps.numero_sessao, c.nome as cliente_nome, c.email as cliente_email, c.telefone as cliente_telefone
    FROM pdv_vendas pv
    LEFT JOIN pdv_sessoes ps ON pv.sessao_id = ps.id
    LEFT JOIN clientes c ON pv.cliente_id = c.id
    WHERE pv.id = :id AND pv.usuario_id = :usuario_id
");
$stmt->execute([':id' => $venda_id, ':usuario_id' => $usuario_id]);
$venda = $stmt->fetch();

if (!$venda) {
    header('Location: pdv-vendas.php');
    exit;
}

// Obter itens da venda
$stmt = $db->prepare("SELECT * FROM pdv_itens_venda WHERE venda_id = :venda_id");
$stmt->execute([':venda_id' => $venda_id]);
$itens = $stmt->fetchAll();

// Obter pagamento
$stmt = $db->prepare("SELECT * FROM pdv_pagamentos WHERE venda_id = :venda_id");
$stmt->execute([':venda_id' => $venda_id]);
$pagamento = $stmt->fetch();
?>

<div class="page-header">
    <div>
        <h1 class="page-title">Detalhes da Venda</h1>
        <p class="page-subtitle"><?php echo htmlspecialchars($venda['numero_venda']); ?></p>
    </div>
    <a href="pdv-vendas.php" class="btn btn-secondary">← Voltar</a>
</div>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
    <!-- Coluna Principal -->
    <div>
        <!-- Informações da Venda -->
        <div class="card">
            <div class="card-header">
                <h2>Informações da Venda</h2>
            </div>
            <div class="card-body">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px;">
                    <div>
                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Número da Venda</label>
                            <p style="font-size: 16px; font-weight: 600; margin-top: 4px;">
                                <?php echo htmlspecialchars($venda['numero_venda']); ?>
                            </p>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Sessão</label>
                            <p style="font-size: 14px; margin-top: 4px;">
                                <?php echo htmlspecialchars($venda['numero_sessao']); ?>
                            </p>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Data e Hora</label>
                            <p style="font-size: 14px; margin-top: 4px;">
                                <?php echo date('d/m/Y H:i:s', strtotime($venda['created_at'])); ?>
                            </p>
                        </div>
                    </div>

                    <div>
                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Status</label>
                            <p style="margin-top: 4px;">
                                <?php
                                $status_class = $venda['status'] === 'concluida' ? 'success' : ($venda['status'] === 'cancelada' ? 'danger' : 'warning');
                                $status_label = $venda['status'] === 'concluida' ? '✓ Concluída' : ($venda['status'] === 'cancelada' ? '✕ Cancelada' : '⏳ Pendente');
                                $bg_color = $status_class === 'success' ? '#34C759' : ($status_class === 'danger' ? '#FF3B30' : '#FF9500');
                                ?>
                                <span style="padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600; background: <?php echo $bg_color; ?>; color: white; display: inline-block;">
                                    <?php echo $status_label; ?>
                                </span>
                            </p>
                        </div>

                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Observações</label>
                            <p style="font-size: 14px; margin-top: 4px;">
                                <?php echo $venda['observacoes'] ? htmlspecialchars($venda['observacoes']) : '—'; ?>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Itens da Venda -->
        <div class="card" style="margin-top: 24px;">
            <div class="card-header">
                <h2>Itens da Venda</h2>
            </div>
            <div class="card-body">
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: #f5f5f7; border-bottom: 1.5px solid #e5e5e7;">
                                <th style="padding: 12px; text-align: left; font-weight: 600;">Produto</th>
                                <th style="padding: 12px; text-align: center; font-weight: 600;">Qtd</th>
                                <th style="padding: 12px; text-align: right; font-weight: 600;">Preço Unit.</th>
                                <th style="padding: 12px; text-align: right; font-weight: 600;">Desconto</th>
                                <th style="padding: 12px; text-align: right; font-weight: 600;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($itens as $item): ?>
                                <tr style="border-bottom: 1px solid #e5e5e7;">
                                    <td style="padding: 12px;">
                                        <strong><?php echo htmlspecialchars($item['nome_produto']); ?></strong>
                                        <br>
                                        <span style="font-size: 12px; color: #86868b;">
                                            <?php echo $item['codigo_produto'] ? htmlspecialchars($item['codigo_produto']) : 'S/C'; ?>
                                        </span>
                                    </td>
                                    <td style="padding: 12px; text-align: center;">
                                        <?php echo $item['quantidade']; ?>
                                    </td>
                                    <td style="padding: 12px; text-align: right;">
                                        <?php echo formatarMoeda($item['preco_unitario']); ?>
                                    </td>
                                    <td style="padding: 12px; text-align: right;">
                                        <?php echo formatarMoeda($item['desconto_item']); ?>
                                    </td>
                                    <td style="padding: 12px; text-align: right; font-weight: 600; color: #667eea;">
                                        <?php echo formatarMoeda($item['subtotal']); ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Coluna Lateral -->
    <div>
        <!-- Cliente -->
        <?php if ($venda['cliente_id']): ?>
            <div class="card">
                <div class="card-header">
                    <h2>Cliente</h2>
                </div>
                <div class="card-body">
                    <div style="margin-bottom: 16px;">
                        <label style="color: #86868b; font-size: 12px; font-weight: 600;">Nome</label>
                        <p style="font-size: 14px; font-weight: 600; margin-top: 4px;">
                            <?php echo htmlspecialchars($venda['cliente_nome']); ?>
                        </p>
                    </div>

                    <?php if ($venda['cliente_email']): ?>
                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Email</label>
                            <p style="font-size: 13px; margin-top: 4px;">
                                <a href="mailto:<?php echo htmlspecialchars($venda['cliente_email']); ?>" style="color: #667eea; text-decoration: none;">
                                    <?php echo htmlspecialchars($venda['cliente_email']); ?>
                                </a>
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($venda['cliente_telefone']): ?>
                        <div style="margin-bottom: 16px;">
                            <label style="color: #86868b; font-size: 12px; font-weight: 600;">Telefone</label>
                            <p style="font-size: 13px; margin-top: 4px;">
                                <a href="tel:<?php echo htmlspecialchars($venda['cliente_telefone']); ?>" style="color: #667eea; text-decoration: none;">
                                    <?php echo htmlspecialchars($venda['cliente_telefone']); ?>
                                </a>
                            </p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Resumo Financeiro -->
        <div class="card" style="margin-top: 24px;">
            <div class="card-header">
                <h2>Resumo Financeiro</h2>
            </div>
            <div class="card-body">
                <div style="margin-bottom: 12px; display: flex; justify-content: space-between; padding-bottom: 12px; border-bottom: 1px solid #e5e5e7;">
                    <span style="color: #86868b;">Subtotal</span>
                    <strong><?php echo formatarMoeda($venda['subtotal']); ?></strong>
                </div>

                <div style="margin-bottom: 12px; display: flex; justify-content: space-between; padding-bottom: 12px; border-bottom: 1px solid #e5e5e7;">
                    <span style="color: #86868b;">Desconto</span>
                    <strong style="color: #FF3B30;">-<?php echo formatarMoeda($venda['desconto']); ?></strong>
                </div>

                <div style="margin-bottom: 16px; display: flex; justify-content: space-between; padding-bottom: 12px; border-bottom: 1.5px solid #e5e5e7;">
                    <span style="color: #86868b;">Total</span>
                    <strong style="font-size: 18px; color: #667eea;"><?php echo formatarMoeda($venda['total']); ?></strong>
                </div>

                <div style="margin-bottom: 12px; display: flex; justify-content: space-between; padding-bottom: 12px; border-bottom: 1px solid #e5e5e7;">
                    <span style="color: #86868b;">Valor Pago</span>
                    <strong><?php echo formatarMoeda($venda['valor_pago']); ?></strong>
                </div>

                <div style="display: flex; justify-content: space-between;">
                    <span style="color: #86868b;">Troco</span>
                    <strong style="color: #34C759;"><?php echo formatarMoeda($venda['troco']); ?></strong>
                </div>
            </div>
        </div>

        <!-- Pagamento -->
        <div class="card" style="margin-top: 24px;">
            <div class="card-header">
                <h2>Pagamento</h2>
            </div>
            <div class="card-body">
                <div style="margin-bottom: 16px;">
                    <label style="color: #86868b; font-size: 12px; font-weight: 600;">Método</label>
                    <p style="font-size: 14px; font-weight: 600; margin-top: 4px;">
                        <?php
                        $metodos = [
                            'dinheiro' => '💵 Dinheiro',
                            'cartao_credito' => '💳 Cartão Crédito',
                            'cartao_debito' => '💳 Cartão Débito',
                            'pix' => '📱 PIX',
                            'cheque' => '📄 Cheque',
                            'outro' => '🔄 Outro'
                        ];
                        echo $metodos[$venda['metodo_pagamento']] ?? $venda['metodo_pagamento'];
                        ?>
                    </p>
                </div>

                <?php if ($pagamento): ?>
                    <div style="margin-bottom: 16px;">
                        <label style="color: #86868b; font-size: 12px; font-weight: 600;">Status do Pagamento</label>
                        <p style="margin-top: 4px;">
                            <?php
                            $status_pag = $pagamento['status'];
                            $bg_color = $status_pag === 'aprovado' ? '#34C759' : ($status_pag === 'recusado' ? '#FF3B30' : '#FF9500');
                            $label = $status_pag === 'aprovado' ? '✓ Aprovado' : ($status_pag === 'recusado' ? '✕ Recusado' : '⏳ Processando');
                            ?>
                            <span style="padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: <?php echo $bg_color; ?>; color: white; display: inline-block;">
                                <?php echo $label; ?>
                            </span>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<style>
    .card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        overflow: hidden;
    }

    .card-header {
        padding: 16px;
        border-bottom: 1.5px solid #e5e5e7;
    }

    .card-header h2 {
        font-size: 16px;
        font-weight: 700;
        margin: 0;
    }

    .card-body {
        padding: 16px;
    }

    @media (max-width: 768px) {
        div[style*="grid-template-columns: 2fr 1fr"] {
            grid-template-columns: 1fr !important;
        }
    }
</style>

