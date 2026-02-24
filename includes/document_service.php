<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/ai_service.php';
require_once __DIR__ . '/lead_service.php';
require_once __DIR__ . '/helpers.php';

function document_pdo(): PDO
{
    $pdo = db();
    if (!$pdo instanceof PDO) {
        throw new RuntimeException('db() nao retornou PDO');
    }
    return $pdo;
}

function document_normalize_doc_type(string $docType): string
{
    $docType = strtolower(trim($docType));
    $docType = preg_replace('/[^a-z0-9_]+/', '_', $docType ?? '') ?? '';
    $docType = trim($docType, '_');
    if ($docType === '') {
        $docType = 'peticao_inicial';
    }
    return mb_substr($docType, 0, 50);
}

function document_safe_title_from_type(string $docType): string
{
    return 'Minuta de ' . ucfirst(str_replace('_', ' ', $docType));
}

function document_filter_html(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    // Mantem apenas as tags permitidas no retorno do redator.
    $html = strip_tags($html, '<h3><p><ul><li>');

    // Remove atributos em tags permitidas.
    $html = preg_replace('/<\s*(h3|p|ul|li)\b[^>]*>/i', '<$1>', $html) ?? $html;

    return trim($html);
}

function document_fallback_html(array $context, string $docType, array $decision, string $lawyerInstructions): string
{
    $lead = is_array($context['lead'] ?? null) ? $context['lead'] : [];
    $brand = get_branding();
    $brandName = trim((string)($brand['name'] ?? ''));
    if ($brandName === '') {
        $brandName = 'POSSESSORIA-AI';
    }

    $nome = trim((string)($lead['nome'] ?? 'Cliente'));
    $cidade = trim((string)($lead['cidade_uf'] ?? 'local nao informado'));
    $situacao = trim((string)($lead['situacao'] ?? 'situacao possessoria'));
    $decisaoTxt = trim((string)($decision['decisao'] ?? ''));
    if ($decisaoTxt === '') {
        $decisaoTxt = 'Aguardando definicao expressa do advogado';
    }
    $instr = trim($lawyerInstructions);
    $relato = trim((string)($lead['relato'] ?? ''));
    $relato = $relato === '' ? 'Nao informado.' : ai_truncate($relato, 500);

    $parts = [];
    $parts[] = '<h3>' . htmlspecialchars(document_safe_title_from_type($docType), ENT_QUOTES, 'UTF-8') . '</h3>';
    $parts[] = '<p>Escritorio responsavel: ' . htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') . '.</p>';
    $parts[] = '<p>Parte interessada: ' . htmlspecialchars($nome, ENT_QUOTES, 'UTF-8') . '.</p>';
    $parts[] = '<p>Contexto fatico: conflito de ' . htmlspecialchars($situacao, ENT_QUOTES, 'UTF-8') . ' ocorrido em ' . htmlspecialchars($cidade, ENT_QUOTES, 'UTF-8') . '.</p>';
    $parts[] = '<p>Diretriz juridica: ' . htmlspecialchars($decisaoTxt, ENT_QUOTES, 'UTF-8') . '.</p>';
    $parts[] = '<p>Fundamentacao inicial: Art. 1.210 do Codigo Civil e Art. 560 e seguintes do CPC, com foco na protecao possessoria e pedido adequado ao risco identificado.</p>';
    $parts[] = '<p>Relato resumido: ' . htmlspecialchars($relato, ENT_QUOTES, 'UTF-8') . '</p>';
    if ($instr !== '') {
        $parts[] = '<p>Instrucoes adicionais do advogado: ' . htmlspecialchars($instr, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    $parts[] = '<ul><li>Qualificacao das partes e do imovel.</li><li>Narrativa cronologica dos fatos.</li><li>Pedidos e requerimentos processuais.</li></ul>';

    return implode("\n", $parts);
}

function generateLegalDraft(int $leadId, string $docType, string $lawyerInstructions = '', ?int &$generatedDocId = null): string
{
    if ($leadId <= 0) {
        throw new InvalidArgumentException('lead_id invalido');
    }

    $pdo = document_pdo();
    $docType = document_normalize_doc_type($docType);
    $lawyerInstructions = trim($lawyerInstructions);

    $context = ai_collect_lead_context($leadId);
    $brand = get_branding();
    $brandName = trim((string)($brand['name'] ?? ''));
    if ($brandName === '') {
        $brandName = 'POSSESSORIA-AI';
    }

    $stDecision = $pdo->prepare("
        SELECT payload_json
        FROM lead_events
        WHERE lead_id = :lid
          AND event_type = 'lawyer_decision_created'
        ORDER BY id DESC
        LIMIT 1
    ");
    $stDecision->execute([':lid' => $leadId]);
    $decisionRaw = $stDecision->fetchColumn();
    $decision = json_decode(is_string($decisionRaw) ? $decisionRaw : '{}', true);
    if (!is_array($decision)) {
        $decision = [];
    }

    $systemPrompt = "Voce e um Especialista em Redacao Juridica Civil. "
        . "Sua tarefa e redigir um documento formal com base no contexto e na decisao do advogado. "
        . "Use linguagem juridica culta (padrao Brasil), estrutura objetiva de peticao e fundamentacao legal generica "
        . "(exemplo: Art. 1.210 do Codigo Civil). "
        . "Retorne somente HTML com as tags permitidas: <h3>, <p>, <ul>, <li>.";

    if ($docType === 'relatorio_due_diligence') {
        $systemPrompt = "Gere um RELATORIO DE DUE DILIGENCE IMOBILIARIA. "
            . "O foco nao e peticionar, mas sim alertar o CLIENTE sobre os perigos da compra. "
            . "Use topicos: 1. Riscos Identificados, 2. Lacunas de Prova, 3. Recomendacoes de Seguranca. "
            . "Retorne somente HTML com as tags permitidas: <h3>, <p>, <ul>, <li>.";
    }

    $contextJson = json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($contextJson === false) {
        $contextJson = '{}';
    }

    $userPrompt = "Gere um rascunho de: {$docType} para o escritorio {$brandName}\n\n"
        . "Contexto do caso:\n{$contextJson}\n\n"
        . "Decisao do advogado: " . (string)($decision['decisao'] ?? 'Nenhuma') . "\n\n"
        . "Instrucoes adicionais: " . ($lawyerInstructions === '' ? 'Nenhuma' : $lawyerInstructions) . "\n\n"
        . "Retorne apenas HTML pronto para uso.";

    $draftContent = ai_call_openai_raw($systemPrompt, $userPrompt);
    if (!is_string($draftContent) || trim($draftContent) === '') {
        $draftContent = document_fallback_html($context, $docType, $decision, $lawyerInstructions);
    }

    $draftContent = document_filter_html($draftContent);
    if ($draftContent === '') {
        $draftContent = document_fallback_html($context, $docType, $decision, $lawyerInstructions);
    }

    $title = document_safe_title_from_type($docType);

    $sql = "
        INSERT INTO lead_documents (lead_id, doc_type, title, content_html)
        VALUES (:lid, :doc_type, :title, :content_html)
    ";
    $stInsert = $pdo->prepare($sql);
    $stInsert->execute([
        ':lid' => $leadId,
        ':doc_type' => $docType,
        ':title' => $title,
        ':content_html' => $draftContent,
    ]);
    $docId = (int)$pdo->lastInsertId();
    $generatedDocId = $docId;

    createLeadEvent(
        $leadId,
        'document_generated',
        "Minuta gerada: {$docType}",
        [
            'doc_id' => $docId,
            'doc_type' => $docType,
            'title' => $title,
        ],
        'info',
        'system',
        'internal'
    );

    return $draftContent;
}

/**
 * Retorna lista resumida de documentos de um lead.
 */
function listLeadDocuments(int $leadId): array
{
    if ($leadId <= 0) {
        return [];
    }

    $pdo = document_pdo();
    $st = $pdo->prepare("
        SELECT id, lead_id, doc_type, title, created_at
        FROM lead_documents
        WHERE lead_id = :lead_id
        ORDER BY created_at DESC, id DESC
    ");
    $st->execute([':lead_id' => $leadId]);
    return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
}

/**
 * Retorna o conteudo completo de um documento.
 */
function getDocumentById(int $docId): ?array
{
    if ($docId <= 0) {
        return null;
    }

    $pdo = document_pdo();
    $st = $pdo->prepare("
        SELECT *
        FROM lead_documents
        WHERE id = :id
        LIMIT 1
    ");
    $st->execute([':id' => $docId]);
    $doc = $st->fetch(PDO::FETCH_ASSOC);
    return is_array($doc) ? $doc : null;
}
