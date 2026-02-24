<?php
declare(strict_types=1);

/**
 * API: mensagens (listar + inserir)
 * GET  /api/messages.php?conversation_id=1&limit=250
 * POST /api/messages.php  { conversation_id, lead_id, direction, message_type, body }
 *
 * PASSO 11.5:
 * - Grava message
 * - Atualiza conversations.last_message_at
 * - Registra lead_events: event_type = channel_message
 */

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (empty($_SESSION['admin_logged_in'])) {
  json_response(false, [], 'Não autorizado', 401);
}

function pdo(): PDO {
  $db = db();
  if (!$db instanceof PDO) throw new RuntimeException('db() não retornou PDO.');
  return $db;
}

/** CSRF simples (mesmo padrão do resto do projeto) */
function require_csrf(): void {
  $hdr = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
  $sess = (string)($_SESSION['csrf'] ?? '');
  if ($hdr === '' || $sess === '' || !hash_equals($sess, $hdr)) {
    json_response(false, [], 'CSRF inválido', 403);
  }
}

/** Loga evento no lead_events */
function lead_event(int $leadId, string $eventType, array $payload): void {
  $pdo = pdo();
  $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  if ($payloadJson === false) $payloadJson = '{}';

  $st = $pdo->prepare("
    INSERT INTO lead_events (lead_id, event_type, payload_json)
    VALUES (:lead_id, :event_type, :payload_json)
  ");
  $st->execute([
    ':lead_id' => $leadId,
    ':event_type' => $eventType,
    ':payload_json' => $payloadJson,
  ]);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
  $pdo = pdo();

  // =========================
  // GET: listar mensagens
  // =========================
  if ($method === 'GET') {
    $conversationId = (int)($_GET['conversation_id'] ?? 0);
    if ($conversationId <= 0) json_response(false, [], 'conversation_id inválido', 422);

    $limit = (int)($_GET['limit'] ?? 250);
    if ($limit <= 0) $limit = 250;
    if ($limit > 500) $limit = 500;

    // valida conversa
    $chk = $pdo->prepare("SELECT id, lead_id FROM conversations WHERE id = :id LIMIT 1");
    $chk->execute([':id' => $conversationId]);
    $conv = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$conv) json_response(false, [], 'Conversa não encontrada', 404);

    $st = $pdo->prepare("
      SELECT
        id, conversation_id, lead_id, direction, message_type, body, provider, delivery_status, meta_json, created_at
      FROM messages
      WHERE conversation_id = :cid
      ORDER BY id ASC
      LIMIT :lim
    ");
    $st->bindValue(':cid', $conversationId, PDO::PARAM_INT);
    $st->bindValue(':lim', $limit, PDO::PARAM_INT);
    $st->execute();

    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    json_response(true, ['messages' => $rows]);
  }

  // =========================
  // POST: inserir mensagem
  // =========================
  if ($method === 'POST') {
    require_csrf();

    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    if (!is_array($data)) json_response(false, [], 'JSON inválido', 422);

    $conversationId = (int)($data['conversation_id'] ?? 0);
    $leadId = (int)($data['lead_id'] ?? 0);
    $direction = (string)($data['direction'] ?? '');
    $messageType = (string)($data['message_type'] ?? 'text');
    $body = trim((string)($data['body'] ?? ''));

    if ($conversationId <= 0) json_response(false, [], 'conversation_id inválido', 422);
    if ($leadId <= 0) json_response(false, [], 'lead_id inválido', 422);
    if (!in_array($direction, ['in', 'out'], true)) json_response(false, [], 'direction inválido', 422);
    if ($body === '') json_response(false, [], 'Mensagem vazia', 422);

    // valida conversa pertence ao lead
    $chk = $pdo->prepare("SELECT id, lead_id FROM conversations WHERE id = :id LIMIT 1");
    $chk->execute([':id' => $conversationId]);
    $conv = $chk->fetch(PDO::FETCH_ASSOC);
    if (!$conv) json_response(false, [], 'Conversa não encontrada', 404);
    if ((int)$conv['lead_id'] !== $leadId) json_response(false, [], 'lead_id não confere com a conversa', 422);

    $pdo->beginTransaction();

    // insere msg
    $ins = $pdo->prepare("
      INSERT INTO messages (conversation_id, lead_id, direction, message_type, body, provider, delivery_status, meta_json)
      VALUES (:cid, :lid, :dir, :type, :body, 'meta', 'simulated', :meta)
    ");

    $meta = [
      'simulated' => true,
      'ui' => 'inbox',
    ];
    $metaJson = json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($metaJson === false) $metaJson = '{}';

    $ins->execute([
      ':cid' => $conversationId,
      ':lid' => $leadId,
      ':dir' => $direction,
      ':type' => $messageType,
      ':body' => $body,
      ':meta' => $metaJson,
    ]);

    $msgId = (int)$pdo->lastInsertId();

    // atualiza last_message_at
    $up = $pdo->prepare("UPDATE conversations SET last_message_at = NOW() WHERE id = :id LIMIT 1");
    $up->execute([':id' => $conversationId]);

    // evento de auditoria no lead_events
    lead_event($leadId, 'channel_message', [
      'channel' => 'meta',
      'provider' => 'simulated',
      'direction' => $direction,
      'conversation_id' => $conversationId,
      'message_id' => $msgId,
      'message_type' => $messageType,
      'body_preview' => mb_substr($body, 0, 160),
    ]);

    $pdo->commit();

    json_response(true, [
      'message_id' => $msgId,
      'conversation_id' => $conversationId,
      'lead_id' => $leadId,
    ]);
  }

  json_response(false, [], 'Method not allowed', 405);

} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
  if (function_exists('app_log')) app_log('API messages ERROR: ' . $e->getMessage());
  json_response(false, [], 'Erro interno', 500);
}
