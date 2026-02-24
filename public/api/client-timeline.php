<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(false, [], 'Method not allowed', 405);
}

$token = trim((string)($_GET['token'] ?? ''));
if ($token === '' || strlen($token) < 10 || strlen($token) > 128 || !preg_match('/^[a-zA-Z0-9_-]+$/', $token)) {
    json_response(false, [], 'Token invalido', 403);
}

$limit = (int)($_GET['limit'] ?? 400);
if ($limit <= 0) {
    $limit = 400;
}
if ($limit > 1000) {
    $limit = 1000;
}

try {
    $pdo = db();

    $stLead = $pdo->prepare("
        SELECT id, nome, status_kanban
        FROM leads
        WHERE public_token = :token
        LIMIT 1
    ");
    $stLead->execute([':token' => $token]);
    $lead = $stLead->fetch(PDO::FETCH_ASSOC);

    if (!$lead) {
        json_response(false, [], 'Acesso nao encontrado', 404);
    }

    $sql = "
        SELECT
            t.kind,
            t.item_id,
            t.created_at,
            t.direction,
            t.body,
            t.event_type,
            t.payload_json AS payload
        FROM (
            SELECT
                'message' AS kind,
                m.id AS item_id,
                m.created_at,
                m.direction,
                m.body,
                NULL AS event_type,
                NULL AS payload_json
            FROM messages m
            INNER JOIN conversations c ON c.id = m.conversation_id
            WHERE c.lead_id = :lid

            UNION ALL

            SELECT
                'event' AS kind,
                e.id AS item_id,
                e.created_at,
                NULL AS direction,
                e.title AS body,
                e.event_type,
                e.payload_json
            FROM lead_events e
            WHERE e.lead_id = :lid
              AND e.visibility = 'client'
        ) t
        ORDER BY t.created_at ASC, t.item_id ASC
        LIMIT :lim
    ";

    $st = $pdo->prepare($sql);
    $st->bindValue(':lid', (int)$lead['id'], PDO::PARAM_INT);
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();
    $items = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($items as &$item) {
        if (($item['kind'] ?? '') !== 'event') {
            $item['payload'] = null;
            continue;
        }

        $raw = $item['payload'] ?? null;
        if (!is_string($raw) || trim($raw) === '') {
            $item['payload'] = null;
            continue;
        }

        $decoded = json_decode($raw, true);
        $item['payload'] = is_array($decoded) ? $decoded : null;
    }
    unset($item);

    json_response(true, [
        'lead_id' => (int)$lead['id'],
        'lead_name' => (string)($lead['nome'] ?? ''),
        'status' => (string)($lead['status_kanban'] ?? ''),
        'items' => $items,
    ]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API client-timeline ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao carregar portal', 500);
}
