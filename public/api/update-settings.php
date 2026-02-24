<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    json_response(false, [], 'Method not allowed', 405);
}

if (empty($_SESSION['admin_logged_in'])) {
    json_response(false, [], 'Nao autorizado', 401);
}

$csrfHeader = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
$csrfSess = (string)($_SESSION['csrf'] ?? '');
if ($csrfSess === '' || $csrfHeader === '' || !hash_equals($csrfSess, $csrfHeader)) {
    json_response(false, [], 'CSRF invalido', 403);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);
if (!is_array($data)) {
    json_response(false, [], 'JSON invalido', 422);
}

$officeId = (int)($_SESSION['office_id'] ?? 1);
if ($officeId <= 0) {
    $officeId = 1;
}

$name = trim((string)($data['brand_name'] ?? ''));
$footer = trim((string)($data['brand_footer_text'] ?? ''));
$logo = trim((string)($data['brand_logo_url'] ?? ''));
$color = trim((string)($data['brand_color_primary'] ?? ''));

if ($name === '') {
    json_response(false, [], 'Nome do escritorio e obrigatorio', 422);
}

if ($color !== '' && !preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $color)) {
    json_response(false, [], 'Cor principal invalida (use formato HEX)', 422);
}

try {
    $pdo = db();

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS office_settings (
            office_id INT NOT NULL PRIMARY KEY,
            brand_name VARCHAR(190) NOT NULL,
            brand_logo_url VARCHAR(255) NULL,
            brand_color_primary VARCHAR(20) NULL,
            brand_footer_text VARCHAR(255) NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $sql = "
        INSERT INTO office_settings (office_id, brand_name, brand_footer_text, brand_logo_url, brand_color_primary)
        VALUES (:office_id, :brand_name, :brand_footer_text, :brand_logo_url, :brand_color_primary)
        ON DUPLICATE KEY UPDATE
            brand_name = VALUES(brand_name),
            brand_footer_text = VALUES(brand_footer_text),
            brand_logo_url = VALUES(brand_logo_url),
            brand_color_primary = VALUES(brand_color_primary)
    ";

    $st = $pdo->prepare($sql);
    $st->execute([
        ':office_id' => $officeId,
        ':brand_name' => $name,
        ':brand_footer_text' => ($footer === '' ? null : $footer),
        ':brand_logo_url' => ($logo === '' ? null : $logo),
        ':brand_color_primary' => ($color === '' ? null : $color),
    ]);

    json_response(true, [
        'message' => 'Configuracoes atualizadas com sucesso!',
        'branding' => [
            'name' => $name,
            'logo' => ($logo === '' ? '/assets/default-logo.png' : $logo),
            'color' => ($color === '' ? '#10b981' : $color),
            'footer' => ($footer === '' ? 'Inteligencia Juridica Assistida' : $footer),
            'dev_credit' => 'Desenvolvido por [Sua Empresa/Seu Nome]',
        ],
    ]);
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API update-settings ERROR: ' . $e->getMessage());
    }
    json_response(false, [], 'Erro interno ao salvar configuracoes', 500);
}

