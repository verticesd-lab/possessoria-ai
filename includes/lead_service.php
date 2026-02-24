<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/ai_service.php';

/**
 * ======= Utilidades básicas =======
 */
function norm(?string $s): ?string {
    if ($s === null) return null;
    $s = trim($s);
    $s = preg_replace('/[\x00-\x1F\x7F]/u', '', $s);
    return $s === '' ? null : $s;
}

function phone_digits(?string $s): string {
    $s = $s ?? '';
    $digits = preg_replace('/\D+/', '', $s);
    return $digits ?: '';
}

function parse_date(?string $s): ?string {
    $s = norm($s);
    if (!$s) return null;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    if (!$d) return null;
    return $d->format('Y-m-d');
}

function compute_time(?string $dateYmd): array {
    if (!$dateYmd) return ['dias' => null, 'forca' => null];

    $tz = new DateTimeZone('America/Sao_Paulo');
    $fato = DateTime::createFromFormat('Y-m-d', $dateYmd, $tz);
    if (!$fato) return ['dias' => null, 'forca' => null];

    $hoje = new DateTime('now', $tz);
    $diff = $hoje->diff($fato);

    $dias = (int)$diff->format('%r%a');
    if ($dias > 0) $dias = 0; // data futura -> 0
    $dias = abs($dias);

    $forca = ($dias <= 366) ? 'forca_nova' : 'forca_velha';
    return ['dias' => $dias, 'forca' => $forca];
}

function pick_enum(?string $value, array $allowed, ?string $default = null): ?string {
    $value = norm($value);
    if (!$value) return $default;
    return in_array($value, $allowed, true) ? $value : $default;
}

function safe_int($v, int $default = 0): int {
    if ($v === null) return $default;
    if (is_int($v)) return $v;
    if (is_numeric($v)) return (int)$v;
    return $default;
}

/**
 * ======= Regras do Kanban =======
 */
function initial_status(): string {
    return 'triagem_critica';
}

function allowed_kanban_statuses(): array {
    return [
        'triagem_critica',
        'analise_provas',
        'peticionamento_urgente',
        'audiencia_justificacao',
        'cumprimento_mandado',
        'pos_crise',
    ];
}

function normalize_kanban_status($status): string {
    $s = strtolower(trim((string)($status ?? '')));
    if ($s === '') return initial_status();

    if (!in_array($s, allowed_kanban_statuses(), true)) {
        return initial_status();
    }
    return $s;
}

/**
 * ======= DB (este service trabalha com PDO) =======
 */
function lead_pdo(): PDO {
    $db = db();
    if (!$db instanceof PDO) {
        throw new RuntimeException('db() não retornou PDO. Ajuste includes/db.php para retornar PDO.');
    }
    return $db;
}

/**
 * Retorna o token publico do lead ou cria um novo token seguro quando ausente.
 */
function getOrCreateClientToken(int $leadId): string {
    if ($leadId <= 0) {
        throw new InvalidArgumentException('Lead invalido');
    }

    $pdo = lead_pdo();

    $st = $pdo->prepare("
        SELECT public_token
        FROM leads
        WHERE id = :id
        LIMIT 1
    ");
    $st->execute([':id' => $leadId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Lead nao encontrado');
    }

    $token = trim((string)($row['public_token'] ?? ''));
    if ($token !== '') {
        return $token;
    }

    $token = bin2hex(random_bytes(16));
    $up = $pdo->prepare("
        UPDATE leads
        SET public_token = :token
        WHERE id = :id
          AND (public_token IS NULL OR public_token = '')
        LIMIT 1
    ");
    $up->execute([
        ':token' => $token,
        ':id' => $leadId,
    ]);

    if ($up->rowCount() > 0) {
        return $token;
    }

    $st->execute([':id' => $leadId]);
    $freshToken = trim((string)($st->fetchColumn() ?: ''));
    if ($freshToken !== '') {
        return $freshToken;
    }

    throw new RuntimeException('Nao foi possivel gerar public_token para o lead');
}

/**
 * Registra evento na tabela lead_events.
 */
function lead_event(int $leadId, string $eventType, array $payload): void {
    $pdo = lead_pdo();

    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($payloadJson === false) $payloadJson = '{}';

    $evt = $pdo->prepare("
        INSERT INTO lead_events (lead_id, event_type, payload_json)
        VALUES (:lead_id, :event_type, :payload_json)
    ");
    $evt->execute([
        ':lead_id' => $leadId,
        ':event_type' => $eventType,
        ':payload_json' => $payloadJson,
    ]);
}

/**
 * Atualiza status_kanban de forma padronizada + evento status_change.
 * Use isso no drag e no "Aplicar status sugerido".
 */
function update_kanban_status(
    int $leadId,
    string $newStatus,
    string $source = 'kanban',
    ?string $adminUser = null,
    ?string $ip = null
): void {
    $pdo = lead_pdo();

    $newStatus = normalize_kanban_status($newStatus);
    if ($leadId <= 0) throw new RuntimeException('Lead inválido');

    // pega status atual
    $st = $pdo->prepare("SELECT status_kanban FROM leads WHERE id = :id LIMIT 1");
    $st->execute([':id' => $leadId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) throw new RuntimeException('Lead não encontrado');

    $old = normalize_kanban_status($row['status_kanban'] ?? null);
    if ($old === $newStatus) return;

    $up = $pdo->prepare("UPDATE leads SET status_kanban = :st WHERE id = :id LIMIT 1");
    $up->execute([':st' => $newStatus, ':id' => $leadId]);

    lead_event($leadId, 'status_change', [
        'source' => $source,
        'old_status' => $old,
        'new_status' => $newStatus,
        'admin_user' => $adminUser,
        'ip' => $ip,
    ]);
}

/**
 * ======= PASSO 10 — Qualificação / Regras de negócio =======
 */

/**
 * Tenta decodificar um JSON (provas/flags). Retorna array [] se inválido.
 */
function json_arr($maybeJson): array {
    if ($maybeJson === null) return [];
    if (is_array($maybeJson)) return $maybeJson;
    $s = trim((string)$maybeJson);
    if ($s === '') return [];
    $j = json_decode($s, true);
    return is_array($j) ? $j : [];
}

/**
 * Calcula score heurístico a partir dos dados do lead (array vindo do DB).
 * Retorna: ['score'=>int,'nivel'=>string,'breakdown'=>array]
 */
function compute_score(array $lead): array
{
    $score = 0;
    $bd = [];

    // 1) Situação (peso jurídico)
    $sit = strtolower((string)($lead['situacao'] ?? ''));
    if ($sit === 'esbulho') { $score += 35; $bd['situacao'] = 35; }
    elseif ($sit === 'turbacao') { $score += 25; $bd['situacao'] = 25; }
    elseif ($sit === 'ameaca') { $score += 15; $bd['situacao'] = 15; }
    else { $score += 8; $bd['situacao'] = 8; }

    // 2) Risco imediato (sim = acelera)
    $risco = strtolower((string)($lead['risco_imediato_raw'] ?? ''));
    if ($risco === 'sim') { $score += 30; $bd['risco_imediato'] = 30; }
    else { $bd['risco_imediato'] = 0; }

    // 3) Urgência declarada
    $urg = strtolower((string)($lead['urgencia_raw'] ?? ''));
    if ($urg === 'alta') { $score += 20; $bd['urgencia'] = 20; }
    elseif ($urg === 'media') { $score += 12; $bd['urgencia'] = 12; }
    elseif ($urg === 'baixa') { $score += 5; $bd['urgencia'] = 5; }
    else { $bd['urgencia'] = 0; }

    // 4) Força (força_nova = melhor)
    $forca = strtolower((string)($lead['status_forca'] ?? ''));
    if ($forca === 'forca_nova') { $score += 20; $bd['forca'] = 20; }
    elseif ($forca === 'forca_velha') { $score += 8; $bd['forca'] = 8; }
    else { $bd['forca'] = 0; }

    // 5) Dias desde o fato (quanto mais recente, maior)
    $dias = safe_int($lead['dias_desde_fato'] ?? 9999, 9999);
    if ($dias <= 7) { $score += 20; $bd['dias'] = 20; }
    elseif ($dias <= 30) { $score += 15; $bd['dias'] = 15; }
    elseif ($dias <= 90) { $score += 10; $bd['dias'] = 10; }
    elseif ($dias <= 180) { $score += 5; $bd['dias'] = 5; }
    else { $bd['dias'] = 0; }

    // 6) Provas (provas_json)
    $provas = json_arr($lead['provas_json'] ?? null);
    $pontosProvas = 0;
    if (!empty($provas)) {
        $pontosProvas += 10; // ter alguma prova já ajuda
        $set = array_map(fn($x)=>strtolower(trim((string)$x)), $provas);

        // pesos extras por prova forte
        if (in_array('boletim_ocorrencia', $set, true) || in_array('bo', $set, true)) $pontosProvas += 10;
        if (in_array('fotos', $set, true)) $pontosProvas += 6;
        if (in_array('videos', $set, true) || in_array('vídeos', $set, true)) $pontosProvas += 8;
        if (in_array('testemunhas', $set, true)) $pontosProvas += 6;
        if (in_array('documentos', $set, true)) $pontosProvas += 8;
    }
    $score += $pontosProvas;
    $bd['provas'] = $pontosProvas;

    // 7) Relato (quanto mais completo, melhor triagem)
    $relato = trim((string)($lead['relato'] ?? ''));
    $len = mb_strlen($relato);
    $pRel = 0;
    if ($len >= 200) $pRel = 8;
    elseif ($len >= 80) $pRel = 5;
    elseif ($len >= 20) $pRel = 2;
    $score += $pRel;
    $bd['relato'] = $pRel;

    // clamp 0..100
    if ($score < 0) $score = 0;
    if ($score > 100) $score = 100;

    // Nível
    if ($score >= 85) $nivel = 'critico';
    elseif ($score >= 65) $nivel = 'alto';
    elseif ($score >= 35) $nivel = 'medio';
    else $nivel = 'baixo';

    return [
        'score' => $score,
        'nivel' => $nivel,
        'breakdown' => $bd,
    ];
}

/**
 * Sugere status Kanban com base no score (não aplica automaticamente).
 * Ideia: "o próximo passo operacional".
 */
function suggest_status_by_score(int $score): string
{
    if ($score >= 85) return 'peticionamento_urgente';
    if ($score >= 65) return 'analise_provas';
    if ($score >= 35) return 'triagem_critica';
    return 'pos_crise';
}

/**
 * Executa qualificação heurística e registra evento "qualification".
 * Se $applySuggestedStatus=true, aplica status sugerido (via update_kanban_status).
 * Retorna: ['score','nivel','suggested_status','breakdown','rules_version']
 */
function qualify_lead(
    int $leadId,
    bool $applySuggestedStatus = false,
    ?string $adminUser = null,
    ?string $ip = null
): array {
    $lead = get_lead($leadId);
    if (!$lead) {
        throw new RuntimeException('Lead não encontrado para qualificação');
    }

    $calc = compute_score($lead);
    $suggested = suggest_status_by_score((int)$calc['score']);

    $payload = [
        'source' => 'heuristica',
        'rules_version' => 'v1',
        'score' => (int)$calc['score'],
        'nivel' => (string)$calc['nivel'],
        'suggested_status' => $suggested,
        'breakdown' => $calc['breakdown'],
        'admin_user' => $adminUser,
        'ip' => $ip,
    ];

    lead_event($leadId, 'qualification', $payload);

    if ($applySuggestedStatus) {
        update_kanban_status($leadId, $suggested, 'qualification_apply', $adminUser, $ip);

        // Gatilho de automação: após qualificação efetiva, gera parecer da IA.
        try {
            generateAiLegalAnalysis($leadId);
        } catch (Throwable $e) {
            if (function_exists('app_log')) {
                app_log('AI ANALYSIS ERROR (qualify_lead): ' . $e->getMessage());
            }
        }
    }

    return [
        'score' => (int)$calc['score'],
        'nivel' => (string)$calc['nivel'],
        'suggested_status' => $suggested,
        'breakdown' => $calc['breakdown'],
        'rules_version' => 'v1',
    ];
}

/**
 * Busca última qualificação registrada (para exibir no modal)
 */
function get_last_qualification(int $leadId): ?array
{
    $pdo = lead_pdo();
    if ($leadId <= 0) return null;

    $st = $pdo->prepare("
        SELECT id, payload_json, created_at
        FROM lead_events
        WHERE lead_id = :lead_id AND event_type = 'qualification'
        ORDER BY id DESC
        LIMIT 1
    ");
    $st->execute([':lead_id' => $leadId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;

    $payload = json_decode((string)($row['payload_json'] ?? ''), true);
    if (!is_array($payload)) $payload = null;

    return [
        'event_id' => safe_int($row['id'] ?? 0, 0),
        'created_at' => (string)($row['created_at'] ?? ''),
        'payload' => $payload,
    ];
}

/**
 * ======= APIs do service =======
 */

/**
 * Lista leads (para o Kanban)
 */
function list_leads(int $limit = 300): array {
    $pdo = lead_pdo();
    if ($limit <= 0) $limit = 300;
    if ($limit > 1000) $limit = 1000;

    $sql = "
        SELECT
            id,
            nome,
            email,
            telefone,
            tipo_imovel,
            cidade_uf,
            situacao,
            data_fato,
            dias_desde_fato,
            status_forca,
            urgencia_raw,
            risco_imediato_raw,
            status_kanban,
            created_at
        FROM leads
        ORDER BY id DESC
        LIMIT :lim
    ";
    $st = $pdo->prepare($sql);
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();

    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($rows as &$r) {
        $r['status_kanban'] = normalize_kanban_status($r['status_kanban'] ?? null);

        $dataFato = $r['data_fato'] ?? null;
        if ($dataFato) {
            $time = compute_time((string)$dataFato);
            if ($time['dias'] !== null) $r['dias_desde_fato'] = (int)$time['dias'];
            if ($time['forca'] !== null) $r['status_forca'] = (string)$time['forca'];
        }
    }
    unset($r);

    return $rows;
}

/**
 * Busca lead completo por ID (para modal)
 */
function get_lead(int $id): ?array {
    $pdo = lead_pdo();
    if ($id <= 0) return null;

    $st = $pdo->prepare("
        SELECT
            id,
            nome,
            email,
            telefone,
            tipo_imovel,
            cidade_uf,
            endereco_texto,
            latitude_longitude,
            perfil_solicitante,
            situacao,
            data_fato,
            dias_desde_fato,
            status_forca,
            provas_json,
            pode_enviar_docs,
            risco_flags_json,
            urgencia_raw,
            risco_imediato_raw,
            melhor_horario,
            relato,
            car_numero,
            ccir_numero,
            itr_info,
            status_kanban,
            origem,
            public_token,
            created_at
        FROM leads
        WHERE id = :id
        LIMIT 1
    ");
    $st->execute([':id' => $id]);

    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) return null;

    $token = trim((string)($row['public_token'] ?? ''));
    if ($token === '') {
        $token = getOrCreateClientToken((int)$row['id']);
    }
    $row['public_token'] = $token;

    $row['status_kanban'] = normalize_kanban_status($row['status_kanban'] ?? null);

    if (!empty($row['data_fato'])) {
        $time = compute_time((string)$row['data_fato']);
        if ($time['dias'] !== null) $row['dias_desde_fato'] = (int)$time['dias'];
        if ($time['forca'] !== null) $row['status_forca'] = (string)$time['forca'];
    }

    // última qualificação
    $row['qualification_last'] = get_last_qualification((int)$row['id']);

    return $row;
}

/**
 * Cria lead no banco e registra evento lead_created.
 * Retorna: ['lead_id' => int, 'public_token' => string]
 */
function create_lead(array $payload): array {
    $pdo = lead_pdo();

    $nome = norm($payload['nome'] ?? null);
    $telefone_raw = norm($payload['telefone'] ?? null);
    $telefone = phone_digits($telefone_raw);

    $tipo_imovel = pick_enum($payload['tipo_imovel'] ?? null, ['urbano','rural'], null);
    $situacao = pick_enum($payload['situacao'] ?? null, [
        'esbulho','turbacao','ameaca','conflito_familiar','limites_vizinho','outro'
    ], null);

    if (!$nome || !$telefone || !$tipo_imovel || !$situacao) {
        json_response(false, [], 'Campos obrigatórios ausentes (nome, telefone, tipo_imovel, situacao).', 422);
    }

    $email = norm($payload['email'] ?? null);
    $cidade_uf = norm($payload['cidade_uf'] ?? null);
    $endereco_texto = norm($payload['endereco_texto'] ?? null);
    $latitude_longitude = norm($payload['latitude_longitude'] ?? null);

    $perfil_solicitante = pick_enum($payload['perfil_solicitante'] ?? null, [
        'possuidor','proprietario','herdeiro','inquilino','outro'
    ], null);

    $data_fato = parse_date($payload['data_fato'] ?? null);
    $time = compute_time($data_fato);

    $provas_json = $payload['provas'] ?? null;           // array esperado
    $risco_flags = $payload['risco_flags'] ?? null;      // array esperado

    $pode_enviar_docs = pick_enum($payload['pode_enviar_docs'] ?? null, ['sim','nao','depois'], null);
    $urgencia_raw = pick_enum($payload['urgencia_raw'] ?? null, ['baixa','media','alta'], null);
    $risco_imediato_raw = pick_enum($payload['risco_imediato_raw'] ?? null, ['sim','nao'], null);

    $melhor_horario = norm($payload['melhor_horario'] ?? null);
    $relato = norm($payload['relato'] ?? null);

    $car_numero = norm($payload['car_numero'] ?? null);
    $ccir_numero = norm($payload['ccir_numero'] ?? null);
    $itr_info = norm($payload['itr_info'] ?? null);

    $status_kanban = initial_status();

    $status_forca = $time['forca'];
    $dias_desde_fato = $time['dias'];

    $provas_json_db = is_array($provas_json) ? json_encode($provas_json, JSON_UNESCAPED_UNICODE) : null;
    $risco_flags_db = is_array($risco_flags) ? json_encode($risco_flags, JSON_UNESCAPED_UNICODE) : null;

    $sql = "INSERT INTO leads (
        nome, email, telefone,
        tipo_imovel, cidade_uf, endereco_texto, latitude_longitude,
        perfil_solicitante, situacao,
        data_fato, dias_desde_fato, status_forca,
        provas_json, pode_enviar_docs, risco_flags_json,
        urgencia_raw, risco_imediato_raw, melhor_horario, relato,
        car_numero, ccir_numero, itr_info,
        status_kanban, origem
    ) VALUES (
        :nome, :email, :telefone,
        :tipo_imovel, :cidade_uf, :endereco_texto, :latitude_longitude,
        :perfil_solicitante, :situacao,
        :data_fato, :dias_desde_fato, :status_forca,
        :provas_json, :pode_enviar_docs, :risco_flags_json,
        :urgencia_raw, :risco_imediato_raw, :melhor_horario, :relato,
        :car_numero, :ccir_numero, :itr_info,
        :status_kanban, :origem
    )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':nome' => $nome,
        ':email' => $email,
        ':telefone' => $telefone,
        ':tipo_imovel' => $tipo_imovel,
        ':cidade_uf' => $cidade_uf,
        ':endereco_texto' => $endereco_texto,
        ':latitude_longitude' => $latitude_longitude,
        ':perfil_solicitante' => $perfil_solicitante,
        ':situacao' => $situacao,
        ':data_fato' => $data_fato,
        ':dias_desde_fato' => $dias_desde_fato,
        ':status_forca' => $status_forca,
        ':provas_json' => $provas_json_db,
        ':pode_enviar_docs' => $pode_enviar_docs,
        ':risco_flags_json' => $risco_flags_db,
        ':urgencia_raw' => $urgencia_raw,
        ':risco_imediato_raw' => $risco_imediato_raw,
        ':melhor_horario' => $melhor_horario,
        ':relato' => $relato,
        ':car_numero' => $car_numero,
        ':ccir_numero' => $ccir_numero,
        ':itr_info' => $itr_info,
        ':status_kanban' => $status_kanban,
        ':origem' => 'quiz',
    ]);

    $leadId = (int)$pdo->lastInsertId();
    $publicToken = getOrCreateClientToken($leadId);

    // Evento lead_created
    lead_event($leadId, 'lead_created', [
        'source' => 'quiz',
        'status_forca' => $status_forca,
        'dias_desde_fato' => $dias_desde_fato,
    ]);

    // Qualificação automática (registra, não move)
    try {
        qualify_lead($leadId, false, null, null);
    } catch (Throwable $e) {
        if (function_exists('app_log')) app_log('QUALIFY ERROR (create_lead): ' . $e->getMessage());
    }

    if (function_exists('app_log')) {
        app_log("Lead criado ID={$leadId} tel={$telefone} forca={$status_forca} dias={$dias_desde_fato}");
    }

    return [
        'lead_id' => $leadId,
        'public_token' => $publicToken,
    ];
}

/**
 * Registra um evento rico na timeline do lead.
 */
function createLeadEvent(
    int $leadId,
    string $type,
    string $title,
    array $payload,
    string $severity = 'info',
    $createdBy = 'system',
    ?string $visibility = null
): bool {
    if ($visibility === null) {
        $publicTypes = ['ia_parecer_created', 'lawyer_decision_created', 'status_changed', 'checklist_completed'];
        $visibility = in_array($type, $publicTypes, true) ? 'client' : 'internal';
    }

    $pdo = lead_pdo();
    $sql = "
        INSERT INTO lead_events (lead_id, event_type, title, payload_json, severity, visibility, created_by, created_at)
        VALUES (:lid, :type, :title, :payload, :sev, :vis, :by, NOW())
    ";

    $st = $pdo->prepare($sql);
    return $st->execute([
        ':lid' => $leadId,
        ':type' => $type,
        ':title' => $title,
        ':payload' => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ':sev' => $severity,
        ':vis' => $visibility,
        ':by' => $createdBy,
    ]);
}

/**
 * Salva progresso do checklist e dispara reanalise automatica (deduplicada por hash).
 */
function save_checklist_progress(
    int $leadId,
    array $payload,
    ?string $adminUser = null,
    ?string $ip = null
): array {
    $pdo = lead_pdo();
    if ($leadId <= 0) {
        throw new InvalidArgumentException('Lead invalido');
    }

    $set = [];
    $bind = [':id' => $leadId];
    $changes = [];

    if (array_key_exists('relato', $payload)) {
        $relato = norm((string)($payload['relato'] ?? ''));
        $set[] = 'relato = :relato';
        $bind[':relato'] = $relato;
        $changes['relato'] = $relato;
    }

    if (array_key_exists('cidade_uf', $payload)) {
        $cidade = norm((string)($payload['cidade_uf'] ?? ''));
        $set[] = 'cidade_uf = :cidade_uf';
        $bind[':cidade_uf'] = $cidade;
        $changes['cidade_uf'] = $cidade;
    }

    if (array_key_exists('data_fato', $payload)) {
        $dataFato = parse_date((string)($payload['data_fato'] ?? ''));
        $set[] = 'data_fato = :data_fato';
        $bind[':data_fato'] = $dataFato;
        $changes['data_fato'] = $dataFato;

        $time = compute_time($dataFato);
        $set[] = 'dias_desde_fato = :dias_desde_fato';
        $bind[':dias_desde_fato'] = $time['dias'];
        $set[] = 'status_forca = :status_forca';
        $bind[':status_forca'] = $time['forca'];
    }

    if (array_key_exists('provas', $payload) && is_array($payload['provas'])) {
        $provasJson = json_encode($payload['provas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($provasJson === false) {
            $provasJson = '[]';
        }
        $set[] = 'provas_json = :provas_json';
        $bind[':provas_json'] = $provasJson;
        $changes['provas'] = $payload['provas'];
    }

    if (array_key_exists('risco_flags', $payload) && is_array($payload['risco_flags'])) {
        $flagsJson = json_encode($payload['risco_flags'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($flagsJson === false) {
            $flagsJson = '[]';
        }
        $set[] = 'risco_flags_json = :risco_flags_json';
        $bind[':risco_flags_json'] = $flagsJson;
        $changes['risco_flags'] = $payload['risco_flags'];
    }

    $hasChecklistProvasCol = function_exists('ai_safe_column_exists')
        ? ai_safe_column_exists('leads', 'checklist_provas_json')
        : false;
    if ($hasChecklistProvasCol && array_key_exists('checklist_provas', $payload) && is_array($payload['checklist_provas'])) {
        $cpJson = json_encode($payload['checklist_provas'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($cpJson === false) {
            $cpJson = '[]';
        }
        $set[] = 'checklist_provas_json = :checklist_provas_json';
        $bind[':checklist_provas_json'] = $cpJson;
        $changes['checklist_provas'] = $payload['checklist_provas'];
    }

    $hasChecklistLiminarCol = function_exists('ai_safe_column_exists')
        ? ai_safe_column_exists('leads', 'checklist_liminar_json')
        : false;
    if ($hasChecklistLiminarCol && array_key_exists('checklist_liminar', $payload) && is_array($payload['checklist_liminar'])) {
        $clJson = json_encode($payload['checklist_liminar'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($clJson === false) {
            $clJson = '[]';
        }
        $set[] = 'checklist_liminar_json = :checklist_liminar_json';
        $bind[':checklist_liminar_json'] = $clJson;
        $changes['checklist_liminar'] = $payload['checklist_liminar'];
    }

    if (!$set) {
        return [
            'updated' => false,
            'analysis' => null,
            'reason' => 'no_changes',
        ];
    }

    $sql = 'UPDATE leads SET ' . implode(', ', $set) . ' WHERE id = :id LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($bind);

    createLeadEvent(
        $leadId,
        'checklist_progress_saved',
        'Checklist atualizado',
        [
            'source' => 'checklist',
            'changes' => $changes,
            'admin_user' => $adminUser,
            'ip' => $ip,
        ],
        'info',
        $adminUser ?? 'system'
    );

    $analysis = null;
    try {
        $analysis = generateAiLegalAnalysis($leadId);
    } catch (Throwable $e) {
        if (function_exists('app_log')) {
            app_log('AI ANALYSIS ERROR (save_checklist_progress): ' . $e->getMessage());
        }
    }

    return [
        'updated' => true,
        'analysis' => $analysis,
    ];
}

/**
 * Retorna os itens marcados do checklist para um lead.
 */
function get_lead_checklist_items(int $leadId, string $scope = 'provas'): array
{
    $pdo = lead_pdo();
    if ($leadId <= 0) {
        throw new InvalidArgumentException('Lead invalido');
    }

    $scope = strtolower(trim($scope));
    if (!in_array($scope, ['provas', 'liminar'], true)) {
        $scope = 'provas';
    }

    $keys = [];

    $hasChecklistTable = function_exists('ai_safe_table_exists')
        && ai_safe_table_exists('lead_checklist')
        && function_exists('ai_safe_column_exists')
        && ai_safe_column_exists('lead_checklist', 'lead_id')
        && ai_safe_column_exists('lead_checklist', 'item_key')
        && ai_safe_column_exists('lead_checklist', 'completed');

    if ($hasChecklistTable) {
        $st = $pdo->prepare("
            SELECT item_key
            FROM lead_checklist
            WHERE lead_id = :lid
              AND completed = 1
            ORDER BY item_key ASC
        ");
        $st->execute([':lid' => $leadId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as $row) {
            $key = strtolower(trim((string)($row['item_key'] ?? '')));
            if ($key === '' || !preg_match('/^[a-z0-9_.:-]+$/', $key)) {
                continue;
            }
            $keys[] = $key;
        }

        $keys = array_values(array_unique($keys));
        sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
        return $keys;
    }

    $column = ($scope === 'liminar') ? 'checklist_liminar_json' : 'checklist_provas_json';
    $hasColumn = function_exists('ai_safe_column_exists')
        ? ai_safe_column_exists('leads', $column)
        : false;
    if (!$hasColumn) {
        return [];
    }

    $st = $pdo->prepare("
        SELECT {$column} AS checklist_json
        FROM leads
        WHERE id = :id
        LIMIT 1
    ");
    $st->execute([':id' => $leadId]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        throw new RuntimeException('Lead nao encontrado');
    }

    $decoded = json_decode((string)($row['checklist_json'] ?? ''), true);
    if (!is_array($decoded)) {
        return [];
    }

    foreach ($decoded as $k => $v) {
        if (is_int($k) || ctype_digit((string)$k)) {
            $key = strtolower(trim((string)$v));
            if ($key === '' || !preg_match('/^[a-z0-9_.:-]+$/', $key)) {
                continue;
            }
            $keys[] = $key;
            continue;
        }

        $key = strtolower(trim((string)$k));
        if ($key === '' || !preg_match('/^[a-z0-9_.:-]+$/', $key)) {
            continue;
        }
        if ((int)$v === 1 || $v === true || (string)$v === '1') {
            $keys[] = $key;
        }
    }

    $keys = array_values(array_unique($keys));
    sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
    return $keys;
}

/**
 * Atualiza um item individual do checklist e dispara reanalise da IA.
 * Persistencia preferencial: tabela lead_checklist (quando existir).
 * Fallback: checklist_provas_json / checklist_liminar_json em leads.
 */
function update_lead_checklist_item(
    int $leadId,
    string $itemKey,
    bool $completed,
    string $scope = 'provas',
    ?string $adminUser = null,
    ?string $ip = null
): array {
    $pdo = lead_pdo();
    if ($leadId <= 0) {
        throw new InvalidArgumentException('Lead invalido');
    }

    $itemKey = strtolower(trim($itemKey));
    if ($itemKey === '') {
        throw new InvalidArgumentException('item_key e obrigatorio');
    }
    if (!preg_match('/^[a-z0-9_.:-]+$/', $itemKey)) {
        throw new InvalidArgumentException('item_key invalido');
    }

    $scope = strtolower(trim($scope));
    if (!in_array($scope, ['provas', 'liminar'], true)) {
        $scope = 'provas';
    }
    $completedInt = $completed ? 1 : 0;

    $hasChecklistTable = function_exists('ai_safe_table_exists')
        && ai_safe_table_exists('lead_checklist')
        && function_exists('ai_safe_column_exists')
        && ai_safe_column_exists('lead_checklist', 'lead_id')
        && ai_safe_column_exists('lead_checklist', 'item_key')
        && ai_safe_column_exists('lead_checklist', 'completed');

    if ($hasChecklistTable) {
        $stSel = $pdo->prepare("
            SELECT completed
            FROM lead_checklist
            WHERE lead_id = :lid AND item_key = :k
            LIMIT 1
        ");
        $stSel->execute([
            ':lid' => $leadId,
            ':k' => $itemKey,
        ]);
        $row = $stSel->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $old = ((int)($row['completed'] ?? 0) === 1) ? 1 : 0;
            if ($old === $completedInt) {
                return [
                    'updated' => false,
                    'reason' => 'no_change',
                    'stored_in' => 'lead_checklist',
                ];
            }

            $stUpd = $pdo->prepare("
                UPDATE lead_checklist
                SET completed = :c
                WHERE lead_id = :lid AND item_key = :k
                LIMIT 1
            ");
            $stUpd->execute([
                ':c' => $completedInt,
                ':lid' => $leadId,
                ':k' => $itemKey,
            ]);
        } else {
            $stIns = $pdo->prepare("
                INSERT INTO lead_checklist (lead_id, item_key, completed)
                VALUES (:lid, :k, :c)
            ");
            $stIns->execute([
                ':lid' => $leadId,
                ':k' => $itemKey,
                ':c' => $completedInt,
            ]);
        }

        createLeadEvent(
            $leadId,
            'checklist_item_updated',
            'Checklist: item atualizado',
            [
                'source' => 'lead_checklist',
                'scope' => $scope,
                'item_key' => $itemKey,
                'completed' => $completedInt,
                'admin_user' => $adminUser,
                'ip' => $ip,
            ],
            'info',
            $adminUser ?? 'system'
        );

        $analysis = null;
        try {
            $analysis = generateAiLegalAnalysis($leadId);
        } catch (Throwable $e) {
            if (function_exists('app_log')) {
                app_log('AI ANALYSIS ERROR (update_lead_checklist_item): ' . $e->getMessage());
            }
        }

        return [
            'updated' => true,
            'stored_in' => 'lead_checklist',
            'analysis' => $analysis,
        ];
    }

    // Fallback sem tabela lead_checklist: persiste no JSON da tabela leads.
    $lead = get_lead($leadId);
    if (!$lead) {
        throw new RuntimeException('Lead nao encontrado');
    }

    $target = ($scope === 'liminar') ? 'checklist_liminar' : 'checklist_provas';
    $targetCol = $target . '_json';

    $hasTargetCol = function_exists('ai_safe_column_exists')
        ? ai_safe_column_exists('leads', $targetCol)
        : false;
    if (!$hasTargetCol) {
        throw new RuntimeException('Schema sem suporte para checklist (sem tabela lead_checklist e sem coluna JSON).');
    }

    $current = json_arr($lead[$targetCol] ?? null);
    $current = array_values(array_unique(array_map(
        static fn($x) => strtolower(trim((string)$x)),
        is_array($current) ? $current : []
    )));

    $already = in_array($itemKey, $current, true);
    if ($completed && !$already) {
        $current[] = $itemKey;
    }
    if (!$completed && $already) {
        $current = array_values(array_filter($current, static fn($x) => $x !== $itemKey));
    }
    $current = array_values(array_unique($current));
    sort($current, SORT_NATURAL | SORT_FLAG_CASE);

    if (($completed && $already) || (!$completed && !$already)) {
        return [
            'updated' => false,
            'reason' => 'no_change',
            'stored_in' => 'leads.' . $targetCol,
        ];
    }

    $out = save_checklist_progress(
        $leadId,
        [$target => $current],
        $adminUser,
        $ip
    );

    return [
        'updated' => (bool)($out['updated'] ?? true),
        'stored_in' => 'leads.' . $targetCol,
        'analysis' => $out['analysis'] ?? null,
    ];
}
