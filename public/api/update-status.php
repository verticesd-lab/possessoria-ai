<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/db.php';

function respond(bool $ok, array $data = [], ?string $error = null, int $httpCode = 200): void
{
  json_response($ok, $data, $error, $httpCode);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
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

$id = (int)($body['id'] ?? 0);
$status = strtolower(trim((string)($body['status_kanban'] ?? '')));

if ($id <= 0 || $status === '') {
  respond(false, [], 'Parâmetros inválidos (id, status_kanban)', 400);
}

$allowed = [
  'triagem_critica',
  'analise_provas',
  'peticionamento_urgente',
  'audiencia_justificacao',
  'cumprimento_mandado',
  'pos_crise',
];

if (!in_array($status, $allowed, true)) {
  respond(false, [], 'Status inválido', 422);
}

$adminUser = (string)($_SESSION['admin_user'] ?? 'admin');
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

try {
  $db = db();

  // =========================
  // PDO
  // =========================
  if ($db instanceof PDO) {
    // 1) Checa existência + status atual
    $stmt = $db->prepare("SELECT id, status_kanban FROM leads WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
      respond(false, [], 'Lead não encontrado', 404);
    }

    $oldStatus = (string)($row['status_kanban'] ?? '');

    // 2) Se não mudou, retorna ok (sem erro)
    if (strtolower(trim($oldStatus)) === $status) {
      respond(true, [
        'updated' => false,
        'no_change' => true,
        'id' => $id,
        'status_kanban' => $status,
      ]);
    }

    // 3) Atualiza
    $up = $db->prepare("UPDATE leads SET status_kanban = :st WHERE id = :id LIMIT 1");
    $up->execute([':st' => $status, ':id' => $id]);

    // 4) Registra evento
    $payload = [
      'source' => 'kanban',
      'old_status' => $oldStatus,
      'new_status' => $status,
      'admin_user' => $adminUser,
      'ip' => $ip,
    ];

    $ev = $db->prepare("INSERT INTO lead_events (lead_id, event_type, payload_json) VALUES (:lead_id, :event_type, :payload_json)");
    $ev->execute([
      ':lead_id' => $id,
      ':event_type' => 'status_change',
      ':payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ]);

    respond(true, [
      'updated' => true,
      'id' => $id,
      'old_status' => $oldStatus,
      'status_kanban' => $status,
    ]);
  }

  // =========================
  // mysqli
  // =========================
  if ($db instanceof mysqli) {
    // 1) Checa existência + status atual
    $sel = $db->prepare("SELECT id, status_kanban FROM leads WHERE id = ? LIMIT 1");
    if (!$sel) throw new RuntimeException('Prepare falhou (select): ' . $db->error);

    $sel->bind_param('i', $id);
    if (!$sel->execute()) throw new RuntimeException('Execute falhou (select): ' . $sel->error);

    $res = $sel->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $sel->close();

    if (!$row) {
      respond(false, [], 'Lead não encontrado', 404);
    }

    $oldStatus = (string)($row['status_kanban'] ?? '');

    // 2) Se não mudou, retorna ok (sem erro)
    if (strtolower(trim($oldStatus)) === $status) {
      respond(true, [
        'updated' => false,
        'no_change' => true,
        'id' => $id,
        'status_kanban' => $status,
      ]);
    }

    // 3) Atualiza
    $up = $db->prepare("UPDATE leads SET status_kanban = ? WHERE id = ? LIMIT 1");
    if (!$up) throw new RuntimeException('Prepare falhou (update): ' . $db->error);

    $up->bind_param('si', $status, $id);
    if (!$up->execute()) throw new RuntimeException('Execute falhou (update): ' . $up->error);
    $up->close();

    // 4) Registra evento
    $payload = [
      'source' => 'kanban',
      'old_status' => $oldStatus,
      'new_status' => $status,
      'admin_user' => $adminUser,
      'ip' => $ip,
    ];
    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $eventType = 'status_change';
    $ins = $db->prepare("INSERT INTO lead_events (lead_id, event_type, payload_json) VALUES (?, ?, ?)");
    if (!$ins) throw new RuntimeException('Prepare falhou (insert event): ' . $db->error);

    $ins->bind_param('iss', $id, $eventType, $payloadJson);
    if (!$ins->execute()) throw new RuntimeException('Execute falhou (insert event): ' . $ins->error);
    $ins->close();

    respond(true, [
      'updated' => true,
      'id' => $id,
      'old_status' => $oldStatus,
      'status_kanban' => $status,
    ]);
  }

  throw new RuntimeException('Driver DB não suportado retornado por db().');

} catch (Throwable $e) {
  if (function_exists('app_log')) {
    app_log('update-status ERROR: ' . $e->getMessage());
  }
  respond(false, [], 'Erro interno', 500);
}
