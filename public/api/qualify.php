<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/lead_service.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

function respond(bool $ok, array $data = [], ?string $error = null, int $httpCode = 200): void {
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
if ($leadId <= 0) {
  respond(false, [], 'Parâmetro inválido (lead_id)', 400);
}

try {
  // recalcula e grava evento qualification (force=true)
  $out = qualify_lead($leadId, true);

  // retorna algo que o kanban.js espera
  respond(true, [
    'updated' => (bool)($out['updated'] ?? false),
    'qualification_last' => $out['qualification_last'] ?? null,
  ]);

} catch (Throwable $e) {
  if (function_exists('app_log')) app_log('API qualify ERROR: ' . $e->getMessage());
  respond(false, [], 'Erro interno ao qualificar', 500);
}
