<?php
declare(strict_types=1);

/**
 * API: Lista templates (Inbox simulado)
 * Rota: /api/templates.php
 */

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/lead_service.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
  json_response(false, [], 'Não autorizado', 401);
}

try {
  $pdo = lead_pdo();

  $st = $pdo->prepare("
    SELECT id, template_key, title, body, channel, created_at
    FROM message_templates
    ORDER BY id ASC
  ");
  $st->execute();
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  json_response(true, ['templates' => $rows], null);

} catch (Throwable $e) {
  if (function_exists('app_log')) app_log('API templates ERROR: ' . $e->getMessage());
  json_response(false, [], 'Erro interno ao listar templates', 500);
}
