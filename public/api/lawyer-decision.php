<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/db.php';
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
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    json_response(false, [], 'JSON inválido', 422);
}

$leadId = (int)($data['lead_id'] ?? 0);
$decisao = trim((string)($data['decisao'] ?? ''));
$justificativa = trim((string)($data['justificativa'] ?? ''));

if ($leadId <= 0 || $decisao === '') {
    json_response(false, [], 'Dados insuficientes', 422);
}

try {
    $advogadoNome = (string)(
        $_SESSION['admin_name']
        ?? $_SESSION['admin_user']
        ?? $_SESSION['admin_email']
        ?? 'Advogado'
    );

    $payload = [
        'decisao' => $decisao,
        'fundamentacao' => $justificativa,
        'data_decisao' => date('Y-m-d H:i:s'),
        'advogado' => $advogadoNome,
    ];

    $createdBy = $_SESSION['admin_id'] ?? $_SESSION['admin_user'] ?? 'lawyer';

    createLeadEvent(
        $leadId,
        'lawyer_decision_created',
        "Decisão Jurídica: {$decisao}",
        $payload,
        'critical',
        $createdBy
    );

    // updateLeadStatus($leadId, 'em_andamento');

    json_response(true, ['message' => 'Decisão registrada com sucesso!']);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API lawyer-decision ERROR: ' . $e->getMessage());
    }
    json_response(false, [], $e->getMessage(), 500);
}

