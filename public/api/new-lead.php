<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';
require_once dirname(__DIR__, 2) . '/includes/lead_service.php';

// Rate limit por IP (anti-spam)
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
if (!rate_limit("new_lead:$ip", 10, 60)) {
    json_response(false, [], 'Muitas tentativas. Tente novamente em instantes.', 429);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(false, [], 'Method not allowed', 405);
}

// --- Lê JSON de forma robusta ---
$raw = file_get_contents('php://input');
$contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';

$data = null;

// tenta JSON primeiro se parecer JSON ou se content-type indicar JSON
$looksJson = str_starts_with(ltrim($raw), '{') || str_starts_with(ltrim($raw), '[');
if ($looksJson || stripos($contentType, 'application/json') !== false) {
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        app_log('new-lead: JSON inválido. content-type=' . $contentType . ' raw=' . substr($raw, 0, 200));
        json_response(false, [], 'JSON inválido ou malformado. Verifique o Body (raw JSON) e o Content-Type.', 400);
    }
}

// fallback para form
if (!is_array($data)) {
    $data = $_POST ?? [];
}

// Segurança extra
if (!is_array($data) || count($data) === 0) {
    app_log('new-lead: payload vazio. content-type=' . $contentType . ' raw=' . substr($raw, 0, 200));
    json_response(false, [], 'Payload vazio. Envie JSON no Body (raw) com Content-Type application/json.', 400);
}

$result = create_lead($data);

json_response(true, [
    'lead_id' => $result['lead_id'],
    'public_token' => $result['public_token'] ?? null,
]);
