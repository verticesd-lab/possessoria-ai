<?php
declare(strict_types=1);

/**
 * API: Ações rápidas no Inbox
 * POST /api/conversation-actions.php
 * Body JSON:
 *  - action: assign_me | resolve | pos_crise
 *  - conversation_id: int
 *  - lead_id: int
 *
 * Regras:
 * - assign_me: atribui a conversa ao admin logado
 * - resolve: fecha conversa (status=closed)
 * - pos_crise: move lead para pos_crise e fecha conversa
 */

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

// CSRF (simples e direto)
$csrfHeader = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrfSess   = (string)($_SESSION['csrf'] ?? '');
if ($csrfSess === '' || $csrfHeader === '' || !hash_equals($csrfSess, $csrfHeader)) {
  json_response(false, [], 'CSRF inválido', 403);
}

function pdo(): PDO {
  $db = db();
  if (!$db instanceof PDO) throw new RuntimeException('db() não retornou PDO');
  return $db;
}

function intv($v): int {
  if (is_int($v)) return $v;
  if (is_string($v) && ctype_digit($v)) return (int)$v;
  if (is_numeric($v)) return (int)$v;
  return 0;
}

try {
  $raw = file_get_contents('php://input');
  $payload = json_decode($raw ?: '', true);
  if (!is_array($payload)) $payload = [];

  $action = (string)($payload['action'] ?? '');
  $conversationId = intv($payload['conversation_id'] ?? 0);
  $leadId = intv($payload['lead_id'] ?? 0);

  if ($action === '' || !in_array($action, ['assign_me','resolve','pos_crise'], true)) {
    json_response(false, [], 'Ação inválida', 422);
  }
  if ($conversationId <= 0 || $leadId <= 0) {
    json_response(false, [], 'conversation_id e lead_id são obrigatórios', 422);
  }

  $pdo = pdo();
  $pdo->beginTransaction();

  // Garante que conversa existe e pertence ao lead informado
  $stChk = $pdo->prepare("
    SELECT c.id, c.lead_id, c.status, c.assigned_to
    FROM conversations c
    WHERE c.id = :cid
    LIMIT 1
  ");
  $stChk->bindValue(':cid', $conversationId, PDO::PARAM_INT);
  $stChk->execute();
  $conv = $stChk->fetch(PDO::FETCH_ASSOC);

  if (!$conv) {
    $pdo->rollBack();
    json_response(false, [], 'Conversa não encontrada', 404);
  }
  if ((int)$conv['lead_id'] !== $leadId) {
    $pdo->rollBack();
    json_response(false, [], 'Conversa não pertence ao lead informado', 422);
  }

  // Identidade do "admin" (mínimo viável)
  // Se você já tiver admin_id na sessão, usamos. Se não, usamos um string fixo.
  $adminKey = '';
  if (!empty($_SESSION['admin_id'])) $adminKey = (string)$_SESSION['admin_id'];
  elseif (!empty($_SESSION['admin_email'])) $adminKey = (string)$_SESSION['admin_email'];
  elseif (!empty($_SESSION['admin_user'])) $adminKey = (string)$_SESSION['admin_user'];
  else $adminKey = 'admin';

  if ($action === 'assign_me') {
    $st = $pdo->prepare("
      UPDATE conversations
      SET assigned_to = :me
      WHERE id = :cid
      LIMIT 1
    ");
    $st->bindValue(':me', $adminKey, PDO::PARAM_STR);
    $st->bindValue(':cid', $conversationId, PDO::PARAM_INT);
    $st->execute();
  }

  if ($action === 'resolve') {
    $st = $pdo->prepare("
      UPDATE conversations
      SET status = 'closed'
      WHERE id = :cid
      LIMIT 1
    ");
    $st->bindValue(':cid', $conversationId, PDO::PARAM_INT);
    $st->execute();
  }

  if ($action === 'pos_crise') {
    // move lead pro kanban pos_crise
    $stL = $pdo->prepare("
      UPDATE leads
      SET status_kanban = 'pos_crise'
      WHERE id = :lid
      LIMIT 1
    ");
    $stL->bindValue(':lid', $leadId, PDO::PARAM_INT);
    $stL->execute();

    // fecha conversa
    $stC = $pdo->prepare("
      UPDATE conversations
      SET status = 'closed'
      WHERE id = :cid
      LIMIT 1
    ");
    $stC->bindValue(':cid', $conversationId, PDO::PARAM_INT);
    $stC->execute();
  }

  // Retorna conversa atualizada
  $stOut = $pdo->prepare("
    SELECT
      c.id, c.lead_id, c.phone_digits, c.channel,
      c.status, c.assigned_to, c.last_message_at, c.created_at
    FROM conversations c
    WHERE c.id = :cid
    LIMIT 1
  ");
  $stOut->bindValue(':cid', $conversationId, PDO::PARAM_INT);
  $stOut->execute();
  $updated = $stOut->fetch(PDO::FETCH_ASSOC) ?: [];

  $pdo->commit();

  json_response(true, [
    'action' => $action,
    'conversation' => $updated
  ]);

} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
    $pdo->rollBack();
  }
  if (function_exists('app_log')) app_log('API conversation-actions ERROR: ' . $e->getMessage());
  json_response(false, [], 'Erro interno: ' . $e->getMessage(), 500);
}
