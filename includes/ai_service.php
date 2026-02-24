<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Motor de inteligencia juridica para parecer preliminar de acoes possessorias.
 */

function ai_pdo(): PDO
{
    $db = db();
    if (!$db instanceof PDO) {
        throw new RuntimeException('db() nao retornou PDO');
    }
    return $db;
}

function ai_json_arr($maybeJson): array
{
    if ($maybeJson === null) {
        return [];
    }
    if (is_array($maybeJson)) {
        return $maybeJson;
    }
    $raw = trim((string)$maybeJson);
    if ($raw === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function ai_truncate(string $text, int $max = 240): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }
    if (mb_strlen($text) <= $max) {
        return $text;
    }
    if ($max <= 4) {
        return mb_substr($text, 0, $max);
    }
    return mb_substr($text, 0, $max - 3) . '...';
}

function ai_provider_enabled(): bool
{
    $provider = strtolower(trim((string)($_ENV['AI_PROVIDER'] ?? 'none')));
    $apiKey = trim((string)($_ENV['AI_API_KEY'] ?? ''));
    return $provider === 'openai' && $apiKey !== '';
}

function ai_column_exists(string $table, string $column): bool
{
    static $cache = [];
    $key = strtolower(trim($table)) . '.' . strtolower(trim($column));
    if (array_key_exists($key, $cache)) {
        return (bool)$cache[$key];
    }

    $pdo = ai_pdo();
    $sql = "
        SELECT COUNT(*) AS c
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = :table_name
          AND column_name = :column_name
    ";
    $st = $pdo->prepare($sql);
    $st->execute([
        ':table_name' => $table,
        ':column_name' => $column,
    ]);
    $count = (int)($st->fetchColumn() ?: 0);
    $cache[$key] = ($count > 0);
    return $cache[$key];
}

function ai_safe_column_exists(string $table, string $column): bool
{
    try {
        return ai_column_exists($table, $column);
    } catch (Throwable $e) {
        if (function_exists('app_log')) {
            app_log('AI column check WARN: ' . $e->getMessage());
        }
        return false;
    }
}

function ai_table_exists(string $table): bool
{
    static $cache = [];
    $table = strtolower(trim($table));
    if ($table === '') {
        return false;
    }
    if (array_key_exists($table, $cache)) {
        return (bool)$cache[$table];
    }

    $pdo = ai_pdo();
    $sql = "
        SELECT COUNT(*) AS c
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = :table_name
    ";
    $st = $pdo->prepare($sql);
    $st->execute([':table_name' => $table]);
    $count = (int)($st->fetchColumn() ?: 0);
    $cache[$table] = ($count > 0);
    return $cache[$table];
}

function ai_safe_table_exists(string $table): bool
{
    try {
        return ai_table_exists($table);
    } catch (Throwable $e) {
        if (function_exists('app_log')) {
            app_log('AI table check WARN: ' . $e->getMessage());
        }
        return false;
    }
}

function ai_extract_json_object(string $text): ?array
{
    $text = trim($text);
    if ($text === '') {
        return null;
    }

    if (preg_match('/```(?:json)?\s*(.*?)```/is', $text, $m)) {
        $text = trim((string)$m[1]);
    }

    $direct = json_decode($text, true);
    if (is_array($direct)) {
        return $direct;
    }

    $start = strpos($text, '{');
    $end = strrpos($text, '}');
    if ($start === false || $end === false || $end <= $start) {
        return null;
    }

    $slice = substr($text, $start, ($end - $start + 1));
    $decoded = json_decode($slice, true);
    return is_array($decoded) ? $decoded : null;
}

function ai_collect_lead_context(int $leadId): array
{
    if ($leadId <= 0) {
        throw new InvalidArgumentException('leadId invalido');
    }

    $pdo = ai_pdo();

    $extraCols = [];
    if (ai_safe_column_exists('leads', 'checklist_provas_json')) {
        $extraCols[] = 'checklist_provas_json';
    }
    if (ai_safe_column_exists('leads', 'checklist_liminar_json')) {
        $extraCols[] = 'checklist_liminar_json';
    }

    $sql = "
        SELECT
            id,
            nome,
            tipo_imovel,
            cidade_uf,
            situacao,
            data_fato,
            dias_desde_fato,
            status_forca,
            provas_json,
            risco_flags_json,
            urgencia_raw,
            risco_imediato_raw,
            relato,
            melhor_horario,
            car_numero,
            ccir_numero,
            itr_info,
            status_kanban,
            origem,
            created_at
        FROM leads
        WHERE id = :id
        LIMIT 1
    ";
    if (!empty($extraCols)) {
        $sql = str_replace(
            "            created_at",
            implode(",\n", array_map(fn($x) => "            {$x}", $extraCols)) . ",\n            created_at",
            $sql
        );
    }

    $st = $pdo->prepare($sql);
    $st->execute([':id' => $leadId]);
    $lead = $st->fetch(PDO::FETCH_ASSOC);

    if (!$lead) {
        throw new RuntimeException('Lead nao encontrado');
    }

    $lead['provas'] = ai_json_arr($lead['provas_json'] ?? null);
    $lead['risco_flags'] = ai_json_arr($lead['risco_flags_json'] ?? null);
    $lead['checklist_provas'] = ai_json_arr($lead['checklist_provas_json'] ?? null);
    $lead['checklist_liminar'] = ai_json_arr($lead['checklist_liminar_json'] ?? null);

    $checklistState = [];
    $hasChecklistTable = ai_safe_table_exists('lead_checklist')
        && ai_safe_column_exists('lead_checklist', 'lead_id')
        && ai_safe_column_exists('lead_checklist', 'item_key')
        && ai_safe_column_exists('lead_checklist', 'completed');

    if ($hasChecklistTable) {
        try {
            $stCheck = $pdo->prepare("
                SELECT item_key, completed
                FROM lead_checklist
                WHERE lead_id = :id
                ORDER BY item_key ASC
            ");
            $stCheck->execute([':id' => $leadId]);
            $rows = $stCheck->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $row) {
                $k = trim((string)($row['item_key'] ?? ''));
                if ($k === '') {
                    continue;
                }
                $checklistState[$k] = ((int)($row['completed'] ?? 0) === 1) ? 1 : 0;
            }
            ksort($checklistState, SORT_NATURAL | SORT_FLAG_CASE);
        } catch (Throwable $e) {
            if (function_exists('app_log')) {
                app_log('AI context WARN (lead_checklist): ' . $e->getMessage());
            }
        }
    }
    $lead['checklist_state'] = $checklistState;

    $messages = [];
    try {
        $stm = $pdo->prepare("
            SELECT m.direction, m.body, m.created_at
            FROM messages m
            INNER JOIN conversations c ON c.id = m.conversation_id
            WHERE c.lead_id = :lead_id
            ORDER BY m.id DESC
            LIMIT 20
        ");
        $stm->execute([':lead_id' => $leadId]);
        $messages = $stm->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        if (function_exists('app_log')) {
            app_log('AI context WARN (messages): ' . $e->getMessage());
        }
    }

    $messages = array_reverse($messages);
    $timeline = [];
    foreach ($messages as $m) {
        $direction = (($m['direction'] ?? '') === 'out') ? 'advogado' : 'cliente';
        $body = ai_truncate((string)($m['body'] ?? ''), 180);
        if ($body === '') {
            continue;
        }
        $timeline[] = [
            'at' => (string)($m['created_at'] ?? ''),
            'de' => $direction,
            'mensagem' => $body,
        ];
    }

    return [
        'lead' => $lead,
        'checklist' => $checklistState,
        'timeline' => $timeline,
    ];
}

function ai_recursive_ksort(&$value): void
{
    if (!is_array($value)) {
        return;
    }
    ksort($value);
    foreach ($value as &$item) {
        if (is_array($item)) {
            ai_recursive_ksort($item);
        }
    }
}

function ai_sort_string_list($value): array
{
    if (!is_array($value)) {
        return [];
    }
    $out = [];
    foreach ($value as $v) {
        $s = trim((string)$v);
        if ($s === '') {
            continue;
        }
        $out[] = $s;
    }
    $out = array_values(array_unique($out));
    sort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}

function ai_normalize_checklist_map($value): array
{
    if (!is_array($value)) {
        return [];
    }
    $out = [];
    foreach ($value as $k => $v) {
        $key = trim((string)$k);
        if ($key === '') {
            continue;
        }
        $out[$key] = ((int)$v === 1) ? 1 : 0;
    }
    ksort($out, SORT_NATURAL | SORT_FLAG_CASE);
    return $out;
}

/**
 * Extrai apenas os campos estaveis e juridicamente relevantes para deduplicacao.
 */
function ai_context_for_hash(array $context): array
{
    $lead = is_array($context['lead'] ?? null) ? $context['lead'] : [];
    $checklist = is_array($context['checklist'] ?? null)
        ? $context['checklist']
        : (is_array($lead['checklist_state'] ?? null) ? $lead['checklist_state'] : []);
    $timeline = is_array($context['timeline'] ?? null) ? $context['timeline'] : [];

    $stable = [
        'lead' => [
            'nome' => (string)($lead['nome'] ?? ''),
            'situacao' => (string)($lead['situacao'] ?? ''),
            'tipo_imovel' => (string)($lead['tipo_imovel'] ?? ''),
            'cidade_uf' => (string)($lead['cidade_uf'] ?? ''),
            'data_fato' => (string)($lead['data_fato'] ?? ''),
            'dias_desde_fato' => (int)($lead['dias_desde_fato'] ?? 0),
            'status_forca' => (string)($lead['status_forca'] ?? ''),
            'urgencia_raw' => (string)($lead['urgencia_raw'] ?? ''),
            'risco_imediato_raw' => (string)($lead['risco_imediato_raw'] ?? ''),
            'relato' => (string)($lead['relato'] ?? ''),
            'provas' => ai_sort_string_list($lead['provas'] ?? []),
            'risco_flags' => ai_sort_string_list($lead['risco_flags'] ?? []),
            'checklist_provas' => ai_sort_string_list($lead['checklist_provas'] ?? []),
            'checklist_liminar' => ai_sort_string_list($lead['checklist_liminar'] ?? []),
        ],
        'checklist' => ai_normalize_checklist_map($checklist),
        'timeline' => array_map(static function ($m): array {
            return [
                'de' => (string)($m['de'] ?? ''),
                'mensagem' => (string)($m['mensagem'] ?? ''),
            ];
        }, $timeline),
    ];

    ai_recursive_ksort($stable);
    return $stable;
}

/**
 * Calcula hash estavel do contexto para evitar analise duplicada.
 */
function ai_calculate_context_hash(array $context): string
{
    $stableContext = ai_context_for_hash($context);
    $json = json_encode($stableContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($json)) {
        $json = serialize($stableContext);
    }
    return md5($json);
}

/**
 * Verifica se ja existe parecer de IA para o mesmo hash de contexto.
 */
function ai_is_analysis_duplicated(int $leadId, string $currentHash): bool
{
    $pdo = ai_pdo();
    $sql = "
        SELECT payload_json
        FROM lead_events
        WHERE lead_id = :lid AND event_type = 'ia_parecer_created'
        ORDER BY id DESC
        LIMIT 1
    ";
    $st = $pdo->prepare($sql);
    $st->execute([':lid' => $leadId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        return false;
    }

    $payload = json_decode((string)($row['payload_json'] ?? ''), true);
    if (!is_array($payload)) {
        return false;
    }
    $lastHash = (string)($payload['_context_hash'] ?? '');
    if ($lastHash === '') {
        return false;
    }

    return hash_equals($lastHash, $currentHash);
}

/**
 * Checklist minimo de integridade (Quem, Quando, Onde, Como).
 */
function ai_check_minimum_integrity(array $context): array
{
    $lead = is_array($context['lead'] ?? null) ? $context['lead'] : [];
    $missing = [];

    $quem = trim((string)($lead['nome'] ?? ''));
    if ($quem === '') {
        $missing[] = 'quem';
    }

    $dataFato = trim((string)($lead['data_fato'] ?? ''));
    $dias = (int)($lead['dias_desde_fato'] ?? 0);
    if ($dataFato === '' && $dias <= 0) {
        $missing[] = 'quando';
    }

    $onde = trim((string)($lead['cidade_uf'] ?? ''));
    if ($onde === '') {
        $missing[] = 'onde';
    }

    $como = trim((string)($lead['relato'] ?? ''));
    if (mb_strlen($como) < 24) {
        $missing[] = 'como';
    }

    return [
        'ok' => count($missing) === 0,
        'missing' => $missing,
    ];
}

function ai_build_system_prompt(): string
{
    return "Voce e um Especialista em Direito Imobiliario e Riscos Patrimoniais.
Sua analise deve focar em identificar RISCO DE EVICCAO e POSSE ANTERIOR POR TERCEIROS.

CRITERIOS DE ALERTA:
1. Se o vendedor for Construtora/Empresa, verifique se ha autorizacoes de transferencia duplicadas.
2. Se o comprador nao tem declaracoes de vizinhos ou historico de consumo, marque como \"RISCO CRITICO DE PERDA DE POSSE\".
3. Verifique se o contrato mencionado protege contra EVICCAO (perda do bem por decisao judicial).

REGRAS:
1. Responda APENAS em JSON valido.
2. Seja conservador na analise de risco.
3. Identifique lacunas de prova (fotos, testemunhas, boletim de ocorrencia, declaracoes de vizinhos, historico de consumo).
4. Nao invente fatos que nao estejam nos dados.

ESTRUTURA JSON ESPERADA:
{
  \"parecer_preliminar\": \"Resumo de 2 a 3 paragrafos\",
  \"pontos_atencao\": [\"ponto 1\", \"ponto 2\"],
  \"estrategia_sugerida\": [\"acao 1\", \"acao 2\"],
  \"probabilidade_sucesso\": \"Alta/Media/Baixa\",
  \"documentos_faltantes\": [\"doc 1\", \"doc 2\"],
  \"alerta_eviccao\": \"Texto explicando o risco de perda do imovel\",
  \"nivel_risco_patrimonial\": \"Baixo/Medio/Critico\",
  \"recomendacao_contratual\": \"Clausula especifica para proteger o cliente\"
}";
}

function ai_build_user_prompt(array $ctx): string
{
    $lead = $ctx['lead'] ?? [];
    $payload = [
        'nome' => (string)($lead['nome'] ?? ''),
        'situacao' => (string)($lead['situacao'] ?? ''),
        'tipo_imovel' => (string)($lead['tipo_imovel'] ?? ''),
        'cidade_uf' => (string)($lead['cidade_uf'] ?? ''),
        'data_fato' => (string)($lead['data_fato'] ?? ''),
        'dias_desde_fato' => (int)($lead['dias_desde_fato'] ?? 0),
        'status_forca' => (string)($lead['status_forca'] ?? ''),
        'urgencia_raw' => (string)($lead['urgencia_raw'] ?? ''),
        'risco_imediato_raw' => (string)($lead['risco_imediato_raw'] ?? ''),
        'provas' => $lead['provas'] ?? [],
        'risco_flags' => $lead['risco_flags'] ?? [],
        'checklist' => is_array($ctx['checklist'] ?? null) ? $ctx['checklist'] : [],
        'relato' => (string)($lead['relato'] ?? ''),
        'historico_conversa' => $ctx['timeline'] ?? [],
    ];

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        $json = '{}';
    }
    return "Analise este caso possessorio com base no contexto abaixo:\n" . $json;
}

function ai_call_openai_json(string $systemPrompt, string $userPrompt): ?array
{
    if (!ai_provider_enabled()) {
        return null;
    }
    if (!function_exists('curl_init')) {
        return null;
    }

    $apiKey = trim((string)($_ENV['AI_API_KEY'] ?? ''));
    $model = trim((string)($_ENV['AI_MODEL'] ?? ''));
    if ($model === '') {
        $model = 'gpt-4o-mini';
    }
    $tempRaw = (string)($_ENV['AI_TEMPERATURE'] ?? '0.2');
    $temperature = is_numeric($tempRaw) ? (float)$tempRaw : 0.2;
    if ($temperature < 0) $temperature = 0.0;
    if ($temperature > 1) $temperature = 1.0;

    $baseUrl = trim((string)($_ENV['AI_BASE_URL'] ?? 'https://api.openai.com/v1'));
    $baseUrl = rtrim($baseUrl, '/');

    $body = [
        'model' => $model,
        'temperature' => $temperature,
        'response_format' => ['type' => 'json_object'],
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ],
    ];

    $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        return null;
    }

    $ch = curl_init($baseUrl . '/chat/completions');
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $raw = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $err !== '') {
        if (function_exists('app_log')) {
            app_log('AI provider ERROR (curl): ' . $err);
        }
        return null;
    }

    if ($http < 200 || $http >= 300) {
        if (function_exists('app_log')) {
            app_log('AI provider ERROR (http ' . $http . '): ' . ai_truncate((string)$raw, 400));
        }
        return null;
    }

    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) {
        return null;
    }

    $content = $decoded['choices'][0]['message']['content'] ?? null;
    if (is_array($content)) {
        $content = json_encode($content, JSON_UNESCAPED_UNICODE);
    }
    if (!is_string($content) || trim($content) === '') {
        return null;
    }

    return ai_extract_json_object($content);
}

function ai_call_openai_raw(string $systemPrompt, string $userPrompt): ?string
{
    if (!ai_provider_enabled()) {
        return null;
    }
    if (!function_exists('curl_init')) {
        return null;
    }

    $apiKey = trim((string)($_ENV['AI_API_KEY'] ?? ''));
    $model = trim((string)($_ENV['AI_MODEL'] ?? ''));
    if ($model === '') {
        $model = 'gpt-4o-mini';
    }
    $tempRaw = (string)($_ENV['AI_TEMPERATURE'] ?? '0.2');
    $temperature = is_numeric($tempRaw) ? (float)$tempRaw : 0.2;
    if ($temperature < 0) $temperature = 0.0;
    if ($temperature > 1) $temperature = 1.0;

    $baseUrl = trim((string)($_ENV['AI_BASE_URL'] ?? 'https://api.openai.com/v1'));
    $baseUrl = rtrim($baseUrl, '/');

    $body = [
        'model' => $model,
        'temperature' => $temperature,
        'messages' => [
            ['role' => 'system', 'content' => $systemPrompt],
            ['role' => 'user', 'content' => $userPrompt],
        ],
    ];

    $payload = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($payload === false) {
        return null;
    }

    $ch = curl_init($baseUrl . '/chat/completions');
    if ($ch === false) {
        return null;
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => $payload,
    ]);

    $raw = curl_exec($ch);
    $http = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($raw === false || $err !== '') {
        if (function_exists('app_log')) {
            app_log('AI RAW provider ERROR (curl): ' . $err);
        }
        return null;
    }

    if ($http < 200 || $http >= 300) {
        if (function_exists('app_log')) {
            app_log('AI RAW provider ERROR (http ' . $http . '): ' . ai_truncate((string)$raw, 400));
        }
        return null;
    }

    $decoded = json_decode((string)$raw, true);
    if (!is_array($decoded)) {
        return null;
    }

    $content = $decoded['choices'][0]['message']['content'] ?? null;
    if (is_array($content)) {
        $content = json_encode($content, JSON_UNESCAPED_UNICODE);
    }
    if (!is_string($content)) {
        return null;
    }

    $content = trim($content);
    return $content === '' ? null : $content;
}

function ai_normalize_doc_name(string $doc): string
{
    $d = strtolower(trim($doc));
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $d);
    if (is_string($ascii) && $ascii !== '') {
        $d = strtolower($ascii);
    }
    return $d;
}

function ai_default_documents_missing(array $lead): array
{
    $provas = $lead['provas'] ?? [];
    $norm = array_map(fn($x) => ai_normalize_doc_name((string)$x), is_array($provas) ? $provas : []);

    $missing = [];
    $hasBo = in_array('boletim_ocorrencia', $norm, true) || in_array('bo', $norm, true);
    $hasFotos = in_array('fotos', $norm, true) || in_array('foto', $norm, true);
    $hasTest = in_array('testemunhas', $norm, true) || in_array('testemunha', $norm, true);
    $hasDocs = in_array('documentos', $norm, true) || in_array('contrato', $norm, true);

    if (!$hasBo) $missing[] = 'Boletim de ocorrencia';
    if (!$hasFotos) $missing[] = 'Fotos e/ou videos recentes do esbulho/turbacao';
    if (!$hasTest) $missing[] = 'Identificacao de testemunhas com contato';
    if (!$hasDocs) $missing[] = 'Documentos que comprovem posse (CCIR, ITR, contratos, recibos)';

    return $missing;
}

function ai_estimate_probability(array $lead): string
{
    $score = 0;

    $situacao = strtolower((string)($lead['situacao'] ?? ''));
    if ($situacao === 'esbulho') $score += 2;
    if ($situacao === 'turbacao') $score += 1;

    if (strtolower((string)($lead['risco_imediato_raw'] ?? '')) === 'sim') $score += 2;
    if (strtolower((string)($lead['status_forca'] ?? '')) === 'forca_nova') $score += 2;
    if (strtolower((string)($lead['urgencia_raw'] ?? '')) === 'alta') $score += 1;

    $provasNorm = array_map(
        fn($x) => ai_normalize_doc_name((string)$x),
        is_array($lead['provas'] ?? null) ? $lead['provas'] : []
    );
    if (in_array('bo', $provasNorm, true) || in_array('boletim_ocorrencia', $provasNorm, true)) $score += 2;
    if (in_array('fotos', $provasNorm, true) || in_array('videos', $provasNorm, true)) $score += 1;
    if (in_array('testemunhas', $provasNorm, true)) $score += 1;

    $dias = (int)($lead['dias_desde_fato'] ?? 9999);
    if ($dias > 365) $score -= 2;
    elseif ($dias <= 30) $score += 1;

    if ($score >= 6) return 'Alta';
    if ($score >= 3) return 'Media';
    return 'Baixa';
}

function ai_build_fallback_analysis(array $ctx): array
{
    $lead = $ctx['lead'] ?? [];
    $nome = (string)($lead['nome'] ?? 'Cliente');
    $situacao = (string)($lead['situacao'] ?? 'conflito possesssorio');
    $cidade = (string)($lead['cidade_uf'] ?? 'local nao informado');
    $relato = trim((string)($lead['relato'] ?? ''));
    $prob = ai_estimate_probability($lead);
    $faltantes = ai_default_documents_missing($lead);
    $checklist = is_array($ctx['checklist'] ?? null) ? $ctx['checklist'] : [];

    $p1 = "Analise preliminar do caso de {$nome}: ha indicios de {$situacao} em {$cidade}, com necessidade de consolidar cronologia dos fatos e cadeia probatoria da posse.";
    $p2 = "Com base nas informacoes atuais, a probabilidade inicial foi classificada como {$prob}. O parecer e conservador e depende da consistencia documental e da capacidade de demonstrar posse anterior, data do conflito e risco de dano continuado.";
    if ($relato !== '') {
        $p2 .= ' Relato resumido: "' . ai_truncate($relato, 260) . '".';
    }

    $pontos = [
        'Validar a data exata do fato e identificar testemunhas presenciais.',
        'Conferir coerencia entre relato, provas digitais e documentos de posse.',
        'Checar risco de agravamento para avaliar urgencia de pedido liminar.',
    ];

    $estrategia = [
        'Organizar dossie probatorio com documentos possessorios e evidencias do fato.',
        'Priorizar notificacao/medida inicial conforme risco e disponibilidade documental.',
        'Definir estrategia judicial (reintegracao/manutencao/interdito) apos validacao final.',
    ];

    $provasNorm = array_map(
        fn($x) => ai_normalize_doc_name((string)$x),
        is_array($lead['provas'] ?? null) ? $lead['provas'] : []
    );
    $checklistProvasNorm = array_map(
        fn($x) => ai_normalize_doc_name((string)$x),
        is_array($lead['checklist_provas'] ?? null) ? $lead['checklist_provas'] : []
    );

    $hasDeclVizinhos = ((int)($checklist['decl_vizinhos'] ?? 0) === 1)
        || in_array('decl_vizinhos', $checklistProvasNorm, true)
        || in_array('declaracao de vizinhos', $provasNorm, true)
        || in_array('declaracoes de vizinhos', $provasNorm, true)
        || in_array('testemunhas', $provasNorm, true);

    $hasContasAntigas = ((int)($checklist['contas_antigas'] ?? 0) === 1)
        || in_array('contas_antigas', $checklistProvasNorm, true)
        || in_array('historico de consumo', $provasNorm, true)
        || in_array('conta de agua', $provasNorm, true)
        || in_array('conta de luz', $provasNorm, true)
        || in_array('contas de agua e luz', $provasNorm, true);

    $riscoPatrimonial = (!$hasDeclVizinhos || !$hasContasAntigas) ? 'Critico' : 'Medio';
    $alertaEviccao = ($riscoPatrimonial === 'Critico')
        ? 'RISCO CRITICO DE PERDA DE POSSE: faltam provas faticas essenciais (declaracoes de vizinhos e/ou historico de consumo). Sem essas evidencias, cresce o risco de contestacao da posse anterior e de eviccao.'
        : 'Risco moderado de eviccao: reforcar verificacao da cadeia dominial e validar clausulas contratuais de garantia.';
    $recomendacaoContratual = 'Incluir clausula expressa de garantia contra eviccao, com obrigacao de defesa pelo alienante, devolucao integral do preco e indenizacao por perdas e danos em caso de perda judicial do imovel.';

    return [
        'parecer_preliminar' => $p1 . "\n\n" . $p2,
        'pontos_atencao' => $pontos,
        'estrategia_sugerida' => $estrategia,
        'probabilidade_sucesso' => $prob,
        'documentos_faltantes' => $faltantes,
        'alerta_eviccao' => $alertaEviccao,
        'nivel_risco_patrimonial' => $riscoPatrimonial,
        'recomendacao_contratual' => $recomendacaoContratual,
    ];
}

function ai_string_list($value): array
{
    if (!is_array($value)) return [];
    $out = [];
    foreach ($value as $v) {
        $s = trim((string)$v);
        if ($s === '') continue;
        $out[] = $s;
    }
    return array_values(array_slice(array_unique($out), 0, 8));
}

function ai_normalize_analysis(array $raw, array $fallback): array
{
    $parecer = trim((string)($raw['parecer_preliminar'] ?? ''));
    if ($parecer === '') {
        $parecer = (string)$fallback['parecer_preliminar'];
    }

    $pontos = ai_string_list($raw['pontos_atencao'] ?? null);
    if (!$pontos) {
        $pontos = ai_string_list($fallback['pontos_atencao'] ?? []);
    }

    $estrategia = ai_string_list($raw['estrategia_sugerida'] ?? null);
    if (!$estrategia) {
        $estrategia = ai_string_list($fallback['estrategia_sugerida'] ?? []);
    }

    $probRaw = trim((string)($raw['probabilidade_sucesso'] ?? ''));
    $probNorm = strtolower(ai_normalize_doc_name($probRaw));
    if ($probNorm === 'alta') $prob = 'Alta';
    elseif ($probNorm === 'media') $prob = 'Media';
    elseif ($probNorm === 'baixa') $prob = 'Baixa';
    else $prob = (string)$fallback['probabilidade_sucesso'];

    $faltantes = ai_string_list($raw['documentos_faltantes'] ?? null);
    if (!$faltantes) {
        $faltantes = ai_string_list($fallback['documentos_faltantes'] ?? []);
    }

    $alertaEviccao = trim((string)($raw['alerta_eviccao'] ?? ''));
    if ($alertaEviccao === '') {
        $alertaEviccao = trim((string)($fallback['alerta_eviccao'] ?? ''));
    }

    $riscoPatRaw = trim((string)($raw['nivel_risco_patrimonial'] ?? ''));
    $riscoPatNorm = strtolower(ai_normalize_doc_name($riscoPatRaw));
    if ($riscoPatNorm === 'baixo') $riscoPatrimonial = 'Baixo';
    elseif ($riscoPatNorm === 'medio' || $riscoPatNorm === 'med') $riscoPatrimonial = 'Medio';
    elseif ($riscoPatNorm === 'critico' || $riscoPatNorm === 'critica') $riscoPatrimonial = 'Critico';
    else $riscoPatrimonial = (string)($fallback['nivel_risco_patrimonial'] ?? 'Medio');

    $recomendacaoContratual = trim((string)($raw['recomendacao_contratual'] ?? ''));
    if ($recomendacaoContratual === '') {
        $recomendacaoContratual = trim((string)($fallback['recomendacao_contratual'] ?? ''));
    }

    return [
        'parecer_preliminar' => $parecer,
        'pontos_atencao' => $pontos,
        'estrategia_sugerida' => $estrategia,
        'probabilidade_sucesso' => $prob,
        'documentos_faltantes' => $faltantes,
        'alerta_eviccao' => $alertaEviccao,
        'nivel_risco_patrimonial' => $riscoPatrimonial,
        'recomendacao_contratual' => $recomendacaoContratual,
    ];
}

function ai_register_analysis_event(int $leadId, array $payload): void
{
    if (function_exists('createLeadEvent')) {
        createLeadEvent(
            $leadId,
            'ia_parecer_created',
            'Parecer Automatico da IA',
            $payload,
            'info',
            'possessoria-ai'
        );
        return;
    }

    $pdo = ai_pdo();
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) $json = '{}';

    $st = $pdo->prepare("
        INSERT INTO lead_events (lead_id, event_type, payload_json, created_at)
        VALUES (:lid, :type, :payload, NOW())
    ");
    $st->execute([
        ':lid' => $leadId,
        ':type' => 'ia_parecer_created',
        ':payload' => $json,
    ]);
}

function generateAiLegalAnalysis(int $leadId): array
{
    $ctx = ai_collect_lead_context($leadId);
    $integrity = ai_check_minimum_integrity($ctx);
    if (!$integrity['ok']) {
        return [
            'ok' => false,
            'lead_id' => $leadId,
            'skipped' => true,
            'reason' => 'minimum_context_incomplete',
            'missing' => $integrity['missing'],
        ];
    }

    $currentHash = ai_calculate_context_hash($ctx);
    if (ai_is_analysis_duplicated($leadId, $currentHash)) {
        return [
            'ok' => true,
            'lead_id' => $leadId,
            'skipped' => true,
            'reason' => 'duplicate_context',
            'context_hash' => $currentHash,
        ];
    }

    $fallback = ai_build_fallback_analysis($ctx);

    $systemPrompt = ai_build_system_prompt();
    $userPrompt = ai_build_user_prompt($ctx);

    $providerRaw = ai_call_openai_json($systemPrompt, $userPrompt);
    $analysis = is_array($providerRaw)
        ? ai_normalize_analysis($providerRaw, $fallback)
        : $fallback;

    $source = is_array($providerRaw) ? 'openai' : 'fallback';
    $analysis['meta'] = [
        'source' => $source,
        'provider' => strtolower(trim((string)($_ENV['AI_PROVIDER'] ?? 'none'))),
        'model' => trim((string)($_ENV['AI_MODEL'] ?? '')),
        'prompt_version' => 'golden-v2',
        'generated_at' => date('Y-m-d H:i:s'),
    ];
    $analysis['_context_hash'] = $currentHash;
    $disclaimer = "\n\n---\n*Aviso: Esta e uma analise preliminar gerada por IA para suporte informativo e nao substitui o parecer final do seu advogado.*";
    $parecer = trim((string)($analysis['parecer_preliminar'] ?? ''));
    if ($parecer === '') {
        $analysis['parecer_preliminar'] = ltrim($disclaimer);
    } elseif (mb_strpos($parecer, $disclaimer) === false) {
        $analysis['parecer_preliminar'] = $parecer . $disclaimer;
    } else {
        $analysis['parecer_preliminar'] = $parecer;
    }

    ai_register_analysis_event($leadId, $analysis);

    return [
        'ok' => true,
        'lead_id' => $leadId,
        'source' => $source,
        'analysis' => $analysis,
    ];
}
