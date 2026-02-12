<?php
/**
 * Classe para Geração de PDF de Orçamentos
 * SalesFlow - Sistema de Gestão Comercial
 *
 * Usa a biblioteca TCPDF para gerar PDFs
 * Instalar via Composer: composer require tecnickcom/tcpdf
 */

require_once __DIR__ . '/../config/database.php';

// Verificar se o autoload do Composer existe
$autoload_path = __DIR__ . '/../vendor/autoload.php';
if (file_exists($autoload_path)) {
    require_once $autoload_path;
}

class OrcamentoPDF {
    private $db;
    private $pdf;
    private $tcpdf_disponivel = false;

    public function __construct() {
        $this->db = getDB();
        $this->tcpdf_disponivel = class_exists('TCPDF');
    }
    
    /**
     * Gerar PDF do orçamento
     */
    public function gerarPDF($orcamento_id) {
        try {
            // Verificar se TCPDF está disponível
            if (!$this->tcpdf_disponivel) {
                return [
                    'success' => false,
                    'error' => 'Biblioteca TCPDF não instalada. Execute: composer install'
                ];
            }

            // Buscar dados do orçamento
            $orcamento = $this->buscarOrcamento($orcamento_id);

            if (!$orcamento) {
                return ['success' => false, 'error' => 'Orçamento não encontrado'];
            }

            // Buscar itens do orçamento
            $itens = $this->buscarItensOrcamento($orcamento_id);

            // Criar PDF
            $this->pdf = new \TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
            
            // Configurações do documento
            $this->pdf->SetCreator('SalesFlow');
            $this->pdf->SetAuthor($orcamento['empresa_nome']);
            $this->pdf->SetTitle('Orçamento #' . $orcamento['numero']);
            $this->pdf->SetSubject('Orçamento');
            
            // Remover header e footer padrão
            $this->pdf->setPrintHeader(false);
            $this->pdf->setPrintFooter(false);
            
            // Configurações de margem
            $this->pdf->SetMargins(15, 15, 15);
            $this->pdf->SetAutoPageBreak(true, 15);
            
            // Adicionar página
            $this->pdf->AddPage();
            
            // Gerar conteúdo
            $html = $this->gerarHTML($orcamento, $itens);
            
            // Escrever HTML no PDF
            $this->pdf->writeHTML($html, true, false, true, false, '');
            
            // Gerar nome do arquivo
            $filename = 'orcamento_' . $orcamento['numero'] . '_' . date('YmdHis') . '.pdf';
            $filepath = PDF_DIR . $filename;
            
            // Salvar PDF
            $this->pdf->Output($filepath, 'F');
            
            // Gerar hash do arquivo
            $hash = hash_file('sha256', $filepath);
            
            // Atualizar registro do orçamento
            $sql = "UPDATE orcamentos SET 
                    pdf_gerado = TRUE, 
                    pdf_url = :pdf_url, 
                    pdf_hash = :pdf_hash,
                    data_geracao_pdf = NOW()
                    WHERE id = :id";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':pdf_url' => $filename,
                ':pdf_hash' => $hash,
                ':id' => $orcamento_id
            ]);
            
            // Log de atividade
            logAtividade(
                $orcamento['empresa_id'], 
                $orcamento['usuario_id'], 
                'gerar_pdf', 
                'orcamentos', 
                'PDF do orçamento #' . $orcamento['numero'] . ' gerado'
            );
            
            return [
                'success' => true,
                'message' => 'PDF gerado com sucesso',
                'filename' => $filename,
                'filepath' => $filepath,
                'url' => APP_URL . 'pdfs/' . $filename
            ];
            
        } catch(Exception $e) {
            error_log("Erro ao gerar PDF: " . $e->getMessage());
            return ['success' => false, 'error' => 'Erro ao gerar PDF: ' . $e->getMessage()];
        }
    }
    
    /**
     * Buscar dados do orçamento
     */
    private function buscarOrcamento($orcamento_id) {
        $sql = "SELECT o.*, 
                e.razao_social as empresa_nome,
                e.nome_fantasia as empresa_fantasia,
                e.cnpj as empresa_cnpj,
                e.cpf as empresa_cpf,
                e.email as empresa_email,
                e.telefone as empresa_telefone,
                e.logradouro as empresa_logradouro,
                e.numero as empresa_numero,
                e.bairro as empresa_bairro,
                e.cidade as empresa_cidade,
                e.estado as empresa_estado,
                e.cep as empresa_cep,
                e.logo_url as empresa_logo,
                c.nome as cliente_nome,
                c.razao_social as cliente_razao_social,
                c.cpf as cliente_cpf,
                c.cnpj as cliente_cnpj,
                c.email as cliente_email,
                c.telefone as cliente_telefone,
                c.celular as cliente_celular,
                c.logradouro as cliente_logradouro,
                c.numero as cliente_numero,
                c.bairro as cliente_bairro,
                c.cidade as cliente_cidade,
                c.estado as cliente_estado,
                c.cep as cliente_cep,
                u.nome as vendedor_nome
                FROM orcamentos o
                INNER JOIN empresas e ON o.empresa_id = e.id
                INNER JOIN clientes c ON o.cliente_id = c.id
                INNER JOIN usuarios u ON o.usuario_id = u.id
                WHERE o.id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orcamento_id]);
        return $stmt->fetch();
    }
    
    /**
     * Buscar itens do orçamento
     */
    private function buscarItensOrcamento($orcamento_id) {
        $sql = "SELECT * FROM orcamento_itens WHERE orcamento_id = :id ORDER BY ordem, id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orcamento_id]);
        return $stmt->fetchAll();
    }
    
    /**
     * Gerar HTML do PDF
     */
    private function gerarHTML($orcamento, $itens) {
        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 10pt; }
            h1 { font-size: 18pt; color: #007AFF; margin-bottom: 5px; }
            h2 { font-size: 14pt; color: #333; margin-top: 15px; margin-bottom: 5px; }
            h3 { font-size: 12pt; color: #666; margin-top: 10px; margin-bottom: 5px; }
            .header { border-bottom: 3px solid #007AFF; padding-bottom: 10px; margin-bottom: 15px; }
            .info-box { background-color: #f5f5f5; padding: 10px; margin-bottom: 10px; border-radius: 5px; }
            .info-label { font-weight: bold; color: #666; }
            .info-value { color: #333; }
            table { width: 100%; border-collapse: collapse; margin-top: 10px; }
            th { background-color: #007AFF; color: white; padding: 8px; text-align: left; font-weight: bold; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
            .total-row { background-color: #f5f5f5; font-weight: bold; }
            .footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid #ddd; font-size: 9pt; color: #666; }
        </style>
        ';
        
        // Header com logo e dados da empresa
        $html .= '<div class="header">';
        $html .= '<table style="border: none;"><tr>';
        
        // Logo (se existir)
        if (!empty($orcamento['empresa_logo'])) {
            $html .= '<td style="width: 30%; border: none;"><img src="' . $orcamento['empresa_logo'] . '" width="100"></td>';
        }
        
        $html .= '<td style="border: none;">';
        $html .= '<h1>' . htmlspecialchars($orcamento['empresa_fantasia'] ?? $orcamento['empresa_nome']) . '</h1>';
        $html .= '<div style="font-size: 9pt; color: #666;">';
        
        if (!empty($orcamento['empresa_cnpj'])) {
            $html .= 'CNPJ: ' . formatarCNPJ($orcamento['empresa_cnpj']) . '<br>';
        } elseif (!empty($orcamento['empresa_cpf'])) {
            $html .= 'CPF: ' . formatarCPF($orcamento['empresa_cpf']) . '<br>';
        }
        
        if (!empty($orcamento['empresa_logradouro'])) {
            $html .= htmlspecialchars($orcamento['empresa_logradouro']) . ', ' . htmlspecialchars($orcamento['empresa_numero']) . '<br>';
            $html .= htmlspecialchars($orcamento['empresa_bairro']) . ' - ' . htmlspecialchars($orcamento['empresa_cidade']) . '/' . htmlspecialchars($orcamento['empresa_estado']) . '<br>';
        }
        
        if (!empty($orcamento['empresa_telefone'])) {
            $html .= 'Tel: ' . htmlspecialchars($orcamento['empresa_telefone']) . '<br>';
        }
        
        if (!empty($orcamento['empresa_email'])) {
            $html .= 'Email: ' . htmlspecialchars($orcamento['empresa_email']);
        }
        
        $html .= '</div></td></tr></table>';
        $html .= '</div>';
        
        // Título do orçamento
        $html .= '<h2>ORÇAMENTO Nº ' . htmlspecialchars($orcamento['numero']) . '</h2>';
        
        // Informações do orçamento
        $html .= '<div class="info-box">';
        $html .= '<table style="border: none;"><tr>';
        $html .= '<td style="border: none; width: 50%;"><span class="info-label">Data de Emissão:</span> ' . formatarData($orcamento['data_emissao']) . '</td>';
        $html .= '<td style="border: none; width: 50%;"><span class="info-label">Validade:</span> ' . formatarData($orcamento['data_validade']) . '</td>';
        $html .= '</tr><tr>';
        $html .= '<td style="border: none;"><span class="info-label">Vendedor:</span> ' . htmlspecialchars($orcamento['vendedor_nome']) . '</td>';
        $html .= '<td style="border: none;"><span class="info-label">Status:</span> ' . strtoupper($orcamento['status']) . '</td>';
        $html .= '</tr></table>';
        $html .= '</div>';
        
        // Dados do cliente
        $html .= '<h3>CLIENTE</h3>';
        $html .= '<div class="info-box">';
        $html .= '<span class="info-label">Nome:</span> ' . htmlspecialchars($orcamento['cliente_razao_social'] ?? $orcamento['cliente_nome']) . '<br>';
        
        if (!empty($orcamento['cliente_cnpj'])) {
            $html .= '<span class="info-label">CNPJ:</span> ' . formatarCNPJ($orcamento['cliente_cnpj']) . '<br>';
        } elseif (!empty($orcamento['cliente_cpf'])) {
            $html .= '<span class="info-label">CPF:</span> ' . formatarCPF($orcamento['cliente_cpf']) . '<br>';
        }
        
        if (!empty($orcamento['cliente_logradouro'])) {
            $html .= '<span class="info-label">Endereço:</span> ' . htmlspecialchars($orcamento['cliente_logradouro']) . ', ' . htmlspecialchars($orcamento['cliente_numero']) . '<br>';
            $html .= htmlspecialchars($orcamento['cliente_bairro']) . ' - ' . htmlspecialchars($orcamento['cliente_cidade']) . '/' . htmlspecialchars($orcamento['cliente_estado']) . '<br>';
        }
        
        if (!empty($orcamento['cliente_telefone']) || !empty($orcamento['cliente_celular'])) {
            $html .= '<span class="info-label">Telefone:</span> ' . htmlspecialchars($orcamento['cliente_telefone'] ?? $orcamento['cliente_celular']) . '<br>';
        }
        
        if (!empty($orcamento['cliente_email'])) {
            $html .= '<span class="info-label">Email:</span> ' . htmlspecialchars($orcamento['cliente_email']);
        }
        
        $html .= '</div>';
        
        // Itens do orçamento
        $html .= '<h3>ITENS</h3>';
        $html .= '<table>';
        $html .= '<thead><tr>';
        $html .= '<th style="width: 10%;">Código</th>';
        $html .= '<th style="width: 40%;">Descrição</th>';
        $html .= '<th class="text-center" style="width: 10%;">Qtd</th>';
        $html .= '<th class="text-right" style="width: 15%;">Preço Unit.</th>';
        $html .= '<th class="text-right" style="width: 10%;">Desconto</th>';
        $html .= '<th class="text-right" style="width: 15%;">Subtotal</th>';
        $html .= '</tr></thead><tbody>';
        
        foreach ($itens as $item) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($item['produto_id']) . '</td>';
            $html .= '<td>' . htmlspecialchars($item['descricao']) . '</td>';
            $html .= '<td class="text-center">' . number_format($item['quantidade'], 2, ',', '.') . '</td>';
            $html .= '<td class="text-right">' . formatarMoeda($item['preco_unitario']) . '</td>';
            $html .= '<td class="text-right">' . formatarMoeda($item['desconto']) . '</td>';
            $html .= '<td class="text-right">' . formatarMoeda($item['subtotal']) . '</td>';
            $html .= '</tr>';
        }
        
        $html .= '</tbody></table>';
        
        // Totais
        $html .= '<table style="margin-top: 10px;">';
        $html .= '<tr><td class="text-right" style="border: none; width: 70%;"><strong>Subtotal:</strong></td>';
        $html .= '<td class="text-right" style="border: none; width: 30%;"><strong>' . formatarMoeda($orcamento['subtotal']) . '</strong></td></tr>';
        
        if ($orcamento['desconto'] > 0) {
            $html .= '<tr><td class="text-right" style="border: none;"><strong>Desconto:</strong></td>';
            $html .= '<td class="text-right" style="border: none;"><strong>- ' . formatarMoeda($orcamento['desconto']) . '</strong></td></tr>';
        }
        
        $html .= '<tr class="total-row"><td class="text-right" style="border: none;"><strong>TOTAL:</strong></td>';
        $html .= '<td class="text-right" style="border: none;"><strong>' . formatarMoeda($orcamento['total']) . '</strong></td></tr>';
        $html .= '</table>';
        
        // Condições de pagamento e observações
        if (!empty($orcamento['condicoes_pagamento'])) {
            $html .= '<h3>CONDIÇÕES DE PAGAMENTO</h3>';
            $html .= '<div class="info-box">' . nl2br(htmlspecialchars($orcamento['condicoes_pagamento'])) . '</div>';
        }
        
        if (!empty($orcamento['prazo_entrega'])) {
            $html .= '<h3>PRAZO DE ENTREGA</h3>';
            $html .= '<div class="info-box">' . htmlspecialchars($orcamento['prazo_entrega']) . '</div>';
        }
        
        if (!empty($orcamento['observacoes'])) {
            $html .= '<h3>OBSERVAÇÕES</h3>';
            $html .= '<div class="info-box">' . nl2br(htmlspecialchars($orcamento['observacoes'])) . '</div>';
        }
        
        // Footer
        $html .= '<div class="footer">';
        $html .= '<p style="text-align: center;">Este orçamento foi gerado automaticamente pelo sistema SalesFlow em ' . date('d/m/Y H:i:s') . '</p>';
        $html .= '<p style="text-align: center;">Orçamento válido até ' . formatarData($orcamento['data_validade']) . '</p>';
        $html .= '</div>';
        
        return $html;
    }
}

