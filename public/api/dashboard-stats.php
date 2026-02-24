<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(false, [], 'Nao autorizado', 401);
}

$officeId = (int)($_SESSION['office_id'] ?? 1);
if ($officeId <= 0) {
    $officeId = 1;
}

function ds_has_table(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.tables
        WHERE table_schema = DATABASE()
          AND table_name = :table_name
        LIMIT 1
    ");
    $st->execute([':table_name' => $table]);
    return ((int)($st->fetchColumn() ?: 0)) > 0;
}

function ds_has_column(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare("
        SELECT COUNT(*)
        FROM information_schema.columns
        WHERE table_schema = DATABASE()
          AND table_name = :table_name
          AND column_name = :column_name
        LIMIT 1
    ");
    $st->execute([
        ':table_name' => $table,
        ':column_name' => $column,
    ]);
    return ((int)($st->fetchColumn() ?: 0)) > 0;
}

function ds_bucket(?string $status): string
{
    $s = strtolower(trim((string)($status ?? '')));
    if ($s === '' || in_array($s, ['novo', 'new', 'triagem_critica', 'sem_ia'], true)) {
        return 'novo';
    }

    if (in_array($s, [
        'qualificado',
        'qualified',
        'analise_provas',
        'peticionamento_urgente',
        'audiencia_justificacao',
        'cumprimento_mandado',
    ], true)) {
        return 'qualificado';
    }

    if (in_array($s, [
        'decidido',
        'decided',
        'pos_crise',
        'pos_crise_indicacao',
        'encerrado',
        'descartado',
    ], true)) {
        return 'decidido';
    }

    return 'novo';
}

function ds_parse_money($value): float
{
    if ($value === null) {
        return 0.0;
    }
    if (is_int($value) || is_float($value)) {
        return (float)$value;
    }

    $raw = trim((string)$value);
    if ($raw === '') {
        return 0.0;
    }

    $raw = str_replace(['R$', 'r$', ' '], '', $raw);
    if (strpos($raw, ',') !== false && strpos($raw, '.') !== false) {
        $raw = str_replace('.', '', $raw);
    }
    $raw = str_replace(',', '.', $raw);

    if (!is_numeric($raw)) {
        return 0.0;
    }
    return (float)$raw;
}

try {
    $pdo = db();

    $stats = [
        'potential_revenue' => 0.0,
        'total_leads' => 0,
        'by_status' => [
            'novo' => 0,
            'qualificado' => 0,
            'decidido' => 0,
        ],
        'recent_leads' => [],
        'has_valor_estimado' => false,
        'updated_at' => date('Y-m-d H:i:s'),
    ];

    if (!ds_has_table($pdo, 'leads')) {
        json_response(true, ['stats' => $stats]);
    }

    $hasOfficeId = ds_has_column($pdo, 'leads', 'office_id');
    $hasValor = ds_has_column($pdo, 'leads', 'valor_estimado');
    $hasCreatedAt = ds_has_column($pdo, 'leads', 'created_at');
    $hasDesc = ds_has_column($pdo, 'leads', 'descricao');
    $hasRelato = ds_has_column($pdo, 'leads', 'relato');
    $hasTelefone = ds_has_column($pdo, 'leads', 'telefone');
    $hasNome = ds_has_column($pdo, 'leads', 'nome');

    $statusCol = null;
    if (ds_has_column($pdo, 'leads', 'status')) {
        $statusCol = 'status';
    } elseif (ds_has_column($pdo, 'leads', 'status_kanban')) {
        $statusCol = 'status_kanban';
    }

    $select = ['id'];
    $select[] = $hasNome ? 'nome' : "'' AS nome";
    $select[] = $hasTelefone ? 'telefone' : "'' AS telefone";
    $select[] = $statusCol !== null ? "{$statusCol} AS status_key" : "'' AS status_key";
    $select[] = $hasValor ? 'valor_estimado' : "NULL AS valor_estimado";
    if ($hasDesc) {
        $select[] = 'descricao';
    } elseif ($hasRelato) {
        $select[] = 'relato AS descricao';
    } else {
        $select[] = "'' AS descricao";
    }
    $select[] = $hasCreatedAt ? 'created_at' : 'NOW() AS created_at';

    $sql = 'SELECT ' . implode(', ', $select) . ' FROM leads';
    $bind = [];
    if ($hasOfficeId) {
        $sql .= ' WHERE office_id = :office_id';
        $bind[':office_id'] = $officeId;
    }
    if ($hasCreatedAt) {
        $sql .= ' ORDER BY created_at DESC, id DESC';
    } else {
        $sql .= ' ORDER BY id DESC';
    }
    $sql .= ' LIMIT 5000';

    $st = $pdo->prepare($sql);
    $st->execute($bind);
    $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $stats['has_valor_estimado'] = $hasValor;

    foreach ($rows as $row) {
        $bucket = ds_bucket((string)($row['status_key'] ?? ''));
        $stats['by_status'][$bucket] = (int)($stats['by_status'][$bucket] ?? 0) + 1;
        $stats['total_leads']++;

        if ($bucket === 'qualificado' && $hasValor) {
            $stats['potential_revenue'] += ds_parse_money($row['valor_estimado'] ?? null);
        }
    }

    $recent = array_slice($rows, 0, 8);
    foreach ($recent as $row) {
        $stats['recent_leads'][] = [
            'id' => (int)($row['id'] ?? 0),
            'nome' => (string)($row['nome'] ?? ''),
            'telefone' => (string)($row['telefone'] ?? ''),
            'status_raw' => (string)($row['status_key'] ?? ''),
            'status_bucket' => ds_bucket((string)($row['status_key'] ?? '')),
            'valor_estimado' => $hasValor ? ds_parse_money($row['valor_estimado'] ?? null) : 0.0,
            'descricao' => (string)($row['descricao'] ?? ''),
            'created_at' => (string)($row['created_at'] ?? ''),
        ];
    }

    json_response(true, ['stats' => $stats]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API dashboard-stats ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao carregar estatisticas', 500);
}

