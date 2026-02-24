<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/document_service.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(false, [], 'Nao autorizado', 401);
}

$csrfHeader = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrfSess = (string)($_SESSION['csrf'] ?? '');
if ($csrfSess === '' || $csrfHeader === '' || !hash_equals($csrfSess, $csrfHeader)) {
    json_response(false, [], 'CSRF invalido', 403);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    json_response(false, [], 'JSON invalido', 422);
}

$leadId = (int)($data['lead_id'] ?? 0);
$docType = trim((string)($data['type'] ?? 'peticao_inicial'));
$lawyerInstructions = trim((string)($data['lawyer_instructions'] ?? ''));

if ($leadId <= 0) {
    json_response(false, [], 'lead_id invalido', 422);
}

try {
    $docId = null;
    $html = generateLegalDraft($leadId, $docType, $lawyerInstructions, $docId);
    json_response(true, [
        'lead_id' => $leadId,
        'type' => $docType,
        'doc_id' => is_int($docId) ? $docId : null,
        'html' => $html,
    ]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API generate-document ERROR: ' . $e->getMessage());
    }
    json_response(false, [], $e->getMessage(), 500);
}
