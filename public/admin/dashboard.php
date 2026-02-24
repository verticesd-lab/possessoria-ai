<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: /admin/login.php');
    exit;
}

$brand = get_branding();
$brandName = (string)($brand['name'] ?? 'POSSESSORIA-AI');
$brandColor = (string)($brand['color'] ?? '#10b981');
$brandColor = preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $brandColor) ? $brandColor : '#10b981';
$brandDevCredit = (string)($brand['dev_credit'] ?? 'Desenvolvido por [Sua Empresa/Seu Nome]');
$adminLabel = trim((string)($_SESSION['admin_name'] ?? $_SESSION['admin_user'] ?? 'Dr(a).'));
if ($adminLabel === '') {
    $adminLabel = 'Dr(a).';
}
?>
<!doctype html>
<html lang="pt-BR" class="dark">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Dashboard | <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <style>
        :root {
            --brand-color: <?= htmlspecialchars($brandColor, ENT_QUOTES, 'UTF-8') ?>;
        }
        body {
            font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif;
            background:
                radial-gradient(circle at 12% 20%, rgba(16, 185, 129, 0.14), transparent 40%),
                radial-gradient(circle at 88% 8%, rgba(56, 189, 248, 0.12), transparent 36%),
                #020617;
        }
        .card-glass {
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(51, 65, 85, 0.4);
            transition: all 0.3s ease;
        }
        .card-glass:hover {
            border-color: color-mix(in srgb, var(--brand-color) 45%, rgba(255, 255, 255, 0.12));
            transform: translateY(-2px);
        }
        .stat-value {
            font-family: Inter, sans-serif;
            letter-spacing: -0.02em;
        }
        .status-pill {
            border-radius: 999px;
            border: 1px solid rgba(51, 65, 85, 0.9);
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.08em;
            padding: 0.25rem 0.5rem;
            text-transform: uppercase;
        }
        .status-novo {
            background: rgba(59, 130, 246, 0.14);
            border-color: rgba(59, 130, 246, 0.35);
            color: rgb(147, 197, 253);
        }
        .status-qualificado {
            background: rgba(139, 92, 246, 0.14);
            border-color: rgba(139, 92, 246, 0.35);
            color: rgb(196, 181, 253);
        }
        .status-decidido {
            background: rgba(16, 185, 129, 0.14);
            border-color: rgba(16, 185, 129, 0.35);
            color: rgb(110, 231, 183);
        }
    </style>
</head>
<body class="min-h-screen text-slate-100">
<main class="p-6 md:p-8 max-w-7xl mx-auto">
    <header class="mb-10 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-white">Ola, <?= htmlspecialchars($adminLabel, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="text-slate-400 mt-1">Aqui esta o panorama do escritorio <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?> hoje.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="/admin/inbox.php" class="rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-200 hover:border-slate-500 hover:text-white">Inbox</a>
            <a href="/admin/settings.php" class="rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-200 hover:border-slate-500 hover:text-white">Configuracoes</a>
            <a href="/admin/kanban.php" class="rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-200 hover:border-slate-500 hover:text-white">Kanban</a>
            <a href="/admin/logout.php" class="rounded-full border border-slate-700 px-4 py-2 text-xs font-semibold uppercase tracking-wide text-slate-200 hover:border-slate-500 hover:text-white">Sair</a>
        </div>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
        <section class="card-glass p-8 rounded-3xl relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-10">
                <svg class="w-20 h-20 text-emerald-500" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            </div>
            <p class="text-emerald-400 text-xs font-bold uppercase tracking-widest mb-2">Dinheiro na Mesa (Qualificados)</p>
            <h2 id="stat-revenue" class="stat-value text-4xl font-black text-white">R$ 0,00</h2>
            <p class="text-slate-500 text-xs mt-4">Protecao patrimonial ativa em leads validados.</p>
        </section>

        <section class="card-glass p-8 rounded-3xl">
            <p class="text-violet-400 text-xs font-bold uppercase tracking-widest mb-2">Leads em Atendimento</p>
            <h2 id="stat-total-leads" class="stat-value text-4xl font-black text-white">--</h2>
            <div class="flex gap-2 mt-4">
                <span class="h-1.5 w-full bg-slate-800 rounded-full overflow-hidden">
                    <span id="bar-qualified" class="h-full bg-violet-500 block" style="width: 0%"></span>
                </span>
            </div>
            <p class="text-slate-500 text-xs mt-4"><span id="stat-qualified" class="font-semibold text-violet-300">0</span> qualificados no pipeline.</p>
        </section>

        <section class="card-glass p-8 rounded-3xl">
            <p class="text-blue-400 text-xs font-bold uppercase tracking-widest mb-2">Acoes Decididas</p>
            <h2 id="stat-decided" class="stat-value text-4xl font-black text-white">--</h2>
            <p class="text-slate-500 text-xs mt-4 italic">Processos prontos para peticionamento.</p>
        </section>
    </div>

    <section class="card-glass rounded-3xl p-8">
        <div class="flex items-center justify-between gap-4 mb-6">
            <h3 class="text-lg font-bold text-white">Atividade Recente</h3>
            <span id="stats-updated" class="text-[11px] text-slate-500 uppercase tracking-wider">--</span>
        </div>
        <div id="recent-leads-list" class="divide-y divide-slate-800">
            <div class="py-6 text-sm text-slate-400">Carregando atividade...</div>
        </div>
    </section>
</main>

<footer class="pb-6 text-center text-[10px] text-slate-600">
    &copy; <?= date('Y') ?> <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?> |
    <span class="opacity-50"><?= htmlspecialchars($brandDevCredit, ENT_QUOTES, 'UTF-8') ?></span>
</footer>

<script>
    const formatBRL = (val) => {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(Number(val || 0));
    };

    const statusLabelMap = {
        novo: 'Novo',
        qualificado: 'Qualificado',
        decidido: 'Decidido'
    };

    const statusClassMap = {
        novo: 'status-pill status-novo',
        qualificado: 'status-pill status-qualificado',
        decidido: 'status-pill status-decidido'
    };

    const escapeHtml = (value) => {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    };

    function renderRecentLeads(leads) {
        const root = document.getElementById('recent-leads-list');
        if (!root) return;

        if (!Array.isArray(leads) || leads.length === 0) {
            root.innerHTML = '<div class="py-6 text-sm text-slate-400">Sem atividade recente.</div>';
            return;
        }

        root.innerHTML = leads.map((lead) => {
            const statusBucket = String(lead.status_bucket || 'novo').toLowerCase();
            const statusLabel = statusLabelMap[statusBucket] || 'Novo';
            const statusClass = statusClassMap[statusBucket] || statusClassMap.novo;
            const nome = escapeHtml(lead.nome || 'Lead sem nome');
            const descricaoRaw = String(lead.descricao || '').trim();
            const descricao = descricaoRaw.length > 140 ? `${descricaoRaw.slice(0, 137)}...` : descricaoRaw;
            const resumo = descricao ? escapeHtml(descricao) : 'Sem descricao cadastrada.';
            const valor = formatBRL(lead.valor_estimado || 0);

            return `
                <article class="py-4 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-white truncate">${nome}</p>
                        <p class="text-xs text-slate-400 mt-1">${resumo}</p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <span class="${statusClass}">${escapeHtml(statusLabel)}</span>
                        <span class="text-xs font-semibold text-slate-300">${escapeHtml(valor)}</span>
                    </div>
                </article>
            `;
        }).join('');
    }

    function refreshDashboard() {
        fetch('/api/dashboard-stats.php', {
            credentials: 'same-origin',
            headers: { Accept: 'application/json' }
        })
            .then((res) => res.json())
            .then((data) => {
                if (!data || !data.ok || !data.data || !data.data.stats) return;

                const stats = data.data.stats;
                const byStatus = (stats.by_status && typeof stats.by_status === 'object') ? stats.by_status : {};
                const totalLeads = Number(stats.total_leads || 0);
                const qualified = Number(byStatus.qualificado || 0);
                const decided = Number(byStatus.decidido || 0);

                const revenueEl = document.getElementById('stat-revenue');
                if (revenueEl) revenueEl.innerText = formatBRL(stats.potential_revenue);

                const totalEl = document.getElementById('stat-total-leads');
                if (totalEl) totalEl.innerText = String(totalLeads);

                const qualEl = document.getElementById('stat-qualified');
                if (qualEl) qualEl.innerText = String(qualified);

                const decidedEl = document.getElementById('stat-decided');
                if (decidedEl) decidedEl.innerText = String(decided);

                const bar = document.getElementById('bar-qualified');
                if (bar) {
                    const pct = totalLeads > 0 ? Math.round((qualified / totalLeads) * 100) : 0;
                    bar.style.width = `${Math.max(0, Math.min(100, pct))}%`;
                }

                renderRecentLeads(stats.recent_leads || []);

                const updatedEl = document.getElementById('stats-updated');
                if (updatedEl) {
                    updatedEl.innerText = stats.updated_at ? `Atualizado: ${stats.updated_at}` : '--';
                }
            })
            .catch(() => {
                // Keep current values rendered on screen when API fails.
            });
    }

    refreshDashboard();
    window.setInterval(refreshDashboard, 30000);
</script>
</body>
</html>
