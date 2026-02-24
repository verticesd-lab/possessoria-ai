<?php
declare(strict_types=1);

/**
 * Health check da aplicação
 * - Testa conexão com banco
 * - Testa leitura de dados
 * - Escreve log
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

try {
    $pdo = db();

    // Teste simples no banco
    $stmt = $pdo->query('SELECT COUNT(*) AS total FROM leads');
    $row = $stmt->fetch();

    $total = (int) ($row['total'] ?? 0);

    app_log('Health check executado com sucesso');

    json_response(true, [
        'status'       => 'ok',
        'leads_total'  => $total,
        'environment'  => $_ENV['APP_ENV'] ?? 'unknown',
        'timestamp'    => date('c'),
    ]);

} catch (Throwable $e) {
    app_log('Health check ERROR: ' . $e->getMessage());

    json_response(
        false,
        [],
        'Erro interno no health check',
        500
    );
}
