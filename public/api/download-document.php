<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/document_service.php';
require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: text/plain; charset=utf-8');

if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    exit('Nao autorizado');
}

$docId = (int)($_GET['id'] ?? 0);
if ($docId <= 0) {
    http_response_code(422);
    exit('ID de documento invalido');
}

$doc = getDocumentById($docId);
if (!$doc) {
    http_response_code(404);
    exit('Documento nao encontrado');
}

$autoload = dirname(__DIR__, 2) . '/vendor/autoload.php';
if (!is_file($autoload)) {
    http_response_code(500);
    exit('Dompdf nao instalado. Execute: composer require dompdf/dompdf');
}

require_once $autoload;
if (!class_exists('\Dompdf\Dompdf')) {
    http_response_code(500);
    exit('Classe Dompdf nao encontrada apos carregar autoload.');
}

try {
    $title = htmlspecialchars((string)($doc['title'] ?? 'Minuta juridica'), ENT_QUOTES, 'UTF-8');
    $content = (string)($doc['content_html'] ?? '');
    $content = strip_tags($content, '<h3><p><ul><li>');
    $content = preg_replace('/<\s*(h3|p|ul|li)\b[^>]*>/i', '<$1>', $content) ?? $content;

    $pdfHtml = "
    <html>
    <head>
      <meta charset='utf-8'>
      <style>
        @page { margin: 30mm 18mm 20mm 18mm; }
        body { font-family: Arial, sans-serif; line-height: 1.6; font-size: 12px; color: #111827; }
        h3 { text-align: center; text-transform: uppercase; margin: 0 0 24px; font-size: 14px; }
        p { text-align: justify; margin: 0 0 12px; }
        ul { margin: 0 0 12px 20px; padding: 0; }
        li { margin-bottom: 6px; }
        .footer { position: fixed; bottom: -12mm; left: 0; right: 0; text-align: center; font-size: 10px; color: #6b7280; }
      </style>
    </head>
    <body>
      <h3>{$title}</h3>
      <div>{$content}</div>
      <div class='footer'>Gerado por Possessoria-AI em " . date('d/m/Y H:i') . "</div>
    </body>
    </html>
    ";

    $options = new \Dompdf\Options();
    $options->set('defaultFont', 'Arial');
    $dompdf = new \Dompdf\Dompdf($options);

    $dompdf->loadHtml($pdfHtml, 'UTF-8');
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Minuta_{$docId}.pdf", ['Attachment' => true]);
    exit;
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('API download-document ERROR: ' . $e->getMessage());
    }
    http_response_code(500);
    exit('Falha ao gerar PDF.');
}
