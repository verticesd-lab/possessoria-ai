<?php
declare(strict_types=1);

/**
 * API: Detalhes do lead (modal)
 * Rota: /api/lead.php?id=123
 */
session_start();

require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/lead_service.php';

header('Content-Type: application/json; charset=utf-8');

// Em produção, mantenha display_errors = 0
ini_set('display_errors', '0');
error_reporting(E_ALL);

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
  json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
  json_response(false, [], 'Não autorizado', 401);
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
  json_response(false, [], 'Parâmetro inválido (id)', 400);
}

try {
  $lead = get_lead($id);
  if (!$lead || !is_array($lead)) {
    json_response(false, [], 'Lead não encontrado', 404);
  }

  /**
   * BLINDAGEM CRÍTICA:
   * Nunca permitir status_kanban vazio/NULL sair pela API
   * (isso evita bug no modal e no drag&drop em casos de dados inconsistentes)
   */
  $st = isset($lead['status_kanban']) ? (string)$lead['status_kanban'] : '';
  $st = strtolower(trim($st));
  if ($st === '') {
    $st = 'triagem_critica';
  }

  // Normaliza variações comuns (segurança extra)
  $map = [
    'triagem' => 'triagem_critica',
    'triagem critica' => 'triagem_critica',
    'triagem-crítica' => 'triagem_critica',

    'analise de provas' => 'analise_provas',
    'análise_de_provas' => 'analise_provas',

    'peticionamento' => 'peticionamento_urgente',

    'audiencia de justificacao' => 'audiencia_justificacao',

    'cumprimento de mandado' => 'cumprimento_mandado',

    'pós-crise' => 'pos_crise',
    'pos-crise' => 'pos_crise',
    'indicacao' => 'pos_crise',
  ];

  if (isset($map[$st])) {
    $st = $map[$st];
  }

  // Permite apenas os status válidos do Kanban, senão cai em triagem_critica
  $allowed = [
    'triagem_critica',
    'analise_provas',
    'peticionamento_urgente',
    'audiencia_justificacao',
    'cumprimento_mandado',
    'pos_crise',
  ];

  if (!in_array($st, $allowed, true)) {
    $st = 'triagem_critica';
  }

  // devolve já consistente
  $lead['status_kanban'] = $st;

  json_response(true, ['lead' => $lead]);

} catch (Throwable $e) {
  if (function_exists('app_log')) {
    app_log('API lead ERROR: ' . $e->getMessage());
  }
  json_response(false, [], 'Erro interno ao carregar lead', 500);
}
