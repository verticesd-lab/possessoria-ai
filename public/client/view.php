<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/helpers.php';

$brand = get_branding();
$brandName = (string)($brand['name'] ?? 'POSSESSORIA-AI');
$brandLogo = (string)($brand['logo'] ?? '/assets/default-logo.png');
$brandFooter = (string)($brand['footer'] ?? 'Inteligencia Juridica Assistida');
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Portal do Cliente | <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></title>
  <meta name="theme-color" content="#0f172a" />

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: {
            display: ['Sora', 'sans-serif'],
            body: ['"DM Sans"', 'sans-serif']
          },
          colors: {
            brand: {
              50: '#ecfeff',
              100: '#cffafe',
              200: '#a5f3fc',
              300: '#67e8f9',
              400: '#22d3ee',
              500: '#06b6d4',
              600: '#0891b2',
              700: '#0e7490'
            },
            warm: {
              400: '#f59e0b',
              500: '#f97316',
              600: '#ea580c'
            }
          },
          keyframes: {
            rise: {
              '0%': { opacity: 0, transform: 'translateY(14px)' },
              '100%': { opacity: 1, transform: 'translateY(0)' }
            },
            drift: {
              '0%, 100%': { transform: 'translate3d(0, 0, 0)' },
              '50%': { transform: 'translate3d(0, -14px, 0)' }
            }
          },
          animation: {
            rise: 'rise .5s ease-out both',
            drift: 'drift 9s ease-in-out infinite'
          },
          boxShadow: {
            panel: '0 18px 60px rgba(2, 6, 23, .35)'
          }
        }
      }
    };
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Sora:wght@500;700&display=swap" rel="stylesheet" />

  <style>
    :root {
      --bg-a: #0b1220;
      --bg-b: #111827;
      --line: rgba(148, 163, 184, .22);
      --panel: rgba(15, 23, 42, .78);
    }
    body {
      font-family: "DM Sans", sans-serif;
      background: radial-gradient(1300px 500px at -10% -20%, rgba(34, 211, 238, .12), transparent 60%),
                  radial-gradient(900px 430px at 110% -10%, rgba(249, 115, 22, .10), transparent 55%),
                  linear-gradient(165deg, var(--bg-a), var(--bg-b));
    }
    .panel {
      background: var(--panel);
      border: 1px solid var(--line);
      backdrop-filter: blur(6px);
    }
    .fade-up {
      animation: rise .45s ease-out both;
    }
  </style>
</head>

<body class="min-h-screen text-slate-100">
  <div class="pointer-events-none fixed inset-0 overflow-hidden">
    <div class="absolute -left-20 top-24 h-64 w-64 rounded-full bg-brand-500/10 blur-3xl animate-drift"></div>
    <div class="absolute -right-24 top-10 h-72 w-72 rounded-full bg-warm-500/10 blur-3xl animate-drift" style="animation-delay:1.2s"></div>
  </div>

  <main class="relative mx-auto max-w-5xl px-4 py-5 sm:px-6 sm:py-8">
    <section class="panel animate-rise rounded-3xl p-4 shadow-panel sm:p-6">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
        <div>
          <div class="flex items-center gap-3">
            <img src="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo" class="h-8 w-auto" onerror="this.style.display='none';">
            <h2 class="font-display text-sm font-semibold text-brand-100"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></h2>
          </div>
          <h1 class="mt-2 font-display text-2xl sm:text-3xl">Status do Caso</h1>
          <p id="clientName" class="mt-1 text-base text-slate-300">Carregando dados...</p>
        </div>
        <div class="rounded-2xl border border-slate-700/70 bg-slate-900/55 px-4 py-3 text-right">
          <p class="text-[11px] uppercase tracking-[.2em] text-slate-400">Ãšltima atualizaÃ§Ã£o</p>
          <p id="lastUpdate" class="mt-1 text-sm font-medium text-slate-200">--</p>
        </div>
      </div>
    </section>

    <section class="panel mt-4 animate-rise rounded-3xl p-4 shadow-panel sm:p-6" style="animation-delay:.1s">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <p class="text-xs uppercase tracking-[.2em] text-slate-400">Andamento</p>
          <p id="statusLabel" class="mt-1 font-display text-lg">Aguardando atualizaÃ§Ã£o</p>
        </div>
        <div id="statusChip" class="rounded-full border border-brand-300/40 bg-brand-400/10 px-3 py-1 text-xs font-semibold text-brand-200">
          Em anÃ¡lise
        </div>
      </div>

      <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-800/80">
        <div id="statusBar" class="h-full rounded-full bg-gradient-to-r from-brand-400 to-warm-400 transition-all duration-500" style="width: 10%"></div>
      </div>

      <div id="statusSteps" class="mt-4 grid grid-cols-2 gap-2 text-xs sm:grid-cols-6"></div>
    </section>

    <section class="panel mt-4 animate-rise rounded-3xl p-4 shadow-panel sm:p-6" style="animation-delay:.18s">
      <div class="mb-4 flex items-center justify-between gap-3">
        <div>
          <p class="text-xs uppercase tracking-[.2em] text-slate-400">Linha do tempo</p>
          <h2 class="mt-1 font-display text-xl">AtualizaÃ§Ãµes pÃºblicas</h2>
        </div>
        <p id="timelineCount" class="rounded-full border border-slate-700 bg-slate-900/60 px-3 py-1 text-xs text-slate-300">
          0 itens
        </p>
      </div>

      <div id="timelineList" class="space-y-3">
        <div class="rounded-2xl border border-slate-800 bg-slate-900/35 px-4 py-5 text-sm text-slate-300">
          Carregando timeline...
        </div>
      </div>
    </section>

    <p class="mt-4 text-center text-xs text-slate-500">
      <?= htmlspecialchars($brandFooter, ENT_QUOTES, 'UTF-8') ?>
    </p>
  </main>

<script>
  const TOKEN = (new URLSearchParams(window.location.search).get('token') || '').trim();

  const STAGES = [
    { key: 'triagem_critica', label: 'Triagem' },
    { key: 'analise_provas', label: 'AnÃ¡lise' },
    { key: 'peticionamento_urgente', label: 'PetiÃ§Ã£o' },
    { key: 'audiencia_justificacao', label: 'AudiÃªncia' },
    { key: 'cumprimento_mandado', label: 'Cumprimento' },
    { key: 'pos_crise', label: 'ConcluÃ­do' }
  ];

  const STATUS_ALIASES = {
    triagem: 'triagem_critica',
    pos_crise_indicacao: 'pos_crise',
    encerrado: 'pos_crise',
    descartado: 'triagem_critica',
    sem_ia: 'triagem_critica'
  };

  const $ = (id) => document.getElementById(id);

  function escapeHtml(value) {
    return String(value ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;')
      .replaceAll("'", '&#039;');
  }

  function formatDateTime(value) {
    if (!value) return '--';
    const d = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(d.getTime())) return String(value);
    return new Intl.DateTimeFormat('pt-BR', {
      day: '2-digit',
      month: '2-digit',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    }).format(d);
  }

  function normalizeStatus(raw) {
    const key = String(raw || '').trim().toLowerCase();
    if (!key) return 'triagem_critica';
    return STATUS_ALIASES[key] || key;
  }

  function statusText(statusKey) {
    switch (statusKey) {
      case 'triagem_critica': return 'Triagem inicial do caso';
      case 'analise_provas': return 'AnÃ¡lise dos documentos';
      case 'peticionamento_urgente': return 'PreparaÃ§Ã£o da aÃ§Ã£o';
      case 'audiencia_justificacao': return 'Fase de audiÃªncia';
      case 'cumprimento_mandado': return 'ExecuÃ§Ã£o judicial';
      case 'pos_crise': return 'Caso em fase final';
      default: return 'AtualizaÃ§Ã£o em andamento';
    }
  }

  function renderStatusTracker(rawStatus) {
    const current = normalizeStatus(rawStatus);
    const idx = STAGES.findIndex(s => s.key === current);
    const activeIndex = idx >= 0 ? idx : 0;

    $('statusLabel').textContent = statusText(current);
    $('statusChip').textContent = STAGES[Math.min(activeIndex, STAGES.length - 1)].label;
    $('statusBar').style.width = `${Math.max(12, ((activeIndex + 1) / STAGES.length) * 100)}%`;

    $('statusSteps').innerHTML = STAGES.map((step, index) => {
      const done = index <= activeIndex;
      const cls = done
        ? 'border-brand-300/45 bg-brand-400/12 text-brand-100'
        : 'border-slate-700 bg-slate-900/35 text-slate-400';
      return `
        <div class="rounded-xl border px-3 py-2 ${cls}">
          <div class="text-[10px] uppercase tracking-[.18em]">${index + 1}</div>
          <div class="mt-1 font-semibold">${escapeHtml(step.label)}</div>
        </div>
      `;
    }).join('');
  }

  function messageCard(item, idx) {
    const out = String(item.direction || '').toLowerCase() === 'out';
    const accent = out
      ? 'border-brand-300/40 bg-brand-500/10'
      : 'border-warm-300/40 bg-warm-500/10';
    const who = out ? 'EscritÃ³rio' : 'Cliente';
    return `
      <article class="fade-up rounded-2xl border px-4 py-3 ${accent}" style="animation-delay:${Math.min(420, idx * 40)}ms">
        <div class="flex items-center justify-between gap-2">
          <p class="text-xs font-semibold uppercase tracking-[.16em] text-slate-300">${who}</p>
          <p class="text-xs text-slate-400">${escapeHtml(formatDateTime(item.created_at))}</p>
        </div>
        <p class="mt-2 whitespace-pre-wrap text-sm leading-relaxed text-slate-100">${escapeHtml(item.body || '')}</p>
      </article>
    `;
  }

  function eventTag(type) {
    const t = String(type || '').toLowerCase();
    if (t === 'ia_parecer_created') return 'Parecer inicial';
    if (t === 'lawyer_decision_created') return 'DecisÃ£o jurÃ­dica';
    if (t === 'status_changed' || t === 'status_change') return 'Status atualizado';
    if (t === 'checklist_completed') return 'Checklist concluÃ­do';
    return 'AtualizaÃ§Ã£o';
  }

  function eventCard(item, idx) {
    const type = String(item.event_type || '');
    const payload = (item.payload && typeof item.payload === 'object') ? item.payload : {};

    let content = '';
    if (type === 'ia_parecer_created') {
      const text = String(payload.parecer_preliminar || item.body || '').trim();
      content = `<p class="text-sm leading-relaxed text-slate-100 whitespace-pre-wrap">${escapeHtml(text)}</p>`;
    } else if (type === 'lawyer_decision_created') {
      const decisao = String(payload.decisao || item.body || 'DecisÃ£o registrada');
      const fundamento = String(payload.fundamentacao || payload.justificativa || '').trim();
      const advogado = String(payload.advogado || 'Advogado responsÃ¡vel');
      content = `
        <p class="text-sm font-semibold text-slate-100">${escapeHtml(decisao)}</p>
        ${fundamento ? `<p class="mt-2 text-sm leading-relaxed text-slate-300">${escapeHtml(fundamento)}</p>` : ''}
        <p class="mt-2 text-xs text-slate-400">ResponsÃ¡vel: ${escapeHtml(advogado)}</p>
      `;
    } else if (type === 'status_changed' || type === 'status_change') {
      const oldStatus = payload.old_status || payload.from || 'Anterior';
      const newStatus = payload.new_status || payload.to || 'Atual';
      content = `
        <div class="flex flex-wrap items-center gap-2 text-sm text-slate-200">
          <span class="rounded-full border border-slate-700 bg-slate-900/60 px-3 py-1">${escapeHtml(String(oldStatus))}</span>
          <span class="text-slate-500">â†’</span>
          <span class="rounded-full border border-brand-300/45 bg-brand-500/10 px-3 py-1">${escapeHtml(String(newStatus))}</span>
        </div>
      `;
    } else {
      content = `<p class="text-sm text-slate-200">${escapeHtml(item.body || 'AtualizaÃ§Ã£o registrada.')}</p>`;
    }

    return `
      <article class="fade-up rounded-2xl border border-slate-700 bg-slate-900/40 px-4 py-3" style="animation-delay:${Math.min(420, idx * 40)}ms">
        <div class="flex items-center justify-between gap-2">
          <p class="rounded-full border border-slate-700 bg-slate-950/60 px-2.5 py-1 text-[11px] font-semibold text-slate-300">${escapeHtml(eventTag(type))}</p>
          <p class="text-xs text-slate-400">${escapeHtml(formatDateTime(item.created_at))}</p>
        </div>
        <div class="mt-3">${content}</div>
      </article>
    `;
  }

  function renderTimeline(items) {
    $('timelineCount').textContent = `${items.length} ${items.length === 1 ? 'item' : 'itens'}`;

    if (!items.length) {
      $('timelineList').innerHTML = `
        <div class="rounded-2xl border border-slate-800 bg-slate-900/35 px-4 py-5 text-sm text-slate-300">
          Ainda nÃ£o hÃ¡ atualizaÃ§Ãµes pÃºblicas para este caso.
        </div>
      `;
      $('lastUpdate').textContent = '--';
      return;
    }

    $('lastUpdate').textContent = formatDateTime(items[items.length - 1].created_at);
    $('timelineList').innerHTML = items.map((item, idx) => {
      return item.kind === 'message' ? messageCard(item, idx) : eventCard(item, idx);
    }).join('');
  }

  function showError(message) {
    $('clientName').textContent = 'NÃ£o foi possÃ­vel acessar este portal.';
    $('statusLabel').textContent = 'Acesso indisponÃ­vel';
    $('statusChip').textContent = 'Erro';
    $('timelineList').innerHTML = `
      <div class="rounded-2xl border border-rose-500/40 bg-rose-500/10 px-4 py-5 text-sm text-rose-100">
        ${escapeHtml(message)}
      </div>
    `;
  }

  async function loadPortal() {
    if (TOKEN.length < 10) {
      showError('Link invÃ¡lido. Solicite um novo link ao escritÃ³rio.');
      return;
    }

    try {
      const res = await fetch(`/api/client-timeline.php?token=${encodeURIComponent(TOKEN)}&limit=600`, {
        headers: { 'Accept': 'application/json' }
      });
      const json = await res.json();

      if (!res.ok || !json.ok) {
        throw new Error(json.error || 'NÃ£o foi possÃ­vel carregar as informaÃ§Ãµes.');
      }

      const data = json.data || {};
      $('clientName').textContent = data.lead_name ? `Cliente: ${data.lead_name}` : 'Cliente';
      renderStatusTracker(data.status || '');
      renderTimeline(Array.isArray(data.items) ? data.items : []);
    } catch (err) {
      showError(err?.message || 'Falha de conexÃ£o.');
    }
  }

  loadPortal();
</script>
</body>
</html>

