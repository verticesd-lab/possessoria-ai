<?php
declare(strict_types=1);

function json_response(bool $ok, array $data = [], ?string $error = null, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');

    echo json_encode([
        'ok' => $ok,
        'data' => $data,
        'error' => $error
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

    exit;
}

function app_log(string $message): void
{
    $logFile = dirname(__DIR__) . '/storage/logs/app.log';
    $date = date('Y-m-d H:i:s');
    file_put_contents($logFile, "[$date] $message\n", FILE_APPEND);
}

function rate_limit(string $key, int $limit = 5, int $seconds = 60): bool
{
    $tmp = sys_get_temp_dir() . '/rate_' . md5($key);
    $now = time();

    $data = ['count' => 0, 'time' => $now];

    if (file_exists($tmp)) {
        $data = json_decode(file_get_contents($tmp), true);
        if ($now - $data['time'] > $seconds) {
            $data = ['count' => 0, 'time' => $now];
        }
    }

    $data['count']++;

    file_put_contents($tmp, json_encode($data));

    return $data['count'] <= $limit;
}

function get_branding(): array
{
    static $cache = [];

    $officeId = 1;
    if (isset($_SESSION['office_id']) && is_numeric($_SESSION['office_id'])) {
        $officeId = (int)$_SESSION['office_id'];
        if ($officeId <= 0) {
            $officeId = 1;
        }
    }

    if (isset($cache[$officeId]) && is_array($cache[$officeId])) {
        return $cache[$officeId];
    }

    $brand = [
        'name' => 'POSSESSORIA-AI',
        'logo' => '/assets/default-logo.png',
        'color' => '#10b981',
        'footer' => 'Inteligencia Juridica Assistida',
        'dev_credit' => 'Desenvolvido por [Sua Empresa/Seu Nome]',
    ];

    try {
        if (!function_exists('db')) {
            require_once __DIR__ . '/db.php';
        }

        $pdo = db();
        $st = $pdo->prepare("
            SELECT brand_name, brand_logo_url, brand_color_primary, brand_footer_text
            FROM office_settings
            WHERE office_id = :office_id
            LIMIT 1
        ");
        $st->execute([':office_id' => $officeId]);
        $settings = $st->fetch(PDO::FETCH_ASSOC);

        if (is_array($settings)) {
            $name = trim((string)($settings['brand_name'] ?? ''));
            $logo = trim((string)($settings['brand_logo_url'] ?? ''));
            $color = trim((string)($settings['brand_color_primary'] ?? ''));
            $footer = trim((string)($settings['brand_footer_text'] ?? ''));

            if ($name !== '') {
                $brand['name'] = $name;
            }
            if ($logo !== '') {
                $brand['logo'] = $logo;
            }
            if ($color !== '') {
                $brand['color'] = $color;
            }
            if ($footer !== '') {
                $brand['footer'] = $footer;
            }
        }
    } catch (Throwable $e) {
        app_log('get_branding WARN: ' . $e->getMessage());
    }

    $cache[$officeId] = $brand;
    return $brand;
}
