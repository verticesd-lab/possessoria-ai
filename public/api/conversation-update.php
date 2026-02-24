<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
  json_response(false, [], 'Não autorizado', 401);
}

// CSRF (usa o mesmo padrão das outras APIs)
$csrf = (string)($_SESSION['csrf'] ?? '');
$csrfHeader = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($csrf === '' || $csrfHeader === '' || !hash_equals($csrf, $csrfHeader)) {
  json_response(false, [], 'CSRF inválido', 403);
}

// tenta obter usuário do admin (se existir). Se não existir, usa "admin".
$adminUser = (string)($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? 'admin');

function pdo(): PDO {
  $db = db();
  if (!$db instanceof PDO) throw new RuntimeException('db() não retornou PDO');
  return $db;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) $data = $_POST;

$conversationId = (int)($data['conversation_id'] ?? 0);
$action = (string)($data['action'] ?? '');

if ($conversationId <= 0) {
  json_response(false, [], 'conversation_id inválido', 422);
}

$allowedActions = ['assign_me', 'unassign', 'close', 'reopen'];
if (!in_array($action, $allowedActions, true)) {
  json_response(false, [], 'action inválida', 422);
}

try {
  $pdo = pdo();

  // valida conversa
  $st = $pdo->prepare("SELECT id, status, assigned_to FROM conversations WHERE id = :id LIMIT 1");
  $st->execute([':id' => $conversationId]);
  $conv = $st->fetch(PDO::FETCH_ASSOC);

  if (!$conv) {
    json_response(false, [], 'Conversa não encontrada', 404);
  }

  $oldStatus = (string)($conv['status'] ?? 'open');
  $oldAssigned = $conv['assigned_to'] ?? null;

  $newStatus = $oldStatus;
  $newAssigned = $oldAssigned;

  if ($action === 'assign_me') {
    $newAssigned = $adminUser;
  } elseif ($action === 'unassign') {
    $newAssigned = null;
  } elseif ($action === 'close') {
    $newStatus = 'closed';
  } elseif ($action === 'reopen') {
    $newStatus = 'open';
  }

  // aplica update
  $up = $pdo->prepare("
    UPDATE conversations
    SET status = :st, assigned_to = :as
    WHERE id = :id
    LIMIT 1
  ");
  $up->execute([
    ':st' => $newStatus,
    ':as' => $newAssigned,
    ':id' => $conversationId,
  ]);

  // retorna atualizado
  $st2 = $pdo->prepare("SELECT id, status, assigned_to FROM conversations WHERE id = :id LIMIT 1");
  $st2->execute([':id' => $conversationId]);
  $updated = $st2->fetch(PDO::FETCH_ASSOC) ?: [];

  json_response(true, [
    'conversation' => $updated,
    'changed' => [
      'old_status' => $oldStatus,
      'new_status' => $updated['status'] ?? $newStatus,
      'old_assigned_to' => $oldAssigned,
      'new_assigned_to' => $updated['assigned_to'] ?? $newAssigned,
    ]
  ]);

} catch (Throwable $e) {
  if (function_exists('app_log')) app_log('API conversation-update ERROR: ' . $e->getMessage());
  json_response(false, [], 'Erro interno ao atualizar conversa', 500);
}
