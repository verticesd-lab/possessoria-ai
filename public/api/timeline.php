<?php
declare(strict_types=1);

/**
 * API: Timeline (messages + eventos)
 * Rota: /api/timeline.php?conversation_id=1&limit=300
 *
 * Regras:
 * - lead_events NÃO tem conversation_id => usa lead_id da conversations
 * - lead_events TEM payload_json (longtext) => decodifica JSON e retorna em event_payload
 * - Timeline unificada (messages + events) ordenada por data
 */

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
  json_response(false, [], 'Não autorizado', 401);
}

function pdo(): PDO {
  $db = db();
  if (!$db instanceof PDO) throw new RuntimeException('db() não retornou PDO');
  return $db;
}

$debugEnabled = isset($_GET['debug']) && trim((string)$_GET['debug']) !== '';

$conversationId = (int)($_GET['conversation_id'] ?? 0);
if ($conversationId <= 0) {
  json_response(false, [], 'conversation_id é obrigatório', 422);
}

$limit = (int)($_GET['limit'] ?? 300);
if ($limit <= 0) $limit = 300;
if ($limit > 500) $limit = 500;

/**
 * Decodifica JSON com tolerância a erro.
 * - Se vier null/vazio -> null
 * - Se vier JSON inválido -> retorna string crua (para não perder dado)
 */
function decode_payload(?string $raw) {
  $raw = $raw !== null ? trim($raw) : '';
  if ($raw === '') return null;

  $j = json_decode($raw, true);
  if (json_last_error() === JSON_ERROR_NONE) return $j;

  // fallback: retorna o texto cru (evita quebrar timeline por payload inválido)
  return $raw;
}

try {
  $pdo = pdo();

  // 1) Descobre o lead_id da conversa
  $stLead = $pdo->prepare("SELECT lead_id FROM conversations WHERE id = :cid LIMIT 1");
  $stLead->bindValue(':cid', $conversationId, PDO::PARAM_INT);
  $stLead->execute();
  $leadId = (int)($stLead->fetchColumn() ?: 0);

  if ($leadId <= 0) {
    json_response(false, [], 'Conversa não encontrada (lead_id inválido)', 404);
  }

  // 2) Messages + Events (payload_json)
  // Observação: limit aplicado no conjunto final. Se quiser limitar por bloco, fazemos depois.
  $sql = "
    SELECT
      'message' AS kind,
      m.id AS item_id,
      m.created_at AS created_at,
      m.direction AS direction,
      m.message_type AS message_type,
      m.body AS body,
      NULL AS event_type,
      NULL AS event_payload_raw
    FROM messages m
    WHERE m.conversation_id = :cid

    UNION ALL

    SELECT
      'event' AS kind,
      e.id AS item_id,
      e.created_at AS created_at,
      NULL AS direction,
      NULL AS message_type,
      NULL AS body,
      e.event_type AS event_type,
      e.payload_json AS event_payload_raw
    FROM lead_events e
    WHERE e.lead_id = :lid

    ORDER BY created_at ASC, item_id ASC
    LIMIT :lim
  ";

  $st = $pdo->prepare($sql);
  $st->bindValue(':cid', $conversationId, PDO::PARAM_INT);
  $st->bindValue(':lid', $leadId, PDO::PARAM_INT);
  $st->bindValue(':lim', $limit, PDO::PARAM_INT);
  $st->execute();

  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  // 3) Normaliza payload: event_payload_raw -> event_payload (decoded) e remove raw se quiser
  $items = [];
  foreach ($rows as $r) {
    if (($r['kind'] ?? '') === 'event') {
      $payloadRaw = $r['event_payload_raw'] ?? null;
      $r['event_payload'] = decode_payload(is_string($payloadRaw) ? $payloadRaw : null);
      // mantém o raw só se debug estiver ligado (pra diagnóstico)
      if (!$debugEnabled) {
        unset($r['event_payload_raw']);
      }
    } else {
      // message
      unset($r['event_payload_raw']);
      $r['event_payload'] = null;
    }

    $items[] = $r;
  }

  json_response(true, [
    'conversation_id' => $conversationId,
    'lead_id' => $leadId,
    'items' => $items,
  ]);

} catch (Throwable $e) {
  if (function_exists('app_log')) app_log('API timeline ERROR: ' . $e->getMessage());

  if ($debugEnabled) {
    json_response(false, [
      'debug' => [
        'message' => $e->getMessage(),
        'conversation_id' => $conversationId,
      ]
    ], 'DEBUG: ' . $e->getMessage(), 500);
  }

  json_response(false, [], 'Erro interno ao carregar timeline', 500);
}
