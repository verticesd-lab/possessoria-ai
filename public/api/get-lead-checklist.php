<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/lead_service.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(false, [], 'Nao autorizado', 401);
}

$leadId = (int)($_GET['lead_id'] ?? 0);
$scope = trim((string)($_GET['scope'] ?? 'provas'));

if ($leadId <= 0) {
    json_response(false, [], 'lead_id invalido', 422);
}

try {
    $checklist = get_lead_checklist_items($leadId, $scope);
    json_response(true, [
        'lead_id' => $leadId,
        'scope' => $scope,
        'checklist' => $checklist,
    ]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API get-lead-checklist ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao carregar checklist', 500);
}
