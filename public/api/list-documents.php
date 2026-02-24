<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/document_service.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(false, [], 'Nao autorizado', 401);
}

$leadId = (int)($_GET['lead_id'] ?? 0);
if ($leadId <= 0) {
    json_response(false, [], 'lead_id invalido', 422);
}

try {
    json_response(true, [
        'documents' => listLeadDocuments($leadId),
    ]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API list-documents ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao listar documentos', 500);
}
