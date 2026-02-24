<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

function respond(bool $ok, array $data = [], ?string $error = null, int $httpCode = 200): void
{
    json_response($ok, $data, $error, $httpCode);
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    respond(false, [], 'Não autorizado', 401);
}

$leadId = (int)($_GET['lead_id'] ?? 0);
$limit  = (int)($_GET['limit'] ?? 50);
if ($limit <= 0 || $limit > 200) $limit = 50;

if ($leadId <= 0) {
    respond(false, [], 'Parâmetro inválido (lead_id)', 400);
}

try {
    $db = db();

    // PDO
    if ($db instanceof PDO) {
        $stmt = $db->prepare("
            SELECT id, lead_id, event_type, payload_json, created_at
            FROM lead_events
            WHERE lead_id = :lead_id
            ORDER BY id DESC
            LIMIT :lim
        ");
        $stmt->bindValue(':lead_id', $leadId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $events = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        respond(true, ['events' => $events]);
    }

    // mysqli
    if ($db instanceof mysqli) {
        $stmt = $db->prepare("
            SELECT id, lead_id, event_type, payload_json, created_at
            FROM lead_events
            WHERE lead_id = ?
            ORDER BY id DESC
            LIMIT ?
        ");
        if (!$stmt) throw new RuntimeException('Prepare falhou: ' . $db->error);

        $stmt->bind_param('ii', $leadId, $limit);
        if (!$stmt->execute()) throw new RuntimeException('Execute falhou: ' . $stmt->error);

        $res = $stmt->get_result();
        $events = [];
        while ($row = $res->fetch_assoc()) $events[] = $row;
        $stmt->close();

        respond(true, ['events' => $events]);
    }

    throw new RuntimeException('Driver DB não suportado retornado por db().');

} catch (Throwable $e) {
    if (function_exists('app_log')) app_log('lead-events ERROR: ' . $e->getMessage());
    respond(false, [], 'Erro interno', 500);
}
