<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/helpers.php';

header('Content-Type: text/plain; charset=utf-8');

if (empty($_SESSION['admin_logged_in'])) {
    exit('Acesso negado');
}

function seed_has_table(PDO $pdo, string $table): bool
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

function seed_has_column(PDO $pdo, string $table, string $column): bool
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

function seed_status_kanban(string $status): string
{
    $s = strtolower(trim($status));
    if ($s === 'qualificado') {
        return 'analise_provas';
    }
    if ($s === 'decidido') {
        return 'encerrado';
    }
    return 'triagem_critica';
}

function seed_phone(string $value): string
{
    $digits = preg_replace('/\D+/', '', $value);
    return is_string($digits) && $digits !== '' ? $digits : trim($value);
}

try {
    $db = db();
    $officeId = (int)($_SESSION['office_id'] ?? 1);
    if ($officeId <= 0) {
        $officeId = 1;
    }

    if (!seed_has_table($db, 'leads')) {
        exit("Tabela 'leads' nao encontrada.");
    }

    $hasOfficeId = seed_has_column($db, 'leads', 'office_id');
    $hasNome = seed_has_column($db, 'leads', 'nome');
    $hasTelefone = seed_has_column($db, 'leads', 'telefone');
    $hasTipoImovel = seed_has_column($db, 'leads', 'tipo_imovel');
    $hasSituacao = seed_has_column($db, 'leads', 'situacao');
    $hasStatus = seed_has_column($db, 'leads', 'status');
    $hasStatusKanban = seed_has_column($db, 'leads', 'status_kanban');
    $hasValorEstimado = seed_has_column($db, 'leads', 'valor_estimado');
    $hasDescricao = seed_has_column($db, 'leads', 'descricao');
    $hasRelato = seed_has_column($db, 'leads', 'relato');
    $hasCidadeUf = seed_has_column($db, 'leads', 'cidade_uf');
    $hasOrigem = seed_has_column($db, 'leads', 'origem');
    $hasPublicToken = seed_has_column($db, 'leads', 'public_token');

    if (!$hasNome || !$hasTelefone) {
        exit("Schema invalido: colunas obrigatorias 'nome' e 'telefone' nao encontradas.");
    }

    $leads = [
        [
            'nome' => 'Joao Empresario (Caso do Post)',
            'telefone' => '11999999991',
            'status' => 'qualificado',
            'valor_estimado' => 300000.00,
            'tipo_imovel' => 'urbano',
            'situacao' => 'outro',
            'cidade_uf' => 'Sao Paulo/SP',
            'descricao' => 'Compra de terreno da Construtora X. Joao usou contrato sem clausula de eviccao. Surgiu terceiro alegando posse antiga com fotos de cultivo e testemunhas vizinhas.',
        ],
        [
            'nome' => 'Maria das Dores',
            'telefone' => '11999999992',
            'status' => 'novo',
            'valor_estimado' => 450000.00,
            'tipo_imovel' => 'rural',
            'situacao' => 'esbulho',
            'cidade_uf' => 'Uberlandia/MG',
            'descricao' => 'Fazenda no interior com invasao. Invasores alegam terra improdutiva. Precisa de liminar urgente de reintegracao.',
        ],
        [
            'nome' => 'Condominio Solar',
            'telefone' => '11999999993',
            'status' => 'decidido',
            'valor_estimado' => 1200000.00,
            'tipo_imovel' => 'urbano',
            'situacao' => 'esbulho',
            'cidade_uf' => 'Campinas/SP',
            'descricao' => 'Area comum ocupada por ex-sindico. Posse documental em nome do condominio. Caso pronto para acao possessoria.',
        ],
        [
            'nome' => 'Carlos Heranca',
            'telefone' => '11999999994',
            'status' => 'novo',
            'valor_estimado' => 250000.00,
            'tipo_imovel' => 'urbano',
            'situacao' => 'limites_vizinho',
            'cidade_uf' => 'Sorocaba/SP',
            'descricao' => 'Terreno de heranca. Primo construiu muro dois metros para dentro da propriedade. Conflito de limites e turbacao de posse.',
        ],
        [
            'nome' => 'Roberto Locacoes',
            'telefone' => '11999999995',
            'status' => 'qualificado',
            'valor_estimado' => 180000.00,
            'tipo_imovel' => 'urbano',
            'situacao' => 'esbulho',
            'cidade_uf' => 'Guarulhos/SP',
            'descricao' => 'Inquilino saiu e deixou parentes no imovel que recusam desocupacao. Caso classico de esbulho pos-locacao.',
        ],
    ];

    $inserted = 0;
    $skipped = 0;
    $errors = [];

    foreach ($leads as $lead) {
        $phone = seed_phone((string)($lead['telefone'] ?? ''));
        if ($phone === '') {
            $errors[] = "Telefone invalido para lead: " . (string)($lead['nome'] ?? 'sem nome');
            continue;
        }

        if ($hasOfficeId) {
            $stExists = $db->prepare('SELECT id FROM leads WHERE telefone = ? AND office_id = ? LIMIT 1');
            $stExists->execute([$phone, $officeId]);
        } else {
            $stExists = $db->prepare('SELECT id FROM leads WHERE telefone = ? LIMIT 1');
            $stExists->execute([$phone]);
        }

        if ($stExists->fetchColumn()) {
            $skipped++;
            continue;
        }

        $cols = [];
        $vals = [];
        $add = static function (string $col, $val) use (&$cols, &$vals): void {
            $cols[] = $col;
            $vals[] = $val;
        };

        if ($hasOfficeId) {
            $add('office_id', $officeId);
        }

        $add('nome', (string)$lead['nome']);
        $add('telefone', $phone);

        if ($hasTipoImovel) {
            $add('tipo_imovel', (string)($lead['tipo_imovel'] ?? 'urbano'));
        }
        if ($hasSituacao) {
            $add('situacao', (string)($lead['situacao'] ?? 'outro'));
        }
        if ($hasStatus) {
            $add('status', (string)$lead['status']);
        }
        if ($hasStatusKanban) {
            $add('status_kanban', seed_status_kanban((string)$lead['status']));
        }
        if ($hasValorEstimado) {
            $add('valor_estimado', (float)$lead['valor_estimado']);
        }
        if ($hasDescricao) {
            $add('descricao', (string)$lead['descricao']);
        } elseif ($hasRelato) {
            $add('relato', (string)$lead['descricao']);
        }
        if ($hasCidadeUf) {
            $add('cidade_uf', (string)($lead['cidade_uf'] ?? ''));
        }
        if ($hasOrigem) {
            $add('origem', 'manual');
        }
        if ($hasPublicToken) {
            $add('public_token', bin2hex(random_bytes(16)));
        }

        $ph = implode(', ', array_fill(0, count($cols), '?'));
        $sql = 'INSERT INTO leads (' . implode(', ', $cols) . ') VALUES (' . $ph . ')';

        try {
            $st = $db->prepare($sql);
            $st->execute($vals);
            $inserted++;
        } catch (Throwable $e) {
            $errors[] = (string)$lead['nome'] . ': ' . $e->getMessage();
        }
    }

    echo "Seed concluido com sucesso.\n";
    echo "Inseridos: {$inserted}\n";
    echo "Ignorados (telefone ja existente): {$skipped}\n";

    if (!empty($errors)) {
        echo "Erros:\n";
        foreach ($errors as $line) {
            echo "- {$line}\n";
        }
    } else {
        echo "Sem erros.\n";
    }
} catch (Throwable $e) {
    if (function_exists('app_log')) {
        app_log('SEED LEADS ERROR: ' . $e->getMessage());
    }
    http_response_code(500);
    echo 'Falha ao executar seed: ' . $e->getMessage();
}
