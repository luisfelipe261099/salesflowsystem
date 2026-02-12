<?php
/**
 * Página do PDV (Ponto de Venda Móvel)
 * SalesFlow - Sistema de Gestão Comercial
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/classes/PDVManager.php';

// Verificar sessão
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];
$pdvManager = new PDVManager();

// Obter ou criar sessão de PDV
$sessao = $pdvManager->getSessaoAtiva($usuario_id);

if (!$sessao) {
    $resultado = $pdvManager->abrirSessao($usuario_id, 0);
    if ($resultado['success']) {
        $sessao = $pdvManager->getSessaoAtiva($usuario_id);
    }
}

// Obter venda atual (se houver)
$venda_id = isset($_GET['venda_id']) ? (int)$_GET['venda_id'] : null;
$itens_venda = [];

if ($venda_id) {
    $itens_venda = $pdvManager->getItensVenda($venda_id);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDV - SalesFlow</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f5f7;
            color: #1d1d1f;
        }

        .pdv-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 16px;
            padding: 16px;
            min-height: 100vh;
        }

        /* Seção de Produtos */
        .pdv-produtos {
            background: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .pdv-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .pdv-header h1 {
            font-size: 24px;
            font-weight: 700;
        }

        .btn-voltar {
            padding: 10px 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-voltar:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }

        .pdv-search {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }

        .pdv-search input {
            flex: 1;
            padding: 10px 14px;
            border: 1.5px solid #e5e5e7;
            border-radius: 8px;
            font-size: 14px;
        }

        .pdv-search input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .pdv-produtos-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 12px;
        }

        .pdv-produto-card {
            background: #f5f5f7;
            border: 1.5px solid #e5e5e7;
            border-radius: 8px;
            padding: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .pdv-produto-card:hover {
            border-color: #667eea;
            background: #fafafa;
            transform: translateY(-2px);
        }

        .pdv-produto-nome {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 4px;
            line-height: 1.3;
        }

        .pdv-produto-codigo {
            font-size: 11px;
            color: #86868b;
            margin-bottom: 8px;
        }

        .pdv-produto-preco {
            font-size: 14px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 8px;
        }

        .pdv-produto-estoque {
            font-size: 11px;
            color: #86868b;
            margin-bottom: 8px;
        }

        .btn-adicionar {
            width: 100%;
            padding: 8px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-adicionar:hover {
            transform: scale(1.02);
        }

        /* Carrinho */
        .pdv-carrinho {
            background: white;
            border-radius: 12px;
            padding: 16px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            display: flex;
            flex-direction: column;
            height: fit-content;
            position: sticky;
            top: 16px;
        }

        .pdv-carrinho h2 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 12px;
        }

        .pdv-itens {
            flex: 1;
            overflow-y: auto;
            margin-bottom: 12px;
            max-height: 400px;
        }

        .pdv-item {
            background: #f5f5f7;
            border-radius: 6px;
            padding: 8px;
            margin-bottom: 8px;
            font-size: 12px;
        }

        .pdv-item-nome {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .pdv-item-preco {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .pdv-item-qty {
            display: flex;
            gap: 4px;
            align-items: center;
            margin-bottom: 4px;
        }

        .pdv-item-qty button {
            width: 20px;
            height: 20px;
            border: none;
            background: #e5e5e7;
            border-radius: 4px;
            cursor: pointer;
            font-size: 11px;
        }

        .pdv-item-remover {
            background: #ff3b30;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            cursor: pointer;
            width: 100%;
        }

        .pdv-totais {
            border-top: 1.5px solid #e5e5e7;
            padding-top: 12px;
            margin-bottom: 12px;
        }

        .pdv-total-linha {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            margin-bottom: 6px;
        }

        .pdv-total-final {
            display: flex;
            justify-content: space-between;
            font-size: 16px;
            font-weight: 700;
            color: #667eea;
        }

        .pdv-pagamento {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .pdv-pagamento select,
        .pdv-pagamento input {
            padding: 10px;
            border: 1.5px solid #e5e5e7;
            border-radius: 6px;
            font-size: 12px;
        }

        .btn-finalizar {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #34C759 0%, #00C853 100%);
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-finalizar:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(52, 199, 89, 0.4);
        }

        /* Responsividade */
        @media (max-width: 1024px) {
            .pdv-container {
                grid-template-columns: 1fr;
            }

            .pdv-carrinho {
                position: relative;
                top: 0;
            }

            .pdv-produtos-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .pdv-container {
                padding: 8px;
                gap: 8px;
            }

            .pdv-produtos {
                padding: 12px;
            }

            .pdv-carrinho {
                padding: 12px;
            }

            .pdv-produtos-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }

            .pdv-header h1 {
                font-size: 18px;
            }
        }
    </style>
</head>
<body>
    <div class="pdv-container">
        <!-- Seção de Produtos -->
        <div class="pdv-produtos">
            <div class="pdv-header">
                <div>
                    <h1>🛍️ PDV</h1>
                    <span style="font-size: 12px; color: #86868b;">Sessão: <?php echo htmlspecialchars($sessao['numero_sessao']); ?></span>
                </div>
                <a href="<?php echo APP_URL; ?>cliente/dashboard.php" class="btn-voltar">
                    ← Voltar
                </a>
            </div>

            <div class="pdv-search">
                <input type="text" id="busca" placeholder="Buscar produto..." autocomplete="off">
            </div>

            <div class="pdv-produtos-grid" id="produtosGrid">
                <!-- Produtos carregados via JavaScript -->
            </div>
        </div>

        <!-- Carrinho -->
        <div class="pdv-carrinho">
            <h2>🛒 Carrinho</h2>

            <div class="pdv-itens" id="itensCarrinho">
                <!-- Itens do carrinho -->
            </div>

            <div class="pdv-totais">
                <div class="pdv-total-linha">
                    <span>Subtotal:</span>
                    <span id="subtotal">R$ 0,00</span>
                </div>
                <div class="pdv-total-linha">
                    <span>Desconto:</span>
                    <span id="desconto">R$ 0,00</span>
                </div>
                <div class="pdv-total-final">
                    <span>Total:</span>
                    <span id="total">R$ 0,00</span>
                </div>
            </div>

            <div class="pdv-pagamento">
                <select id="metodoPagamento">
                    <option value="dinheiro">💵 Dinheiro</option>
                    <option value="cartao_credito">💳 Cartão Crédito</option>
                    <option value="cartao_debito">💳 Cartão Débito</option>
                    <option value="pix">📱 PIX</option>
                    <option value="cheque">📄 Cheque</option>
                </select>

                <input type="number" id="valorPago" placeholder="Valor pago" step="0.01" min="0">

                <button class="btn-finalizar" onclick="finalizarVenda()">
                    ✓ Finalizar Venda
                </button>
            </div>
        </div>
    </div>

    <script>
        const usuario_id = <?php echo $usuario_id; ?>;
        const sessao_id = <?php echo $sessao['id']; ?>;
        let venda_id = <?php echo $venda_id ?? 'null'; ?>;
        let carrinho = {};

        // Carregar produtos ao iniciar
        document.addEventListener('DOMContentLoaded', function() {
            carregarProdutos();
            if (venda_id) {
                carregarItensVenda();
            }
        });

        // Buscar produtos
        document.getElementById('busca').addEventListener('input', function(e) {
            carregarProdutos(e.target.value);
        });

        function carregarProdutos(termo = '') {
            fetch('api/pdv-buscar-produtos.php?termo=' + encodeURIComponent(termo))
                .then(r => {
                    if (!r.ok) {
                        throw new Error('Erro ao buscar produtos: ' + r.status);
                    }
                    return r.json();
                })
                .then(data => {
                    const grid = document.getElementById('produtosGrid');
                    grid.innerHTML = '';

                    if (!data || data.length === 0) {
                        grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #86868b; padding: 20px;">Nenhum produto encontrado</div>';
                        return;
                    }

                    data.forEach(produto => {
                        const card = document.createElement('div');
                        card.className = 'pdv-produto-card';
                        card.innerHTML = `
                            <div class="pdv-produto-nome">${produto.nome}</div>
                            <div class="pdv-produto-codigo">${produto.codigo || 'S/C'}</div>
                            <div class="pdv-produto-preco">R$ ${parseFloat(produto.preco_venda).toFixed(2).replace('.', ',')}</div>
                            <div class="pdv-produto-estoque">Est: ${produto.estoque_atual}</div>
                            <button class="btn-adicionar" onclick="adicionarAoCarrinho(${produto.id}, '${produto.nome}', ${produto.preco_venda})">
                                Adicionar
                            </button>
                        `;
                        grid.appendChild(card);
                    });
                })
                .catch(error => {
                    console.error('Erro ao carregar produtos:', error);
                    const grid = document.getElementById('produtosGrid');
                    grid.innerHTML = '<div style="grid-column: 1/-1; text-align: center; color: #ff3b30; padding: 20px;">Erro ao carregar produtos</div>';
                });
        }

        function adicionarAoCarrinho(produto_id, nome, preco) {
            if (!venda_id) {
                criarVenda();
            }

            if (carrinho[produto_id]) {
                carrinho[produto_id].quantidade++;
            } else {
                carrinho[produto_id] = {
                    nome: nome,
                    preco: preco,
                    quantidade: 1
                };
            }

            atualizarCarrinho();
        }

        function criarVenda() {
            fetch('api/pdv-criar-venda.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({sessao_id: sessao_id})
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    venda_id = data.venda_id;
                }
            });
        }

        function atualizarCarrinho() {
            const container = document.getElementById('itensCarrinho');
            container.innerHTML = '';
            let subtotal = 0;

            Object.entries(carrinho).forEach(([id, item]) => {
                const total_item = item.preco * item.quantidade;
                subtotal += total_item;

                const div = document.createElement('div');
                div.className = 'pdv-item';
                div.innerHTML = `
                    <div class="pdv-item-nome">${item.nome}</div>
                    <div class="pdv-item-preco">R$ ${total_item.toFixed(2).replace('.', ',')}</div>
                    <div class="pdv-item-qty">
                        <button onclick="alterarQtd(${id}, -1)">−</button>
                        <span>${item.quantidade}</span>
                        <button onclick="alterarQtd(${id}, 1)">+</button>
                        <button class="pdv-item-remover" onclick="removerDoCarrinho(${id})">Remover</button>
                    </div>
                `;
                container.appendChild(div);
            });

            document.getElementById('subtotal').textContent = 'R$ ' + subtotal.toFixed(2).replace('.', ',');
            document.getElementById('total').textContent = 'R$ ' + subtotal.toFixed(2).replace('.', ',');
            document.getElementById('valorPago').value = subtotal.toFixed(2);
        }

        function alterarQtd(id, delta) {
            carrinho[id].quantidade += delta;
            if (carrinho[id].quantidade <= 0) {
                delete carrinho[id];
            }
            atualizarCarrinho();
        }

        function removerDoCarrinho(id) {
            delete carrinho[id];
            atualizarCarrinho();
        }

        function finalizarVenda() {
            if (!venda_id || Object.keys(carrinho).length === 0) {
                alert('Adicione produtos ao carrinho');
                return;
            }

            const metodo = document.getElementById('metodoPagamento').value;
            const valor = parseFloat(document.getElementById('valorPago').value);

            fetch('api/pdv-finalizar-venda.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({
                    venda_id: venda_id,
                    metodo_pagamento: metodo,
                    valor_pago: valor
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    alert('Venda finalizada! Troco: R$ ' + data.troco.toFixed(2));
                    carrinho = {};
                    venda_id = null;
                    atualizarCarrinho();
                } else {
                    alert('Erro: ' + data.error);
                }
            });
        }
    </script>
</body>
</html>

