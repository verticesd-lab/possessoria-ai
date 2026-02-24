<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/lead_service.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(false, [], 'Method not allowed', 405);
}

try {
    $leads = list_leads(300);
    json_response(true, ['leads' => $leads]);
} catch (Throwable $e) {
    if (function_exists('app_log')) app_log('API leads ERROR: ' . $e->getMessage());
    json_response(false, [], 'Erro interno ao carregar leads', 500);
}
