<?php
declare(strict_types=1);

/**
 * API: Lista conversas (Inbox)
 * Rota: /api/conversations.php?limit=80&q=...
 *
 * PASSO 11.5 (fix busca):
 * - Busca por nome/cidade/telefone/#id
 * - Compatível e sem HY093
 * - Busca "caceres" encontra "Cáceres" via COLLATE
 * - debug funciona com qualquer valor (?debug=1 ou ?debug=5)
 *
 * PASSO 11.6 (melhorias operacionais):
 * - Filtro por status: ?status=open|closed|all (padrão=open)
 * - Filtro "minhas": ?mine=1 (assigned_to = usuário logado)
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

/**
 * Usuário do admin (para filtro "mine")
 * Mantém compatível com o seu login atual.
 */
$adminUser = (string)($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? $_SESSION['admin_login'] ?? 'admin');

function pdo(): PDO {
  $db = db();
  if (!$db instanceof PDO) throw new RuntimeException('db() não retornou PDO');
  return $db;
}

function digits(?string $s): string {
  if ($s === null) return '';
  $d = preg_replace('/\D+/', '', $s);
  return $d ? $d : '';
}

$limit = (int)($_GET['limit'] ?? 80);
if ($limit <= 0) $limit = 80;
if ($limit > 300) $limit = 300;

$qRaw = trim((string)($_GET['q'] ?? ''));
$qNoHash = ltrim($qRaw, '#');
$qDigits = digits($qRaw);

// 11.6 filtros
$statusFilter = strtolower(trim((string)($_GET['status'] ?? 'open'))); // open|closed|all
if (!in_array($statusFilter, ['open','closed','all'], true)) $statusFilter = 'open';

$mine = strtolower(trim((string)($_GET['mine'] ?? '0')));
$mineEnabled = in_array($mine, ['1','true','yes','sim'], true);

// seed
$seed = (string)($_GET['seed'] ?? '1');
$seedEnabled = !in_array($seed, ['0','false','no'], true);

$seedLimit = (int)($_GET['seed_limit'] ?? 80);
if ($seedLimit <= 0) $seedLimit = 80;
if ($seedLimit > 300) $seedLimit = 300;

// debug (aceita qualquer valor)
$debugEnabled = isset($_GET['debug']) && trim((string)$_GET['debug']) !== '';

try {
  $pdo = pdo();

  // 11.2) Seed: cria conversas para leads sem conversa (exceto pos_crise)
  if ($seedEnabled) {
    $sqlSeed = "
      INSERT INTO conversations (lead_id, phone_digits, channel, status, assigned_to, last_message_at)
      SELECT
        l.id AS lead_id,
        NULLIF(TRIM(COALESCE(l.telefone,'')), '') AS phone_digits,
        'meta' AS channel,
        'open' AS status,
        NULL AS assigned_to,
        NULL AS last_message_at
      FROM leads l
      LEFT JOIN conversations c ON c.lead_id = l.id
      WHERE c.id IS NULL
        AND COALESCE(NULLIF(TRIM(l.status_kanban), ''), 'triagem_critica') <> 'pos_crise'
      ORDER BY l.id DESC
      LIMIT :seedLim
    ";
    $stSeed = $pdo->prepare($sqlSeed);
    $stSeed->bindValue(':seedLim', $seedLimit, PDO::PARAM_INT);
    $stSeed->execute();
  }

  /**
   * WHERE dinâmico:
   * - status/open|closed|all
   * - mine=1
   * - q=busca (11.5)
   *
   * Montado com arrays para evitar OR/AND quebrando parênteses.
   */
  $whereParts = [];
  $params = [];

  // 11.6) status
  if ($statusFilter === 'open' || $statusFilter === 'closed') {
    $whereParts[] = "c.status = :st1";
    $params[':st1'] = $statusFilter;
  }

  // 11.6) mine
  if ($mineEnabled) {
    $whereParts[] = "c.assigned_to = :as1";
    $params[':as1'] = $adminUser;
  }

  // 11.5) busca q
  if ($qRaw !== '') {
    $like = '%' . $qRaw . '%';
    $likeNoHash = '%' . $qNoHash . '%';

    $qParts = [];

    $qParts[] = "l.nome COLLATE utf8mb4_general_ci LIKE :q_nome";
    $params[':q_nome'] = $like;

    $qParts[] = "l.cidade_uf COLLATE utf8mb4_general_ci LIKE :q_cidade";
    $params[':q_cidade'] = $like;

    $qParts[] = "l.telefone LIKE :q_tel";
    $params[':q_tel'] = $like;

    $qParts[] = "c.phone_digits LIKE :q_phone";
    $params[':q_phone'] = $like;

    $qParts[] = "CAST(c.id AS CHAR) LIKE :q_cid";
    $params[':q_cid'] = $likeNoHash;

    $qParts[] = "CAST(c.lead_id AS CHAR) LIKE :q_lid";
    $params[':q_lid'] = $likeNoHash;

    // Busca por dígitos (telefone) — sem REGEXP_REPLACE (compatível)
    if ($qDigits !== '') {
      $qParts[] = "
        REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(l.telefone,''),'-',''),'(',''),')',''),' ',''),'+','')
          LIKE :q_tel_digits
      ";
      $params[':q_tel_digits'] = '%' . $qDigits . '%';

      $qParts[] = "
        REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE(c.phone_digits,''),'-',''),'(',''),')',''),' ',''),'+','')
          LIKE :q_phone_digits
      ";
      $params[':q_phone_digits'] = '%' . $qDigits . '%';
    }

    // Se for número puro (ou #número), tenta match exato (melhora muito a busca por #5)
    if ($qNoHash !== '' && ctype_digit($qNoHash)) {
      $qParts[] = "(c.id = :q_exact_cid OR c.lead_id = :q_exact_lid)";
      $params[':q_exact_cid'] = (int)$qNoHash;
      $params[':q_exact_lid'] = (int)$qNoHash;
    }

    $whereParts[] = '(' . implode(' OR ', $qParts) . ')';
  }

  $where = '';
  if (!empty($whereParts)) {
    $where = 'WHERE ' . implode(' AND ', $whereParts);
  }

  // Query principal + last message via subquery (compatível)
  $sql = "
    SELECT
      c.id,
      c.lead_id,
      c.phone_digits,
      c.channel,
      c.status,
      c.assigned_to,
      c.last_message_at,
      c.created_at,

      l.nome,
      l.telefone,
      l.cidade_uf,
      l.tipo_imovel,
      l.situacao,
      l.status_kanban,
      l.status_forca,
      l.urgencia_raw,
      l.risco_imediato_raw,

      (SELECT m.body FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_body,
      (SELECT m.direction FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_direction,
      (SELECT m.created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_created_at

    FROM conversations c
    INNER JOIN leads l ON l.id = c.lead_id
    $where
    ORDER BY
      COALESCE(
        c.last_message_at,
        (SELECT m.created_at FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1),
        c.created_at
      ) DESC,
      c.id DESC
    LIMIT :lim
  ";

  $st = $pdo->prepare($sql);

  // bind params
  foreach ($params as $k => $v) {
    if (is_int($v)) $st->bindValue($k, $v, PDO::PARAM_INT);
    else $st->bindValue($k, (string)$v, PDO::PARAM_STR);
  }
  $st->bindValue(':lim', $limit, PDO::PARAM_INT);

  $st->execute();
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  // Normaliza phone_digits
  foreach ($rows as &$r) {
    $pd = digits((string)($r['phone_digits'] ?? ''));
    if ($pd === '') $pd = digits((string)($r['telefone'] ?? ''));
    $r['phone_digits'] = $pd !== '' ? $pd : null;

    // segurança: se status vier vazio, assume open (não quebra UI)
    $stt = strtolower(trim((string)($r['status'] ?? 'open')));
    $r['status'] = $stt !== '' ? $stt : 'open';
  }
  unset($r);

  json_response(true, [
    'conversations' => $rows,
    'meta' => [
      'limit' => $limit,
      'status' => $statusFilter,
      'mine' => $mineEnabled ? 1 : 0,
      'q' => $qRaw,
    ]
  ]);

} catch (Throwable $e) {
  if (function_exists('app_log')) app_log('API conversations ERROR: ' . $e->getMessage());

  if ($debugEnabled) {
    json_response(false, [
      'debug' => [
        'message' => $e->getMessage(),
        'adminUser' => $adminUser,
        'filters' => [
          'status' => $statusFilter,
          'mine' => $mineEnabled,
        ],
        'qRaw' => $qRaw,
        'qDigits' => $qDigits,
      ]
    ], 'DEBUG: ' . $e->getMessage(), 500);
  }

  json_response(false, [], 'Erro interno ao listar conversas', 500);
}
