<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

function respond(bool $ok, array $data = [], ?string $error = null, int $httpCode = 200): void
{
    json_response($ok, $data, $error, $httpCode);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    respond(false, [], 'Não autorizado', 401);
}

$csrfHeader = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrfSess   = (string)($_SESSION['csrf'] ?? '');
if ($csrfSess === '' || !hash_equals($csrfSess, $csrfHeader)) {
    respond(false, [], 'CSRF inválido', 403);
}

$raw  = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) {
    respond(false, [], 'JSON inválido', 400);
}

$leadId = (int)($body['lead_id'] ?? 0);
$msg    = trim((string)($body['message'] ?? ''));

if ($leadId <= 0 || $msg === '') {
    respond(false, [], 'Parâmetros inválidos (lead_id, message)', 400);
}

if (mb_strlen($msg) > 2000) {
    respond(false, [], 'Mensagem muito longa', 422);
}

try {
    $adminUser = (string)($_SESSION['admin_user'] ?? 'admin');

    $payload = [
        'source' => 'admin',
        'message' => $msg,
        'admin_user' => $adminUser,
    ];
    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($payloadJson === false) $payloadJson = '{}';

    $db = db();

    // PDO
    if ($db instanceof PDO) {
        $stmt = $db->prepare("
            INSERT INTO lead_events (lead_id, event_type, payload_json)
            VALUES (:lead_id, :event_type, :payload_json)
        ");
        $stmt->execute([
            ':lead_id' => $leadId,
            ':event_type' => 'note',
            ':payload_json' => $payloadJson,
        ]);

        respond(true, [
            'inserted' => true,
            'event_id' => (int)$db->lastInsertId(),
        ]);
    }

    // mysqli
    if ($db instanceof mysqli) {
        $stmt = $db->prepare("
            INSERT INTO lead_events (lead_id, event_type, payload_json)
            VALUES (?, ?, ?)
        ");
        if (!$stmt) throw new RuntimeException('Prepare falhou: ' . $db->error);

        $eventType = 'note';
        $stmt->bind_param('iss', $leadId, $eventType, $payloadJson);
        if (!$stmt->execute()) throw new RuntimeException('Execute falhou: ' . $stmt->error);

        $eventId = (int)$stmt->insert_id;
        $stmt->close();

        respond(true, [
            'inserted' => true,
            'event_id' => $eventId,
        ]);
    }

    throw new RuntimeException('Driver DB não suportado retornado por db().');

} catch (Throwable $e) {
    if (function_exists('app_log')) app_log('add-note ERROR: ' . $e->getMessage());
    respond(false, [], 'Erro interno', 500);
}
