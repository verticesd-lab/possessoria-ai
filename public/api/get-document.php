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

$docId = (int)($_GET['doc_id'] ?? 0);
if ($docId <= 0) {
    json_response(false, [], 'doc_id invalido', 422);
}

try {
    $doc = getDocumentById($docId);
    if (!$doc) {
        json_response(false, [], 'Documento nao encontrado', 404);
    }

    json_response(true, ['document' => $doc]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API get-document ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao carregar documento', 500);
}
