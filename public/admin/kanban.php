<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../includes/helpers.php';

if (empty($_SESSION['admin_logged_in'])) {
  header('Location: /admin/login.php');
  exit;
}

$csrf = (string)($_SESSION['csrf'] ?? '');
?>
<!doctype html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Kanban | POSSESSORIA.AI</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <style>
    body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;}
    .glass { background: linear-gradient(145deg, rgba(2,6,23,.7), rgba(15,23,42,.55)); border:1px solid rgba(51,65,85,.6); backdrop-filter: blur(10px); }
    .pulse-urgent { box-shadow: 0 0 0 rgba(239,68,68,.0); animation: pulse 1.3s infinite; }
    @keyframes pulse { 0%{box-shadow:0 0 0 0 rgba(239,68,68,.35)} 70%{box-shadow:0 0 0 14px rgba(239,68,68,0)} 100%{box-shadow:0 0 0 0 rgba(239,68,68,0)} }
  </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
  <div class="mx-auto max-w-[1600px] px-4 py-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full border border-slate-800 bg-slate-900/60 px-4 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-300">
          Gestão de Crise • Kanban Jurídico
        </div>
        <h1 class="mt-3 text-2xl font-semibold">POSSESSORIA.AI — Painel</h1>
        <p class="mt-1 text-sm text-slate-400">Arraste cards para atualizar o status operacional.</p>
      </div>

      <div class="flex items-center gap-3">
        <div class="glass rounded-full px-4 py-2 text-xs text-slate-300">
          <span class="text-slate-400">CSRF:</span> ok
        </div>
        <a href="/admin/logout.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
        <a href="/admin/inbox.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
         Inbox
        </a>
 
        Sair
        </a>
      </div>
    </header>

    <div class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="glass rounded-2xl p-4 w-full sm:max-w-2xl">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.25em] text-slate-400">Filtro rápido</p>
            <p class="mt-1 text-sm text-slate-300">Pesquise por nome, cidade, telefone ou ID.</p>
          </div>
          <input id="search" class="w-full sm:w-80 rounded-2xl border border-slate-800 bg-slate-900/50 px-4 py-3 outline-none focus:ring-2 focus:ring-sky-500" placeholder="Ex: Cáceres, 4, (11)..." />
        </div>
      </div>

      <div id="stats" class="glass rounded-2xl p-4 text-sm text-slate-300 w-full sm:max-w-md">
        Carregando…
      </div>
    </div>

    <!-- Kanban -->
    <main class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-6">
      <?php
        $cols = [
          ['key'=>'triagem_critica','title'=>'Triagem Crítica'],
          ['key'=>'analise_provas','title'=>'Análise de Provas'],
          ['key'=>'peticionamento_urgente','title'=>'Peticionamento Urgente'],
          ['key'=>'audiencia_justificacao','title'=>'Audiência de Justificação'],
          ['key'=>'cumprimento_mandado','title'=>'Cumprimento de Mandado'],
          ['key'=>'pos_crise','title'=>'Pós-crise / Indicação'],
        ];
        foreach ($cols as $c):
      ?>
      <section class="glass rounded-3xl p-4 min-h-[70vh] flex flex-col">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-slate-100"><?= htmlspecialchars($c['title'], ENT_QUOTES, 'UTF-8') ?></h2>
          <span class="text-xs text-slate-400" id="count-<?= htmlspecialchars($c['key'], ENT_QUOTES, 'UTF-8') ?>">0</span>
        </div>
        <div class="mt-3 h-px bg-slate-800"></div>
        <div class="mt-4 flex-1 space-y-3" data-col="<?= htmlspecialchars($c['key'], ENT_QUOTES, 'UTF-8') ?>"></div>
      </section>
      <?php endforeach; ?>
    </main>
  </div>

  <!-- Modal -->
  <div id="modalBackdrop" class="hidden fixed inset-0 bg-black/60 z-50 p-4">
    <!-- IMPORTANTE: max-height + scroll interno -->
    <div id="modalBox" class="mx-auto max-w-4xl glass rounded-3xl p-6 sm:p-8 max-h-[90vh] overflow-y-auto">
      <div class="flex items-start justify-between gap-4">
        <div>
          <p class="text-xs uppercase tracking-[0.25em] text-slate-400">Detalhes do Lead</p>
          <h3 id="mTitle" class="mt-2 text-xl font-semibold">—</h3>
          <p id="mSub" class="mt-1 text-sm text-slate-400">—</p>
        </div>
        <button id="modalClose" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold hover:border-slate-500">Fechar</button>
      </div>

      <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <div class="glass rounded-2xl p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Contato</p>
          <div class="mt-3 text-sm text-slate-200 space-y-2">
            <div><span class="text-slate-400">Telefone:</span> <span id="mTel">—</span></div>
            <div><span class="text-slate-400">Email:</span> <span id="mEmail">—</span></div>
          </div>
          <div class="mt-4 flex flex-wrap gap-2">
            <button id="mCopy" class="rounded-full bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">Copiar resumo</button>
            <a id="mWhats" href="#" target="_blank" rel="noopener" class="rounded-full bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">WhatsApp</a>
          </div>
        </div>

        <div class="glass rounded-2xl p-4">
          <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Contexto</p>
          <div class="mt-3 text-sm text-slate-200 space-y-2">
            <div><span class="text-slate-400">Tipo:</span> <span id="mTipo">—</span></div>
            <div><span class="text-slate-400">Situação:</span> <span id="mSit">—</span></div>
            <div><span class="text-slate-400">Cidade/UF:</span> <span id="mCidade">—</span></div>
            <div><span class="text-slate-400">Data:</span> <span id="mData">—</span></div>
            <div><span class="text-slate-400">Força:</span> <span id="mForca">—</span></div>
            <div><span class="text-slate-400">Urgência:</span> <span id="mUrg">—</span></div>
            <div><span class="text-slate-400">Risco imediato:</span> <span id="mRisco">—</span></div>
          </div>
        </div>

        <!-- PASSO 10.4 + 10.5: Qualificação + Recalcular -->
        <div class="glass rounded-2xl p-4 sm:col-span-2">
          <div class="flex items-center justify-between gap-3">
            <div>
              <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Qualificação</p>
              <p class="mt-1 text-sm text-slate-300">Score, nível e sugestão de status (heurística/IA).</p>
            </div>

            <div class="flex items-center gap-2">
              <span id="mQualWhen" class="text-xs text-slate-500"></span>
              <button id="mRecalcQual" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500">
                Recalcular
              </button>
            </div>
          </div>

          <div id="mQualBox" class="mt-4 text-sm text-slate-200">
            <div class="text-slate-400">—</div>
          </div>

          <div class="mt-4 flex flex-wrap gap-2">
            <button id="mApplySuggested" class="rounded-full bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400">
              Aplicar status sugerido
            </button>
            <span id="mQualStatus" class="text-xs text-slate-400"></span>
          </div>
        </div>

        <div class="glass rounded-2xl p-4 sm:col-span-2">
          <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Relato</p>
          <pre id="mRelato" class="mt-3 whitespace-pre-wrap text-sm text-slate-200">—</pre>
        </div>

        <div class="glass rounded-2xl p-4 sm:col-span-2">
          <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Provas</p>
          <div id="mProvas" class="mt-3 flex flex-wrap gap-2 text-sm">—</div>
        </div>

        <!-- Timeline + Nota -->
        <div class="glass rounded-2xl p-4 sm:col-span-2">
          <div class="flex items-center justify-between gap-3">
            <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Histórico (Timeline)</p>
            <button id="mReloadEvents" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500">
              Recarregar
            </button>
          </div>

          <div id="mTimeline" class="mt-4 space-y-2 text-sm text-slate-200">
            <div class="text-slate-400">Carregando…</div>
          </div>

          <div class="mt-5">
            <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Nota interna</p>
            <textarea id="mNote" rows="3" class="mt-2 w-full rounded-2xl border border-slate-800 bg-slate-900/50 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-sky-500" placeholder="Ex: cliente enviou BO via WhatsApp, prioridade alta..."></textarea>
            <div class="mt-3 flex items-center gap-2">
              <button id="mAddNote" class="rounded-full bg-sky-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-sky-400">
                Salvar nota
              </button>
              <span id="mNoteStatus" class="text-xs text-slate-400"></span>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

<script>
  const CSRF = <?= json_encode($csrf) ?>;
  const searchEl = document.getElementById('search');
  const statsEl = document.getElementById('stats');

  const columns = [
    'triagem_critica',
    'analise_provas',
    'peticionamento_urgente',
    'audiencia_justificacao',
    'cumprimento_mandado',
    'pos_crise'
  ];

  let ALL = [];
  let CURRENT_LEAD_ID = 0;

    const URL_LEAD_ID = (() => {
    try {
      const u = new URL(window.location.href);
      const v = u.searchParams.get('lead_id');
      return v ? parseInt(v, 10) : 0;
    } catch { return 0; }
  })();


  // Qualificação (estado local do modal)
  let CURRENT_QUAL = null; // payload do último qualification
  let CURRENT_SUGGESTED_STATUS = null;

  const niceSituacao = (v) => {
    const map = { esbulho:'Esbulho', turbacao:'Turbação (perturbação)', ameaca:'Ameaça' };
    return map[v] || (v || '—');
  };

  const badge = (text, kind='slate') => {
    const styles = {
      slate:'bg-slate-900/60 border-slate-700 text-slate-200',
      red:'bg-red-950/40 border-red-800 text-red-200',
      yellow:'bg-yellow-950/40 border-yellow-800 text-yellow-200',
      emerald:'bg-emerald-950/40 border-emerald-800 text-emerald-200',
      sky:'bg-sky-950/40 border-sky-800 text-sky-200',
    };
    const cls = styles[kind] || styles.slate;
    return `<span class="inline-flex items-center rounded-full border px-3 py-1 text-xs ${cls}">${escapeHtml(text)}</span>`;
  };

  const formatDate = (iso) => {
    if (!iso) return '—';
    const s = String(iso).slice(0,10);
    const [y,m,d] = s.split('-');
    if (!y||!m||!d) return s;
    return `${d}/${m}/${y}`;
  };

  const formatDateTime = (dt) => {
    if (!dt) return '—';
    const s = String(dt).replace('T',' ');
    const [date, time] = s.split(' ');
    return `${formatDate(date)} ${time ? time.slice(0,5) : ''}`.trim();
  };

  const isUrgentPulse = (lead) => {
    const forca = (lead.status_forca || '').toLowerCase();
    const risco = (lead.risco_imediato_raw || '').toLowerCase();
    return (forca === 'forca_nova') || (risco === 'sim');
  };

  function escapeHtml(str) {
    return String(str ?? '')
      .replaceAll('&','&amp;')
      .replaceAll('<','&lt;')
      .replaceAll('>','&gt;')
      .replaceAll('"','&quot;')
      .replaceAll("'","&#039;");
  }

  function normalizeStatus(status) {
    const s = String(status || '').trim().toLowerCase();
    if (!s) return 'triagem_critica';
    if (s === 'triagem') return 'triagem_critica';

    const map = {
      'triagem_critica': 'triagem_critica',
      'triagem-crítica': 'triagem_critica',
      'triagem critica': 'triagem_critica',

      'analise_provas': 'analise_provas',
      'análise_de_provas': 'analise_provas',
      'analise de provas': 'analise_provas',

      'peticionamento_urgente': 'peticionamento_urgente',
      'peticionamento': 'peticionamento_urgente',

      'audiencia_justificacao': 'audiencia_justificacao',
      'audiencia de justificacao': 'audiencia_justificacao',

      'cumprimento_mandado': 'cumprimento_mandado',
      'cumprimento de mandado': 'cumprimento_mandado',

      'pos_crise': 'pos_crise',
      'pós-crise': 'pos_crise',
      'pos-crise': 'pos_crise',
      'indicacao': 'pos_crise'
    };

    return map[s] || 'triagem_critica';
  }

  // ========= PASSO 10.4/10.5: helpers de qualificação =========
  function niceNivel(nivel) {
    const n = String(nivel || '').toLowerCase();
    const map = { critico:'Crítico', alto:'Alto', medio:'Médio', baixo:'Baixo' };
    return map[n] || (nivel || '—');
  }

  function niceStatusKanban(st) {
    const s = String(st || '').toLowerCase();
    const map = {
      triagem_critica: 'Triagem Crítica',
      analise_provas: 'Análise de Provas',
      peticionamento_urgente: 'Peticionamento Urgente',
      audiencia_justificacao: 'Audiência de Justificação',
      cumprimento_mandado: 'Cumprimento de Mandado',
      pos_crise: 'Pós-crise / Indicação',
    };
    return map[s] || (st || '—');
  }

  function qualNivelColor(nivel) {
    const n = String(nivel || '').toLowerCase();
    if (n === 'critico') return 'red';
    if (n === 'alto') return 'yellow';
    if (n === 'medio') return 'sky';
    return 'slate';
  }

  function renderQualificacao(qualification_last) {
    const whenEl = document.getElementById('mQualWhen');
    const box = document.getElementById('mQualBox');
    const statusEl = document.getElementById('mQualStatus');

    CURRENT_QUAL = null;
    CURRENT_SUGGESTED_STATUS = null;

    whenEl.textContent = '';
    statusEl.textContent = '';

    if (!qualification_last || !qualification_last.payload) {
      box.innerHTML = `<div class="text-slate-400">Sem qualificação ainda.</div>`;
      return;
    }

    const payload = qualification_last.payload || {};
    CURRENT_QUAL = payload;
    CURRENT_SUGGESTED_STATUS = payload.suggested_status || null;

    const score = (payload.score ?? '—');
    const nivel = niceNivel(payload.nivel);
    const suggested = payload.suggested_status ? niceStatusKanban(payload.suggested_status) : '—';
    const breakdown = payload.breakdown || {};

    whenEl.textContent = qualification_last.created_at ? formatDateTime(qualification_last.created_at) : '';

    const bScore = badge(`Score: ${score}`, 'emerald');
    const bNivel = badge(`Nível: ${nivel}`, qualNivelColor(payload.nivel));
    const bSug = badge(`Sugestão: ${suggested}`, 'sky');

    const parts = [];
    for (const k of ['forca','dias','urgencia','risco','situacao']) {
      if (typeof breakdown[k] !== 'undefined') parts.push(`${k}: ${breakdown[k]}`);
    }

    box.innerHTML = `
      <div class="flex flex-wrap gap-2">
        ${bScore}
        ${bNivel}
        ${bSug}
      </div>

      <div class="mt-3 rounded-2xl border border-slate-800 bg-slate-900/40 px-4 py-3">
        <div class="text-xs uppercase tracking-[0.2em] text-slate-400">Detalhamento</div>
        <div class="mt-2 text-sm text-slate-200">
          ${parts.length ? escapeHtml(parts.join(' • ')) : '<span class="text-slate-400">—</span>'}
        </div>
      </div>
    `;
  }
  // ========= fim 10.4/10.5 =========

  function cardHtml(lead) {
    const forca = lead.status_forca === 'forca_nova' ? badge('FORÇA NOVA', 'red')
               : lead.status_forca === 'forca_velha' ? badge('FORÇA VELHA', 'yellow')
               : badge('FORÇA —', 'slate');

    const urg = lead.urgencia_raw ? badge(`Urgência: ${lead.urgencia_raw}`, lead.urgencia_raw === 'alta' ? 'red' : (lead.urgencia_raw === 'media' ? 'yellow' : 'slate'))
               : badge('Urgência: —','slate');

    const risco = lead.risco_imediato_raw ? badge(`Risco: ${lead.risco_imediato_raw}`, lead.risco_imediato_raw === 'sim' ? 'red' : 'slate')
               : badge('Risco: —','slate');

    const pulse = isUrgentPulse(lead) ? 'pulse-urgent' : '';

    return `
      <article class="glass rounded-2xl p-4 cursor-pointer hover:border-sky-500/40 transition ${pulse}"
               data-id="${lead.id}">
        <div class="flex items-start justify-between gap-3">
          <div>
            <div class="text-sm font-semibold text-slate-100">${escapeHtml(lead.nome || 'Sem nome')} <span class="text-slate-500 font-normal">#${lead.id}</span></div>
            <div class="mt-1 text-xs text-slate-400">${escapeHtml(lead.cidade_uf || '—')} • ${escapeHtml(lead.tipo_imovel || '—')}</div>
          </div>
          <div class="text-xs text-slate-500">${formatDate(lead.created_at)}</div>
        </div>

        <div class="mt-3 text-sm text-slate-200">
          <span class="text-slate-400">Situação:</span> ${escapeHtml(niceSituacao(lead.situacao))}
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
          ${forca}
          ${urg}
          ${risco}
        </div>
      </article>
    `;
  }

  function render() {
    columns.forEach(c => {
      const el = document.querySelector(`[data-col="${c}"]`);
      if (el) el.innerHTML = '';
    });

    const q = (searchEl.value || '').trim().toLowerCase();
    let filtered = ALL;

    if (q) {
      filtered = ALL.filter(l => {
        const hay = [
          l.id,
          l.nome,
          l.cidade_uf,
          l.telefone,
        ].join(' ').toLowerCase();
        return hay.includes(q);
      });
    }

    const counts = {};
    columns.forEach(c => counts[c] = 0);

    filtered.forEach(lead => {
      const st = normalizeStatus(lead.status_kanban);
      counts[st]++;

      const col = document.querySelector(`[data-col="${st}"]`);
      if (col) col.insertAdjacentHTML('beforeend', cardHtml(lead));
    });

    columns.forEach(c => {
      const el = document.getElementById(`count-${c}`);
      if (el) el.textContent = counts[c] || 0;
    });

    const total = filtered.length;
    const urgent = filtered.filter(isUrgentPulse).length;

    statsEl.innerHTML = `
      <div class="flex items-center justify-between">
        <div>
          <div class="text-xs uppercase tracking-[0.2em] text-slate-400">Resumo</div>
          <div class="mt-1 text-sm text-slate-200">Total: <span class="font-semibold">${total}</span> • Urgentes: <span class="font-semibold">${urgent}</span></div>
        </div>
        <div class="text-xs text-slate-500">Atualiza ao recarregar</div>
      </div>
    `;
  }

  async function loadLeads() {
    const res = await fetch('/api/leads.php', { headers: { 'Accept': 'application/json' } });
    const json = await res.json().catch(() => ({}));
    if (!res.ok || !json.ok) throw new Error(json.error || 'Falha ao carregar leads');

    return (json.data?.leads || []).map(l => ({
      ...l,
      status_kanban: normalizeStatus(l.status_kanban)
    }));
  }

  async function Rj(url, opts={}) {
    const r = await fetch(url, opts);
    const txt = await r.text();
    let j = {};
    try { j = JSON.parse(txt || '{}'); } catch {
      throw new Error('Resposta inválida (não-JSON) em ' + url + '. Trecho: ' + txt.slice(0,160));
    }
    if (!r.ok || !j.ok) throw new Error(j.error || 'Erro');
    return j;
  }

  async function Rpost(url, body) {
    return Rj(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': CSRF
      },
      body: JSON.stringify(body)
    });
  }

  async function Rget(url) {
    return Rj(url, { headers: { 'Accept': 'application/json' } });
  }

  async function RLead(id) {
    const j = await Rget(`/api/lead.php?id=${encodeURIComponent(id)}`);
    return j.data?.lead;
  }

  async function REvents(leadId) {
    const j = await Rget(`/api/lead-events.php?lead_id=${encodeURIComponent(leadId)}&limit=80`);
    return j.data?.events || [];
  }

  // PASSO 10.5: recalcular qualificação via API
  async function RQualify(leadId) {
    const j = await Rpost('/api/qualify.php', { lead_id: leadId });
    return j.data || {};
  }

  function parsePayload(payloadJson) {
    if (!payloadJson) return null;
    try { return JSON.parse(payloadJson); } catch { return null; }
  }

  function niceEventLabel(type) {
    const map = {
      lead_created: 'Lead criado',
      status_change: 'Mudança de status',
      note: 'Nota interna',
      qualification: 'Qualificação',
      system: 'Sistema'
    };
    return map[type] || type || 'Evento';
  }

  function renderTimeline(events) {
    const wrap = document.getElementById('mTimeline');
    if (!Array.isArray(events) || events.length === 0) {
      wrap.innerHTML = `<div class="text-slate-400">Sem eventos.</div>`;
      return;
    }

    wrap.innerHTML = events.map(ev => {
      const payload = parsePayload(ev.payload_json) || {};
      const when = formatDateTime(ev.created_at);
      const title = niceEventLabel(ev.event_type);

      let detail = '';
      if (ev.event_type === 'status_change') {
        const oldS = payload.old_status || payload.old || payload.from || '—';
        const newS = payload.new_status || payload.new || payload.to || '—';
        detail = `<div class="text-slate-300">De <span class="font-semibold">${escapeHtml(oldS)}</span> → <span class="font-semibold">${escapeHtml(newS)}</span></div>`;
      } else if (ev.event_type === 'note') {
        const msg = payload.message || payload.note || '';
        const who = payload.admin_user ? ` • ${escapeHtml(payload.admin_user)}` : '';
        detail = `<div class="text-slate-300 whitespace-pre-wrap">${escapeHtml(msg)}<span class="text-slate-500">${who}</span></div>`;
      } else if (ev.event_type === 'qualification') {
        // mostra resumo enxuto
        const score = payload.score ?? '—';
        const nivel = niceNivel(payload.nivel);
        const sug = payload.suggested_status ? niceStatusKanban(payload.suggested_status) : '—';
        detail = `<div class="text-slate-300">Score <span class="font-semibold">${escapeHtml(String(score))}</span> • ${escapeHtml(nivel)} • Sugestão: <span class="font-semibold">${escapeHtml(sug)}</span></div>`;
      } else if (payload && Object.keys(payload).length) {
        detail = `<div class="text-slate-400 text-xs">${escapeHtml(JSON.stringify(payload))}</div>`;
      }

      return `
        <div class="rounded-2xl border border-slate-800 bg-slate-900/40 px-4 py-3">
          <div class="flex items-center justify-between gap-3">
            <div class="text-sm font-semibold text-slate-100">${escapeHtml(title)}</div>
            <div class="text-xs text-slate-500">${escapeHtml(when)}</div>
          </div>
          ${detail ? `<div class="mt-2">${detail}</div>` : ``}
        </div>
      `;
    }).join('');
  }

  async function reloadTimeline() {
    const wrap = document.getElementById('mTimeline');
    wrap.innerHTML = `<div class="text-slate-400">Carregando…</div>`;
    const events = await REvents(CURRENT_LEAD_ID);
    renderTimeline(events);
  }

  function initSortable() {
    columns.forEach(colKey => {
      const el = document.querySelector(`[data-col="${colKey}"]`);
      if (!el) return;

      new Sortable(el, {
        group: 'kanban',
        animation: 150,
        ghostClass: 'opacity-50',
        onEnd: async (evt) => {
          const item = evt.item;
          const id = parseInt(item?.dataset?.id || '0', 10);
          const newCol = evt.to?.dataset?.col;
          if (!id || !newCol) return;

          try {
            await Rpost('/api/update-status.php', { id, status_kanban: newCol });
            const idx = ALL.findIndex(x => Number(x.id) === id);
            if (idx >= 0) ALL[idx].status_kanban = newCol;
            render();
          } catch (e) {
            alert(String(e.message || e));
            try { ALL = await loadLeads(); render(); } catch {}
          }
        }
      });
    });
  }

  const modalBackdrop = document.getElementById('modalBackdrop');
  const modalClose = document.getElementById('modalClose');
  const mReloadEvents = document.getElementById('mReloadEvents');

  const mAddNote = document.getElementById('mAddNote');
  const mNote = document.getElementById('mNote');
  const mNoteStatus = document.getElementById('mNoteStatus');

  // PASSO 10.5 (botões)
  const mRecalcQual = document.getElementById('mRecalcQual');
  const mApplySuggested = document.getElementById('mApplySuggested');
  const mQualStatus = document.getElementById('mQualStatus');

  function openModal() {
    modalBackdrop.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    const modalBox = document.getElementById('modalBox');
    if (modalBox) modalBox.scrollTop = 0;
  }

  function closeModal() {
    modalBackdrop.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }

  modalClose.addEventListener('click', closeModal);
  modalBackdrop.addEventListener('click', (e) => { if (e.target === modalBackdrop) closeModal(); });

  mReloadEvents.addEventListener('click', async () => {
    if (!CURRENT_LEAD_ID) return;
    try { await reloadTimeline(); } catch (e) { alert(e.message || String(e)); }
  });

  // PASSO 10.5: recalcular qualificação
  mRecalcQual.addEventListener('click', async () => {
    if (!CURRENT_LEAD_ID) return;

    mRecalcQual.disabled = true;
    mRecalcQual.classList.add('opacity-60','cursor-not-allowed');
    mQualStatus.textContent = 'Recalculando…';

    try {
      const data = await RQualify(CURRENT_LEAD_ID);
      // API vai retornar: { qualification_last: { payload, created_at }, updated?: true }
      renderQualificacao(data.qualification_last || null);
      mQualStatus.textContent = 'Qualificação atualizada.';
      await reloadTimeline();

      // (Opcional) atualiza lista do Kanban para refletir status/força/dias recalculados
      try { ALL = await loadLeads(); render(); } catch {}

      setTimeout(() => { mQualStatus.textContent = ''; }, 1200);
    } catch (e) {
      mQualStatus.textContent = '';
      alert(e.message || String(e));
    } finally {
      mRecalcQual.disabled = false;
      mRecalcQual.classList.remove('opacity-60','cursor-not-allowed');
    }
  });

  // PASSO 10.5: aplicar status sugerido no Kanban
  mApplySuggested.addEventListener('click', async () => {
    if (!CURRENT_LEAD_ID) return;

    const suggested = CURRENT_SUGGESTED_STATUS ? normalizeStatus(CURRENT_SUGGESTED_STATUS) : '';
    if (!suggested) {
      mQualStatus.textContent = 'Sem sugestão disponível.';
      return;
    }

    mApplySuggested.disabled = true;
    mApplySuggested.classList.add('opacity-60','cursor-not-allowed');
    mQualStatus.textContent = 'Aplicando status…';

    try {
      await Rpost('/api/update-status.php', { id: CURRENT_LEAD_ID, status_kanban: suggested });
      mQualStatus.textContent = 'Status aplicado.';

      // atualiza lista/board
      const idx = ALL.findIndex(x => Number(x.id) === Number(CURRENT_LEAD_ID));
      if (idx >= 0) ALL[idx].status_kanban = suggested;
      render();

      await reloadTimeline();
      setTimeout(() => { mQualStatus.textContent = ''; }, 1200);
    } catch (e) {
      mQualStatus.textContent = '';
      alert(e.message || String(e));
    } finally {
      mApplySuggested.disabled = false;
      mApplySuggested.classList.remove('opacity-60','cursor-not-allowed');
    }
  });

  mAddNote.addEventListener('click', async () => {
    if (!CURRENT_LEAD_ID) return;
    const msg = (mNote.value || '').trim();
    if (!msg) { mNoteStatus.textContent = 'Digite uma nota antes de salvar.'; return; }

    mAddNote.disabled = true;
    mAddNote.classList.add('opacity-60','cursor-not-allowed');
    mNoteStatus.textContent = 'Salvando…';

    try {
      await Rpost('/api/add-note.php', { lead_id: CURRENT_LEAD_ID, message: msg });
      mNote.value = '';
      mNoteStatus.textContent = 'Nota salva.';
      await reloadTimeline();
      setTimeout(() => { mNoteStatus.textContent = ''; }, 1200);
    } catch (e) {
      mNoteStatus.textContent = '';
      alert(e.message || String(e));
    } finally {
      mAddNote.disabled = false;
      mAddNote.classList.remove('opacity-60','cursor-not-allowed');
    }
  });

  document.addEventListener('click', async (e) => {
    const card = e.target.closest('article[data-id]');
    if (!card) return;

    const id = parseInt(card.dataset.id || '0', 10);
    if (!id) return;

    try {
      const lead = await RLead(id);
      CURRENT_LEAD_ID = id;

      document.getElementById('mTitle').textContent = `${lead.nome || 'Sem nome'} #${lead.id}`;
      document.getElementById('mSub').textContent = `Criado em: ${formatDateTime(lead.created_at)} • Status: ${normalizeStatus(lead.status_kanban)}`;

      document.getElementById('mTel').textContent = lead.telefone || '—';
      document.getElementById('mEmail').textContent = lead.email || '—';

      document.getElementById('mTipo').textContent = lead.tipo_imovel || '—';
      document.getElementById('mSit').textContent = niceSituacao(lead.situacao);
      document.getElementById('mCidade').textContent = lead.cidade_uf || '—';
      document.getElementById('mData').textContent = lead.data_fato ? formatDate(lead.data_fato) : '—';
      document.getElementById('mForca').textContent = lead.status_forca ? String(lead.status_forca).replace('forca_', 'FORÇA ') : '—';
      document.getElementById('mUrg').textContent = lead.urgencia_raw || '—';
      document.getElementById('mRisco').textContent = lead.risco_imediato_raw || '—';

      // PASSO 10.4: renderiza qualificação já no open do modal
      renderQualificacao(lead.qualification_last || null);

      document.getElementById('mRelato').textContent = lead.relato || '—';

      const provasWrap = document.getElementById('mProvas');
      provasWrap.innerHTML = '';
      let provas = [];
      try { if (lead.provas_json) provas = JSON.parse(lead.provas_json); } catch {}
      if (!Array.isArray(provas) || provas.length === 0) {
        provasWrap.innerHTML = `<span class="text-slate-400 text-sm">—</span>`;
      } else {
        provasWrap.innerHTML = provas.map(p => badge(p, 'sky')).join(' ');
      }

      const msg = [
        `Olá, sou ${lead.nome || '—'}.`,
        `Caso possessório: ${lead.tipo_imovel || '—'} • ${niceSituacao(lead.situacao)}.`,
        `Cidade/UF: ${lead.cidade_uf || '—'}.`,
        `Data do fato: ${lead.data_fato ? formatDate(lead.data_fato) : '—'}.`,
        `ID: ${lead.id}.`
      ].join('\n');

      const OFFICE_WA = '5511999999999';
      document.getElementById('mWhats').href = `https://wa.me/${OFFICE_WA}?text=${encodeURIComponent(msg)}`;

      document.getElementById('mCopy').onclick = async () => {
        await navigator.clipboard.writeText(msg + `\n\nRelato:\n${lead.relato || '—'}`);
        alert('Resumo copiado!');
      };

      mNoteStatus.textContent = '';
      mNote.value = '';
      await reloadTimeline();

      openModal();
    } catch (err) {
      alert(err?.message || 'Erro ao abrir lead');
    }
  });

  searchEl.addEventListener('input', render);

  (async () => {
    try {
      ALL = await loadLeads();
      render();
      initSortable();
            // 11.4: se vier do inbox com ?lead_id=, abre modal automático
      if (URL_LEAD_ID && URL_LEAD_ID > 0) {
        const exists = ALL.some(x => Number(x.id) === Number(URL_LEAD_ID));
        if (exists) {
          // simula click no card do lead
          const el = document.querySelector(`article[data-id="${URL_LEAD_ID}"]`);
          if (el) el.click();
        } else {
          // fallback: tenta abrir mesmo sem estar renderizado
          try {
            const lead = await RLead(URL_LEAD_ID);
            CURRENT_LEAD_ID = URL_LEAD_ID;

            document.getElementById('mTitle').textContent = `${lead.nome || 'Sem nome'} #${lead.id}`;
            document.getElementById('mSub').textContent = `Criado em: ${formatDateTime(lead.created_at)} • Status: ${normalizeStatus(lead.status_kanban)}`;

            document.getElementById('mTel').textContent = lead.telefone || '—';
            document.getElementById('mEmail').textContent = lead.email || '—';

            document.getElementById('mTipo').textContent = lead.tipo_imovel || '—';
            document.getElementById('mSit').textContent = niceSituacao(lead.situacao);
            document.getElementById('mCidade').textContent = lead.cidade_uf || '—';
            document.getElementById('mData').textContent = lead.data_fato ? formatDate(lead.data_fato) : '—';
            document.getElementById('mForca').textContent = lead.status_forca ? String(lead.status_forca).replace('forca_', 'FORÇA ') : '—';
            document.getElementById('mUrg').textContent = lead.urgencia_raw || '—';
            document.getElementById('mRisco').textContent = lead.risco_imediato_raw || '—';

            document.getElementById('mRelato').textContent = lead.relato || '—';

            const provasWrap = document.getElementById('mProvas');
            provasWrap.innerHTML = '';
            let provas = [];
            try { if (lead.provas_json) provas = JSON.parse(lead.provas_json); } catch {}
            if (!Array.isArray(provas) || provas.length === 0) {
              provasWrap.innerHTML = `<span class="text-slate-400 text-sm">—</span>`;
            } else {
              provasWrap.innerHTML = provas.map(p => badge(p, 'sky')).join(' ');
            }

            mNoteStatus.textContent = '';
            mNote.value = '';
            await reloadTimeline();
            openModal();
          } catch {}
        }
      }

    } catch (e) {
      statsEl.innerHTML = `<span class="text-red-300">Erro: ${escapeHtml(e.message || String(e))}</span>`;
    }
  })();
</script>
</body>
</html>
