<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/lead_service.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(false, [], 'Não autorizado', 401);
}

$csrfHeader = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrfSess = (string)($_SESSION['csrf'] ?? '');
if ($csrfSess === '' || $csrfHeader === '' || !hash_equals($csrfSess, $csrfHeader)) {
    json_response(false, [], 'CSRF inválido', 403);
}

$raw = file_get_contents('php://input');
$body = json_decode($raw ?: '', true);
if (!is_array($body)) {
    json_response(false, [], 'JSON inválido', 422);
}

$leadId = (int)($body['lead_id'] ?? 0);
if ($leadId <= 0) {
    json_response(false, [], 'Parâmetro inválido (lead_id)', 422);
}

try {
    $adminUser = (string)($_SESSION['admin_user'] ?? $_SESSION['admin_name'] ?? 'admin');
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

    unset($body['lead_id']);

    $out = save_checklist_progress($leadId, $body, $adminUser, $ip);

    json_response(true, [
        'lead_id' => $leadId,
        'updated' => (bool)($out['updated'] ?? false),
        'analysis' => $out['analysis'] ?? null,
        'reason' => $out['reason'] ?? null,
    ]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API checklist-progress ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao salvar checklist', 500);
}

