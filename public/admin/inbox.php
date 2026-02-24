<?php
declare(strict_types=1);

session_start();
require_once __DIR__ . '/../../includes/helpers.php';

if (empty($_SESSION['admin_logged_in'])) {
  header('Location: /admin/login.php');
  exit;
}

$csrf = (string)($_SESSION['csrf'] ?? '');
$brand = get_branding();
$brandName = (string)($brand['name'] ?? 'POSSESSORIA-AI');
$brandFooter = (string)($brand['footer'] ?? 'Inteligencia Juridica Assistida');
$brandDevCredit = (string)($brand['dev_credit'] ?? 'Desenvolvido por [Sua Empresa/Seu Nome]');
?>
<!doctype html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Inbox | <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></title>

  <script src="https://cdn.tailwindcss.com"></script>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />

  <style>
    body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;}
    .glass { background: linear-gradient(145deg, rgba(2,6,23,.7), rgba(15,23,42,.55)); border:1px solid rgba(51,65,85,.6); backdrop-filter: blur(10px); }
    .msg-in { border-color: rgba(56,189,248,.35); }
    .msg-out { border-color: rgba(52,211,153,.35); }
    .hl { background: rgba(56,189,248,.18); border: 1px solid rgba(56,189,248,.25); border-radius: .4rem; padding: 0 .25rem; }
    .chip { border:1px solid rgba(51,65,85,.8); background: rgba(15,23,42,.45); }
    .chip-on { border-color: rgba(56,189,248,.45); background: rgba(56,189,248,.10); }
    .badge { border:1px solid rgba(51,65,85,.7); background: rgba(2,6,23,.35); }
    .badge-sky { border-color: rgba(56,189,248,.35); background: rgba(56,189,248,.10); }
    .badge-emerald { border-color: rgba(52,211,153,.35); background: rgba(52,211,153,.10); }
    .badge-amber { border-color: rgba(251,191,36,.35); background: rgba(251,191,36,.10); }
    .badge-rose { border-color: rgba(244,63,94,.35); background: rgba(244,63,94,.10); }
    .badge-violet { border-color: rgba(167,139,250,.35); background: rgba(167,139,250,.10); }
  </style>
</head>

<body class="min-h-screen bg-slate-950 text-slate-100">
  <div class="mx-auto max-w-[1600px] px-4 py-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full border border-slate-800 bg-slate-900/60 px-4 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-300">
          Gestão de Crise • Inbox (Simulado)
        </div>
        <h1 class="mt-3 text-2xl font-semibold"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?> — Inbox</h1>
        <p class="mt-1 text-sm text-slate-400">Atendimento interno. Mensagens são simuladas (sem WhatsApp real). Timeline mostra mensagens + eventos do sistema.</p>
      </div>

      <div class="flex items-center gap-3">
        <a href="/admin/dashboard.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
          Dashboard
        </a>
        <a href="/admin/kanban.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
          Voltar ao Kanban
        </a>
        <a href="/admin/settings.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
          Configuracoes
        </a>
        <a href="/admin/logout.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
          Sair
        </a>
      </div>
    </header>

    <main class="mt-6 grid grid-cols-1 gap-4 lg:grid-cols-[420px_1fr]">
      <section class="glass rounded-3xl p-4 min-h-[72vh] flex flex-col">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-xs uppercase tracking-[0.25em] text-slate-400">Conversas</p>
            <p class="mt-1 text-sm text-slate-300">Ordenadas pela última interação</p>
          </div>
          <div class="flex items-center gap-2">
            <a href="/admin/settings.php" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-500 hover:text-white">
              Configurar marca
            </a>
            <button id="btnReload" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500">
              Recarregar
            </button>
          </div>
        </div>

        <div class="mt-4 flex flex-col gap-3">
          <div class="flex flex-wrap items-center gap-2">
            <button id="st_open"   class="chip rounded-full px-3 py-1.5 text-xs font-semibold">Abertas</button>
            <button id="st_closed" class="chip rounded-full px-3 py-1.5 text-xs font-semibold">Fechadas</button>
            <button id="st_all"    class="chip rounded-full px-3 py-1.5 text-xs font-semibold">Todas</button>

            <span class="mx-1 h-4 w-px bg-slate-800"></span>

            <label class="inline-flex items-center gap-2 text-xs text-slate-300 select-none">
              <input id="mine" type="checkbox" class="h-4 w-4 rounded border-slate-700 bg-slate-900/50 accent-sky-500" />
              Somente minhas
            </label>
          </div>

          <div>
            <input id="q" class="w-full rounded-2xl border border-slate-800 bg-slate-900/50 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-sky-500"
                   placeholder="Buscar por nome, cidade, telefone ou #ID..." />
            <div class="mt-2 text-xs text-slate-500">
              Dica: digite <span class="text-slate-300">caceres</span>, <span class="text-slate-300">#5</span> ou <span class="text-slate-300">seu telefone</span>. Enter força busca.
            </div>
          </div>
        </div>

        <div id="convList" class="mt-4 flex-1 overflow-y-auto pr-1 space-y-2">
          <div class="text-slate-400 text-sm">Carregando…</div>
        </div>

        <div id="leftStatus" class="mt-3 text-xs text-slate-500"></div>
      </section>

      <section class="glass rounded-3xl p-4 min-h-[72vh] flex flex-col">
        <div class="flex items-start justify-between gap-3">
          <div>
            <p class="text-xs uppercase tracking-[0.25em] text-slate-400">Conversa</p>
            <h2 id="rightTitle" class="mt-1 text-lg font-semibold">Selecione uma conversa</h2>
            <p id="rightSub" class="mt-1 text-sm text-slate-400">—</p>
          </div>

          <div class="flex flex-wrap gap-2 justify-end">
            <button id="btnReloadMsgs" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500" disabled>
              Recarregar
            </button>

            <button id="btnDecision" class="rounded-full border border-emerald-700/70 px-3 py-1.5 text-xs font-semibold text-emerald-200 hover:border-emerald-500 hover:text-emerald-100" disabled>
              Registrar decisão
            </button>

            <button id="btnGenerateDraft" class="rounded-full border border-amber-700/70 px-3 py-1.5 text-xs font-semibold text-amber-200 hover:border-amber-500 hover:text-amber-100" disabled>
              Gerar Minuta da Peticao
            </button>

            <a id="btnOpenLead" href="/admin/kanban.php" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500">
              Ver no Kanban
            </a>

            <button id="btnCopyClientLink" class="rounded-full border border-sky-700/70 px-3 py-1.5 text-xs font-semibold text-sky-200 hover:border-sky-500 hover:text-sky-100" disabled>
              Copiar link do cliente
            </button>

            <button id="btnSharePortalWhats" class="rounded-full border border-emerald-700/70 px-3 py-1.5 text-xs font-semibold text-emerald-200 hover:border-emerald-500 hover:text-emerald-100" disabled>
              Enviar p/ WhatsApp
            </button>

            <button id="btnPreviewPortal" class="rounded-full border border-violet-700/70 px-3 py-1.5 text-xs font-semibold text-violet-200 hover:border-violet-500 hover:text-violet-100" disabled>
              Abrir Portal
            </button>

            <button id="btnAssignMe" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500" disabled>
              Atribuir para mim
            </button>

            <button id="btnCopyLead" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold hover:border-slate-500" disabled>
              Copiar dados
            </button>
          </div>
        </div>

        <div id="msgList" class="mt-4 flex-1 overflow-y-auto pr-1 space-y-2">
          <div class="text-slate-400 text-sm">—</div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-[220px_1fr]">
          <div>
            <label class="text-xs uppercase tracking-[0.2em] text-slate-400">Template</label>
            <select id="tpl" class="mt-2 w-full rounded-2xl border border-slate-800 bg-slate-900/50 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-sky-500">
              <option value="">— selecionar —</option>
            </select>
          </div>

          <div>
            <label class="text-xs uppercase tracking-[0.2em] text-slate-400">Mensagem</label>
            <textarea id="msg" rows="2" class="mt-2 w-full rounded-2xl border border-slate-800 bg-slate-900/50 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-sky-500"
                      placeholder="Digite uma mensagem (simulada)..."></textarea>
          </div>
        </div>

        <div class="mt-3 flex items-center gap-2">
          <button id="btnSendOut" class="rounded-full bg-emerald-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-emerald-400" disabled>
            Enviar (out)
          </button>
          <button id="btnSimIn" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500" disabled>
            Simular resposta (in)
          </button>
          <span id="rightStatus" class="ml-2 text-xs text-slate-400"></span>
        </div>

        <div class="mt-6 border-t border-slate-800 pt-6">
          <div id="risk-meter" class="p-4 rounded-2xl bg-slate-900 border border-slate-800 mb-6">
            <p class="text-[10px] font-bold text-slate-500 uppercase">Risco Patrimonial</p>
            <div class="flex items-center gap-2 mt-2">
              <div id="risk-bar" class="h-2 w-full bg-slate-800 rounded-full overflow-hidden">
                <div id="risk-level" class="h-full w-0 transition-all duration-1000"></div>
              </div>
              <span id="risk-label" class="text-[10px] font-bold text-slate-400">---</span>
            </div>
          </div>

          <div class="flex items-center justify-between gap-2">
            <h3 class="text-xs uppercase tracking-widest text-slate-500 font-bold">Checklist de Provas</h3>
            <span id="checklistStatus" class="text-[11px] text-slate-500">Selecione um lead</span>
          </div>

          <div id="checklist-container" class="mt-3 space-y-2">
            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="doc_posse"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300">Escritura / Contrato</span>
            </label>

            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="fotos_esbulho"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300">Fotos/Videos da Invasao</span>
            </label>

            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="boletim_ocorre"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300">Boletim de Ocorrencia</span>
            </label>

            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="decl_vizinhos"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300 italic">Declaracoes de Vizinhos (Posse Fatica)</span>
            </label>

            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="contas_antigas"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300 italic">Historico de Consumo (Agua/Luz &gt; 5 anos)</span>
            </label>

            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="benfeitorias"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300 italic">Provas de Benfeitorias/Cultivo</span>
            </label>

            <label class="flex items-center gap-3 p-2 rounded-lg hover:bg-slate-800/50 cursor-pointer transition">
              <input
                type="checkbox"
                data-checklist-key="cadeia_dominial"
                class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-emerald-500 focus:ring-emerald-500"
                disabled
              />
              <span class="text-sm text-slate-300 font-bold text-amber-400 text-[10px] uppercase tracking-tighter">Analise de Eviccao (Cadeia Dominial)</span>
            </label>
          </div>
        </div>
      </section>
    </main>
    <footer class="mt-8 text-center text-[10px] text-slate-600">
      &copy; <?= date('Y') ?> <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?> |
      <span class="opacity-50"><?= htmlspecialchars($brandDevCredit, ENT_QUOTES, 'UTF-8') ?></span>
      <div class="mt-1 text-slate-500"><?= htmlspecialchars($brandFooter, ENT_QUOTES, 'UTF-8') ?></div>
    </footer>
  </div>

  <!-- Modal de Decisão Jurídica -->
  <div id="modalDecision" class="hidden fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 w-full max-w-lg rounded-2xl p-6 shadow-2xl">
      <h3 class="text-xl font-bold text-white mb-4 flex items-center gap-2">
        <span>⚖️</span> Registrar Decisão Jurídica
      </h3>
      <form id="formLawyerDecision" class="space-y-4">
        <input type="hidden" name="lead_id" id="decision_lead_id">

        <div>
          <label class="block text-xs uppercase text-slate-400 font-bold mb-1">Ação Sugerida</label>
          <select name="decisao" class="w-full bg-slate-800 border border-slate-700 rounded-lg text-white text-sm p-2.5">
            <option value="Ingressar com Ação">Ingressar com Ação de Reintegração</option>
            <option value="Notificação Extrajudicial">Enviar Notificação Extrajudicial</option>
            <option value="Aguardar Documentação">Aguardar Documentação Complementar</option>
            <option value="Lead Desqualificado">Encerrar / Desqualificar Lead</option>
          </select>
        </div>

        <div>
          <label class="block text-xs uppercase text-slate-400 font-bold mb-1">Fundamentação / Notas</label>
          <textarea name="justificativa" rows="4" class="w-full bg-slate-800 border border-slate-700 rounded-lg text-white text-sm p-2.5" placeholder="Explique o porquê desta decisão..."></textarea>
        </div>

        <div class="flex justify-end gap-3 mt-6">
          <button type="button" id="btnDecisionCancel" class="px-4 py-2 text-sm text-slate-400 hover:text-white transition">Cancelar</button>
          <button type="submit" class="px-6 py-2 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold rounded-lg transition shadow-lg shadow-emerald-900/20">
            Confirmar e Registrar
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal de Geracao de Minuta -->
  <div id="modalDraft" class="hidden fixed inset-0 bg-slate-950/85 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-slate-900 border border-slate-700 w-full max-w-6xl rounded-2xl p-6 shadow-2xl max-h-[92vh] overflow-y-auto">
      <div class="flex items-start justify-between gap-3">
        <div>
          <h3 class="text-xl font-bold text-white">Minutas Juridicas</h3>
          <p id="draftLeadInfo" class="mt-1 text-xs text-slate-400">Selecione uma conversa para iniciar.</p>
        </div>
        <button type="button" id="btnDraftCloseTop" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-300 hover:border-slate-500">
          Fechar
        </button>
      </div>

      <div class="mt-5 grid gap-4 lg:grid-cols-[260px_1fr]">
        <aside class="rounded-xl border border-slate-700 bg-slate-950/40 p-3">
          <div class="flex items-center justify-between gap-2">
            <h4 class="text-xs font-semibold uppercase tracking-[0.16em] text-slate-300">Historico</h4>
            <button type="button" id="btnReloadDraftHistory" class="rounded-full border border-slate-700 px-2.5 py-1 text-[11px] font-semibold text-slate-300 hover:border-slate-500">
              Recarregar
            </button>
          </div>
          <div id="draftHistoryList" class="mt-3 space-y-1 max-h-[62vh] overflow-y-auto pr-1">
            <p class="text-xs text-slate-500 p-2">Nenhuma minuta carregada.</p>
          </div>
        </aside>

        <section class="space-y-4">
          <div id="draftInputArea" class="space-y-4">
            <form id="formGenerateDraft" class="space-y-4">
              <input type="hidden" id="draft_lead_id" name="lead_id" />

              <div class="grid gap-3 sm:grid-cols-[220px_1fr]">
                <div>
                  <label class="block text-xs uppercase text-slate-400 font-bold mb-1">Tipo de documento</label>
                  <select id="draft_type" name="type" class="w-full bg-slate-800 border border-slate-700 rounded-lg text-white text-sm p-2.5">
                    <option value="peticao_inicial">Peticao Inicial</option>
                    <option value="notificacao_extrajudicial">Notificacao Extrajudicial</option>
                    <option value="manifestacao">Manifestacao</option>
                    <option value="requerimento_liminar">Requerimento Liminar</option>
                  </select>
                </div>
                <div>
                  <label class="block text-xs uppercase text-slate-400 font-bold mb-1">Instrucoes adicionais (opcional)</label>
                  <textarea id="draft_instructions" name="lawyer_instructions" rows="3" class="w-full bg-slate-800 border border-slate-700 rounded-lg text-white text-sm p-2.5" placeholder="Ex.: destacar posse mansa e pacifica, reforcar urgencia da liminar..."></textarea>
                </div>
              </div>

              <div class="flex flex-wrap items-center gap-2">
                <button type="submit" id="btnDraftGenerate" class="rounded-full bg-amber-500 px-4 py-2 text-sm font-semibold text-slate-950 hover:bg-amber-400">
                  Gerar minuta
                </button>
                <button type="button" id="btnDraftClose" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500">
                  Cancelar
                </button>
                <span id="draftStatus" class="text-xs text-slate-400"></span>
              </div>
            </form>

            <div id="draftLoading" class="hidden rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-100">
              IA escrevendo minuta juridica...
            </div>
          </div>

          <div id="draftResultArea" class="hidden space-y-3">
            <div class="flex items-center justify-between gap-2">
              <h4 class="text-sm font-semibold text-slate-100 uppercase tracking-[0.16em]">Resultado (HTML)</h4>
              <div class="flex items-center gap-2">
                <button type="button" id="btnBackToDraftForm" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-500">
                  Nova minuta
                </button>
                <button type="button" id="btnDownloadDraftPdf" class="rounded-full bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-blue-500" disabled>
                  Baixar PDF
                </button>
                <button type="button" id="btnCopyDraftHtml" class="rounded-full border border-slate-700 px-3 py-1.5 text-xs font-semibold text-slate-200 hover:border-slate-500">
                  Copiar HTML
                </button>
              </div>
            </div>

            <textarea id="draftHtmlOutput" rows="10" class="w-full rounded-xl border border-slate-700 bg-slate-950/60 p-3 text-xs text-slate-100"></textarea>

            <div>
              <h5 class="text-xs uppercase tracking-[0.16em] text-slate-400 mb-2">Preview</h5>
              <div id="draftPreview" class="rounded-xl border border-slate-700 bg-slate-950/40 p-4 text-sm text-slate-100 space-y-2"></div>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>

<script>
  const CSRF = <?= json_encode($csrf) ?>;

  let ALL_CONVS = [];
  let TEMPLATES = [];
  let CURRENT = null;
  let currentViewedDocId = null;
  const LEAD_TOKEN_CACHE = new Map();

  let CURRENT_STATUS = 'open'; // open | closed | all
  let MINE_ONLY = false;

  const $ = (id) => document.getElementById(id);

  function escapeHtml(str) {
    return String(str ?? '')
      .replaceAll('&','&amp;')
      .replaceAll('<','&lt;')
      .replaceAll('>','&gt;')
      .replaceAll('"','&quot;')
      .replaceAll("'","&#039;");
  }

  function escapeRegExp(str) {
    return String(str ?? '').replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
  }

  function highlight(text, query) {
    const t = String(text ?? '');
    const q = String(query ?? '').trim();
    if (!q) return escapeHtml(t);

    const q2 = q.startsWith('#') ? q.slice(1) : q;
    const rx = new RegExp(`(${escapeRegExp(q)}|${escapeRegExp(q2)})`, 'ig');
    return escapeHtml(t).replace(rx, `<span class="hl">$1</span>`);
  }

  function formatDateTime(dt) {
    if (!dt) return '—';
    const s = String(dt).replace('T',' ');
    const [date, time] = s.split(' ');
    if (!date) return s;
    const [y,m,d] = date.split('-');
    const hhmm = (time || '').slice(0,5);
    return `${d}/${m}/${y} ${hhmm}`.trim();
  }

  async function Rj(url, opts={}) {
    const r = await fetch(url, { credentials: 'same-origin', ...opts });
    const txt = await r.text();
    let j = {};
    try { j = JSON.parse(txt || '{}'); } catch {
      throw new Error('Resposta inválida (não-JSON) em ' + url + '. Trecho: ' + txt.slice(0,160));
    }
    if (!r.ok || !j.ok) throw new Error(j.error || 'Erro');
    return j;
  }

  async function Rget(url) {
    return Rj(url, { headers: { 'Accept': 'application/json' } });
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

  function checklistBoxes() {
    return Array.from(document.querySelectorAll('#checklist-container input[type="checkbox"][data-checklist-key]'));
  }

  function clearChecklistUI() {
    checklistBoxes().forEach((cb) => { cb.checked = false; });
  }

  function setChecklistEnabled(on) {
    checklistBoxes().forEach((cb) => { cb.disabled = !on; });
  }

  function updateRiskMeter(analysis) {
    const bar = $('risk-level');
    const label = $('risk-label');
    if (!bar || !label) return;

    const riskRaw = String(analysis?.nivel_risco_patrimonial ?? '').trim();
    const riskNorm = riskRaw
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '');

    if (!riskRaw) {
      bar.style.width = '0%';
      bar.className = 'h-full w-0 transition-all duration-1000';
      label.innerText = '---';
      label.className = 'text-[10px] font-bold text-slate-400';
      return;
    }

    if (riskNorm === 'critico' || riskNorm === 'critica') {
      bar.style.width = '100%';
      bar.className = 'h-full transition-all duration-1000 bg-red-600';
      label.innerText = 'CR\u00cdTICO';
      label.className = 'text-[10px] font-bold text-red-500';
    } else if (riskNorm === 'medio') {
      bar.style.width = '50%';
      bar.className = 'h-full transition-all duration-1000 bg-amber-500';
      label.innerText = 'M\u00c9DIO';
      label.className = 'text-[10px] font-bold text-amber-500';
    } else {
      bar.style.width = '20%';
      bar.className = 'h-full transition-all duration-1000 bg-emerald-500';
      label.innerText = 'BAIXO';
      label.className = 'text-[10px] font-bold text-emerald-500';
    }
  }

  async function loadLeadChecklist(leadId) {
    const lid = Number(leadId || 0);
    if (lid <= 0) {
      clearChecklistUI();
      setChecklistEnabled(false);
      $('checklistStatus').textContent = 'Selecione um lead';
      return;
    }

    $('checklistStatus').textContent = 'Carregando...';
    setChecklistEnabled(false);

    try {
      const j = await Rget(`/api/get-lead-checklist.php?lead_id=${encodeURIComponent(lid)}&scope=provas`);
      const checked = Array.isArray(j.data?.checklist) ? j.data.checklist.map(x => String(x)) : [];
      const checkedSet = new Set(checked);

      checklistBoxes().forEach((cb) => {
        const key = String(cb.dataset.checklistKey || '');
        cb.checked = checkedSet.has(key);
      });

      $('checklistStatus').textContent = checked.length > 0
        ? `${checked.length} item(ns) marcado(s)`
        : 'Nenhum item marcado';
    } catch (e) {
      clearChecklistUI();
      $('checklistStatus').textContent = 'Falha ao carregar checklist';
    } finally {
      setChecklistEnabled(true);
    }
  }

  async function toggleChecklistItem(leadId, itemKey, isCompleted) {
    const lid = Number(leadId || 0);
    const key = String(itemKey || '').trim();
    if (lid <= 0 || !key) {
      throw new Error('Checklist sem lead selecionado.');
    }

    const j = await Rpost('/api/checklist-item.php', {
      lead_id: lid,
      item_key: key,
      completed: !!isCompleted,
      scope: 'provas'
    });

    if (CURRENT && Number(CURRENT.lead_id) === lid) {
      await loadTimeline();
    }

    return j;
  }

  function convCardHtml(c, q) {
    const nome = c.nome || 'Sem nome';
    const cidade = c.cidade_uf || '—';
    const tel = c.telefone || c.phone_digits || '—';
    const lastWhen = formatDateTime(c.last_message_at || c.last_created_at || c.created_at);
    const lastBody = c.last_body ? String(c.last_body).slice(0, 70) : 'Sem mensagens ainda';

    const active = (CURRENT && Number(CURRENT.id) === Number(c.id)) ? 'border-sky-500/50' : 'border-slate-800';

    return `
      <button class="w-full text-left rounded-2xl border ${active} bg-slate-900/40 px-4 py-3 hover:border-sky-500/30 transition"
              data-cid="${c.id}">
        <div class="flex items-start justify-between gap-3">
          <div class="text-sm font-semibold text-slate-100">${highlight(nome, q)} <span class="text-slate-500 font-normal">#${highlight(String(c.lead_id), q)}</span></div>
          <div class="text-xs text-slate-500">${escapeHtml(lastWhen)}</div>
        </div>
        <div class="mt-1 text-xs text-slate-400">${highlight(cidade, q)} • ${highlight(tel, q)}</div>
        <div class="mt-2 text-sm text-slate-200">${highlight(lastBody, q)}</div>
      </button>
    `;
  }

  function msgBubbleHtml(m) {
    const dir = m.direction === 'out' ? 'out' : 'in';
    const cls = dir === 'out' ? 'msg-out bg-emerald-950/20' : 'msg-in bg-sky-950/20';
    const label = dir === 'out' ? 'Você (out)' : 'Cliente (in)';
    const when = formatDateTime(m.created_at);

    return `
      <div class="rounded-2xl border ${cls} px-4 py-3">
        <div class="flex items-center justify-between gap-3">
          <div class="text-xs font-semibold ${dir==='out'?'text-emerald-200':'text-sky-200'}">${escapeHtml(label)}</div>
          <div class="text-xs text-slate-500">${escapeHtml(when)}</div>
        </div>
        <div class="mt-2 text-sm text-slate-200 whitespace-pre-wrap">${escapeHtml(m.body || '')}</div>
      </div>
    `;
  }

  // --- ALTERAÇÕES SOLICITADAS (PASSO 11.9.5) ---

  function eventCardHtml(e) {
    const when = formatDateTime(e.created_at);
    const type = String(e.event_type || 'event');

    const payload = e.event_payload ?? null;
    const p = (payload && typeof payload === 'object') ? payload : {};

    // helpers
    const pick = (...keys) => {
      for (const k of keys) {
        if (p && Object.prototype.hasOwnProperty.call(p, k) && p[k] != null) return p[k];
      }
      return null;
    };

    // Parecer preliminar da IA
    if (type === 'ia_parecer_created') {
      const parecer = pick('parecer_preliminar', 'parecer', 'resumo') ?? '';
      return `
        <div class="mb-4 flex justify-center">
          <div class="bg-violet-900/30 border border-violet-500/50 rounded-xl p-4 max-w-2xl w-full">
            <div class="flex items-center gap-2 mb-2">
              <span class="text-xl">🧠</span>
              <h4 class="text-violet-300 font-bold uppercase text-xs tracking-widest">Parecer Preliminar Inteligente</h4>
            </div>
            <p class="text-slate-200 text-sm italic">"${escapeHtml(String(parecer))}"</p>
            <div class="mt-3 flex gap-2">
              <span class="px-2 py-1 bg-violet-500/20 text-violet-300 text-[10px] rounded border border-violet-500/30">Prompt v1.2</span>
            </div>
          </div>
        </div>
      `;
    }

    // Decisão registrada pelo advogado
    if (type === 'lawyer_decision_created') {
      const decisao = pick('decisao') ?? '';
      const fundamentacao = pick('fundamentacao', 'justificativa') ?? '';
      const advogado = pick('advogado', 'responsavel') ?? 'Advogado';

      return `
        <div class="mb-4 flex justify-center">
          <div class="bg-emerald-900/30 border border-emerald-500/50 rounded-xl p-4 max-w-2xl w-full shadow-lg shadow-emerald-900/20">
            <div class="flex items-center gap-2 mb-2">
              <span class="text-xl">⚖️</span>
              <h4 class="text-emerald-300 font-bold uppercase text-xs tracking-widest">Decisão do Advogado</h4>
            </div>
            <p class="text-white font-semibold">${escapeHtml(String(decisao))}</p>
            <p class="text-slate-300 text-xs mt-2 font-light">${escapeHtml(String(fundamentacao))}</p>
            <div class="mt-3 text-[10px] text-emerald-400/60 flex justify-between">
              <span>Responsável: ${escapeHtml(String(advogado))}</span>
              <span>${escapeHtml(when)}</span>
            </div>
          </div>
        </div>
      `;
    }

    const badgePill = (txt) => `
      <span class="rounded-full border border-slate-700 bg-slate-950/30 px-2.5 py-1 text-[11px] font-semibold text-slate-300">
        ${escapeHtml(txt)}
      </span>
    `;

    const card = (badge, title, innerHtml) => `
      <div class="rounded-2xl border border-slate-800 bg-slate-900/35 px-4 py-3">
        <div class="flex items-center justify-between gap-3">
          <div class="flex items-center gap-2">
            ${badgePill(badge)}
            <span class="text-xs font-semibold text-slate-100">${escapeHtml(title)}</span>
          </div>
          <div class="text-xs text-slate-500">${escapeHtml(when)}</div>
        </div>
        <div class="mt-3">${innerHtml}</div>
      </div>
    `;

    // 1) Eventos "core"
    if (type === 'lead_created') {
      const src = pick('source') ? `Origem: ${pick('source')}` : null;
      const dias = (pick('dias_desde_fato') != null) ? `Dias desde o fato: ${pick('dias_desde_fato')}` : null;

      return card('criação', 'Lead criado', `
        <div class="text-sm text-slate-200">
          ${src ? `<div>${escapeHtml(src)}</div>` : ''}
          ${dias ? `<div>${escapeHtml(dias)}</div>` : ''}
        </div>
      `);
    }

    if (type === 'qualification') {
      const score = (pick('score') != null) ? String(pick('score')) : '—';
      const nivel = pick('nivel') ? String(pick('nivel')) : '—';
      const sug = pick('suggested_status') ? String(pick('suggested_status')) : '—';

      return card('score', 'Qualificação inicial', `
        <div class="grid gap-2 sm:grid-cols-3">
          <div class="rounded-xl border border-slate-800 bg-slate-900/40 px-3 py-2">
            <div class="text-[11px] uppercase tracking-[0.2em] text-slate-400">Score</div>
            <div class="mt-1 text-sm font-semibold text-slate-100">${escapeHtml(score)}</div>
          </div>
          <div class="rounded-xl border border-slate-800 bg-slate-900/40 px-3 py-2">
            <div class="text-[11px] uppercase tracking-[0.2em] text-slate-400">Nível</div>
            <div class="mt-1 text-sm font-semibold text-slate-100">${escapeHtml(nivel)}</div>
          </div>
          <div class="rounded-xl border border-slate-800 bg-slate-900/40 px-3 py-2">
            <div class="text-[11px] uppercase tracking-[0.2em] text-slate-400">Sugestão</div>
            <div class="mt-1 text-sm font-semibold text-slate-100">${escapeHtml(sug)}</div>
          </div>
        </div>
      `);
    }

    // 2.1 status_change (Kanban)
    if (type === 'status_change') {
      const oldSt = pick('old_status', 'from', 'old') ?? '—';
      const newSt = pick('new_status', 'to', 'new') ?? '—';
      const src = pick('source') ?? 'sistema';
      const reason = pick('reason', 'motivo', 'note');

      return card('kanban', 'Movimentação de status', `
        <div class="text-sm text-slate-200">
          <div class="flex flex-wrap items-center gap-2">
            <span class="rounded-full border border-slate-800 bg-slate-900/40 px-3 py-1 text-xs text-slate-200">
              ${escapeHtml(String(oldSt))}
            </span>
            <span class="text-slate-500">→</span>
            <span class="rounded-full border border-slate-800 bg-slate-900/40 px-3 py-1 text-xs text-slate-200">
              ${escapeHtml(String(newSt))}
            </span>
            <span class="ml-2 text-xs text-slate-500">(${escapeHtml(String(src))})</span>
          </div>
          ${reason ? `<div class="mt-2 text-xs text-slate-400">Motivo: ${escapeHtml(String(reason))}</div>` : ''}
        </div>
      `);
    }

    // 2.2 note_added / add_note
    if (type === 'note_added' || type === 'add_note') {
      const note = pick('note', 'text', 'body', 'content', 'descricao') ?? '—';
      const author = pick('admin_user', 'user', 'author') ?? null;

      return card('nota', 'Anotação adicionada', `
        <div class="text-sm text-slate-200 whitespace-pre-wrap">${escapeHtml(String(note))}</div>
        ${author ? `<div class="mt-2 text-xs text-slate-500">Por: ${escapeHtml(String(author))}</div>` : ''}
      `);
    }

    // 2.3 assigned_to / assign_me / assignment
    if (type === 'assigned_to' || type === 'assign_me' || type === 'assignment') {
      const who = pick('assigned_to', 'to', 'user') ?? '—';
      return card('atribuição', 'Conversa atribuída', `
        <div class="text-sm text-slate-200">Atribuída para: <span class="font-semibold">${escapeHtml(String(who))}</span></div>
      `);
    }

    // 3) Eventos técnicos de mensagem
    const lower = type.toLowerCase();
    const isMsgTech =
      lower === 'message' ||
      lower === 'message_sent' ||
      lower === 'message_received' ||
      lower === 'delivery' ||
      lower === 'message_event';

    if (isMsgTech) {
      const dir = pick('direction') ?? null;
      const status = pick('delivery_status', 'status') ?? null;
      const prov = pick('provider') ?? pick('channel') ?? null;

      const txt = [
        dir ? `dir=${dir}` : null,
        status ? `status=${status}` : null,
        prov ? `via=${prov}` : null
      ].filter(Boolean).join(' • ');

      return `
        <div class="rounded-2xl border border-slate-800 bg-slate-900/25 px-4 py-2">
          <div class="flex items-center justify-between gap-3">
            <div class="text-xs text-slate-400">${badgePill('sistema')} <span class="ml-2">${escapeHtml(txt || 'evento técnico')}</span></div>
            <div class="text-xs text-slate-600">${escapeHtml(when)}</div>
          </div>
        </div>
      `;
    }

    // 4) Fallback genérico
    let preview = '—';
    if (payload == null) preview = '—';
    else if (typeof payload === 'string') preview = payload;
    else preview = JSON.stringify(payload, null, 2);

    return card(type, 'Evento do sistema', `
      <details class="rounded-xl border border-slate-800 bg-slate-900/30 px-3 py-2">
        <summary class="cursor-pointer text-xs text-slate-400">Ver detalhes</summary>
        <pre class="mt-2 text-xs text-slate-200 whitespace-pre-wrap">${escapeHtml(preview)}</pre>
      </details>
    `);
  }

  function timelineItemHtml(x) {
    if (x.kind === 'message') return msgBubbleHtml(x);
    return eventCardHtml(x);
  }

  async function loadTimeline() {
    $('rightStatus').textContent = 'Carregando…';

    updateRiskMeter(null);
    const j = await Rget(`/api/timeline.php?conversation_id=${encodeURIComponent(CURRENT.id)}&limit=400`);
    const items = j.data?.items || [];
    const wrap = $('msgList');

    let latestAnalysis = null;
    for (let i = items.length - 1; i >= 0; i--) {
      const it = items[i] || {};
      if (String(it.kind || '') !== 'event') continue;
      if (String(it.event_type || '').toLowerCase() !== 'ia_parecer_created') continue;

      const payload = it.event_payload;
      if (payload && typeof payload === 'object' && !Array.isArray(payload)) {
        latestAnalysis = payload;
        break;
      }
      if (typeof payload === 'string' && payload.trim() !== '') {
        try {
          const parsed = JSON.parse(payload);
          if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
            latestAnalysis = parsed;
            break;
          }
        } catch (_) {}
      }
    }
    updateRiskMeter(latestAnalysis);

    if (!items.length) {
      wrap.innerHTML = `<div class="text-slate-400 text-sm">Sem itens ainda (mensagens/eventos).</div>`;
    } else {
      wrap.innerHTML = items.map(timelineItemHtml).join('');
      wrap.scrollTop = wrap.scrollHeight;
    }

    $('rightStatus').textContent = '';
  }

  // --- FIM DAS ALTERAÇÕES SOLICITADAS ---

  function statusLabel(st) {
    if (st === 'closed') return 'Fechadas';
    if (st === 'all') return 'Todas';
    return 'Abertas';
  }

  function setStatusChip(active) {
    const ids = ['st_open','st_closed','st_all'];
    ids.forEach(id => {
      const el = $(id);
      if (!el) return;
      el.classList.remove('chip-on');
      el.classList.add('chip');
    });

    const map = { open: 'st_open', closed: 'st_closed', all: 'st_all' };
    const onId = map[active] || 'st_open';
    const on = $(onId);
    if (on) on.classList.add('chip-on');
  }

  async function loadTemplates() {
    const j = await Rget('/api/templates.php');
    TEMPLATES = j.data?.templates || [];
    const sel = $('tpl');
    sel.innerHTML = `<option value="">— selecionar —</option>` + TEMPLATES.map(t =>
      `<option value="${escapeHtml(t.template_key)}">${escapeHtml(t.title || t.template_key)}</option>`
    ).join('');
  }

  function makeConvUrl() {
    const q = ($('q').value || '').trim();
    const url = new URL('/api/conversations.php', window.location.origin);
    url.searchParams.set('limit', '80');
    url.searchParams.set('status', CURRENT_STATUS);
    if (MINE_ONLY) url.searchParams.set('mine', '1');
    if (q) url.searchParams.set('q', q);
    return url.pathname + url.search;
  }

  async function loadConversations() {
    const j = await Rget(makeConvUrl());
    ALL_CONVS = j.data?.conversations || [];
    renderConversations();

    const q = ($('q').value || '').trim();
    $('leftStatus').textContent = `Total: ${ALL_CONVS.length} • ${statusLabel(CURRENT_STATUS)}${MINE_ONLY ? ' • Minhas' : ''}${q ? ' • Busca ativa' : ''}`;
  }

  function renderConversations() {
    const wrap = $('convList');
    const q = ($('q').value || '').trim();
    if (!ALL_CONVS.length) {
      wrap.innerHTML = `<div class="text-slate-400 text-sm">Nenhuma conversa.</div>`;
      return;
    }
    wrap.innerHTML = ALL_CONVS.map(c => convCardHtml(c, q)).join('');
  }

  function setRightEnabled(on) {
    $('btnReloadMsgs').disabled = !on;
    $('btnDecision').disabled = !on;
    $('btnGenerateDraft').disabled = !on;
    $('btnSendOut').disabled = !on;
    $('btnSimIn').disabled = !on;
    $('btnCopyClientLink').disabled = !on;
    $('btnSharePortalWhats').disabled = !on;
    $('btnPreviewPortal').disabled = !on;
    $('btnCopyLead').disabled = !on;
    $('btnAssignMe').disabled = !on;
    setChecklistEnabled(on && Number(CURRENT?.lead_id || 0) > 0);
  }

  async function openConversationById(conversationId) {
    const c = ALL_CONVS.find(x => Number(x.id) === Number(conversationId));
    if (!c) return;

    CURRENT = c;

    $('rightTitle').textContent = `${c.nome || 'Sem nome'} • Lead #${c.lead_id}`;
    $('rightSub').textContent = `${c.cidade_uf || '—'} • ${c.telefone || c.phone_digits || '—'}`;
    $('btnOpenLead').href = `/admin/kanban.php?lead_id=${encodeURIComponent(c.lead_id)}&from=inbox`;

    setRightEnabled(true);
    await loadLeadChecklist(c.lead_id);

    await loadTimeline();
    renderConversations();
  }

  function fillTemplate(templateKey) {
    if (!templateKey || !CURRENT) return;

    const t = TEMPLATES.find(x => x.template_key === templateKey);
    if (!t) return;

    const vars = {
      '{nome}': CURRENT.nome || '—',
      '{id}': String(CURRENT.lead_id || ''),
      '{cidade_uf}': CURRENT.cidade_uf || '—',
      '{situacao}': CURRENT.situacao || '—',
      '{tipo_imovel}': CURRENT.tipo_imovel || '—',
      '{data_fato}': CURRENT.data_fato || '—',
    };

    let body = String(t.body || '');
    Object.keys(vars).forEach(k => body = body.split(k).join(vars[k]));
    $('msg').value = body;
  }

  async function send(direction) {
    if (!CURRENT) return;

    const body = ($('msg').value || '').trim();
    if (!body) { $('rightStatus').textContent = 'Digite uma mensagem.'; return; }

    $('rightStatus').textContent = 'Enviando…';
    $('btnSendOut').disabled = true;
    $('btnSimIn').disabled = true;

    try {
      await Rpost('/api/messages.php', {
        conversation_id: Number(CURRENT.id),
        lead_id: Number(CURRENT.lead_id),
        direction,
        message_type: 'text',
        body
      });

      $('msg').value = '';
      await loadConversations();
      await openConversationById(CURRENT.id);
    } catch (e) {
      alert(e.message || String(e));
    } finally {
      setRightEnabled(true);
      $('rightStatus').textContent = '';
    }
  }

  async function copyLead() {
    if (!CURRENT) return;
    const txt = [
      `Lead #${CURRENT.lead_id}`,
      `Conversa #${CURRENT.id}`,
      `Nome: ${CURRENT.nome || '—'}`,
      `Telefone: ${CURRENT.telefone || CURRENT.phone_digits || '—'}`,
      `Cidade/UF: ${CURRENT.cidade_uf || '—'}`,
      `Tipo: ${CURRENT.tipo_imovel || '—'}`,
      `Situação: ${CURRENT.situacao || '—'}`,
      `Status Kanban: ${CURRENT.status_kanban || '—'}`
    ].join('\n');

    try {
      await navigator.clipboard.writeText(txt);
      $('rightStatus').textContent = 'Dados copiados.';
      setTimeout(() => $('rightStatus').textContent = '', 1200);
    } catch {
      alert('Não foi possível copiar automaticamente. Seu navegador bloqueou clipboard.');
    }
  }

  async function getClientPortalToken(leadId) {
    const lid = Number(leadId || 0);
    if (lid <= 0) throw new Error('Lead invalido para gerar link.');

    if (LEAD_TOKEN_CACHE.has(lid)) {
      return LEAD_TOKEN_CACHE.get(lid);
    }

    const j = await Rget(`/api/lead.php?id=${encodeURIComponent(lid)}`);
    const token = String(j.data?.lead?.public_token || '').trim();
    if (token.length < 10) {
      throw new Error('Token publico nao encontrado para este lead.');
    }

    LEAD_TOKEN_CACHE.set(lid, token);
    return token;
  }

  async function copyClientPortalLink() {
    if (!CURRENT) return;

    $('rightStatus').textContent = 'Gerando link do cliente...';
    $('btnCopyClientLink').disabled = true;

    try {
      const token = await getClientPortalToken(CURRENT.lead_id);
      const url = new URL('/client/view.php', window.location.origin);
      url.searchParams.set('token', token);

      await navigator.clipboard.writeText(url.toString());
      $('rightStatus').textContent = 'Link do cliente copiado.';
      setTimeout(() => $('rightStatus').textContent = '', 1400);
    } catch (e) {
      alert(e.message || String(e));
      $('rightStatus').textContent = '';
    } finally {
      $('btnCopyClientLink').disabled = false;
    }
  }

  function sharePortalWhatsApp(token, clientName) {
    const t = String(token || '').trim();
    if (t.length < 10) {
      throw new Error('Token publico invalido para compartilhamento.');
    }

    const portalUrl = `${window.location.origin}/client/view.php?token=${encodeURIComponent(t)}`;
    const safeName = String(clientName || 'cliente').trim() || 'cliente';
    const message = encodeURIComponent(
      `Ola ${safeName}, aqui esta o link exclusivo para voce acompanhar o progresso do seu caso em tempo real:\n\n${portalUrl}`
    );
    window.open(`https://api.whatsapp.com/send?text=${message}`, '_blank', 'noopener,noreferrer');
  }

  function previewPortal(token) {
    const t = String(token || '').trim();
    if (t.length < 10) {
      throw new Error('Token publico invalido para visualizacao.');
    }
    window.open(`/client/view.php?token=${encodeURIComponent(t)}`, '_blank', 'noopener,noreferrer');
  }

  async function shareCurrentPortalWhatsApp() {
    if (!CURRENT) return;

    $('rightStatus').textContent = 'Preparando mensagem do WhatsApp...';
    $('btnSharePortalWhats').disabled = true;

    try {
      const token = await getClientPortalToken(CURRENT.lead_id);
      sharePortalWhatsApp(token, CURRENT.nome || 'cliente');
      $('rightStatus').textContent = 'WhatsApp aberto com mensagem pronta.';
      setTimeout(() => $('rightStatus').textContent = '', 1500);
    } catch (e) {
      alert(e.message || String(e));
      $('rightStatus').textContent = '';
    } finally {
      $('btnSharePortalWhats').disabled = false;
    }
  }

  async function previewCurrentPortal() {
    if (!CURRENT) return;

    $('rightStatus').textContent = 'Abrindo portal do cliente...';
    $('btnPreviewPortal').disabled = true;

    try {
      const token = await getClientPortalToken(CURRENT.lead_id);
      previewPortal(token);
      $('rightStatus').textContent = '';
    } catch (e) {
      alert(e.message || String(e));
      $('rightStatus').textContent = '';
    } finally {
      $('btnPreviewPortal').disabled = false;
    }
  }

  async function assignMe() {
    if (!CURRENT) return;

    $('rightStatus').textContent = 'Atribuindo…';
    $('btnAssignMe').disabled = true;

    try {
      await Rpost('/api/conversation-actions.php', {
        action: 'assign_me',
        conversation_id: Number(CURRENT.id),
        lead_id: Number(CURRENT.lead_id),
      });

      $('rightStatus').textContent = 'Atribuída para você.';
      setTimeout(() => $('rightStatus').textContent = '', 1200);

      await loadConversations();
      await openConversationById(CURRENT.id);
    } catch (e) {
      alert(e.message || String(e));
    } finally {
      $('btnAssignMe').disabled = false;
    }
  }

  function openDecisionModal(leadId) {
    const lid = Number(leadId || 0);
    if (lid <= 0) return;

    $('decision_lead_id').value = String(lid);
    $('modalDecision').classList.remove('hidden');
  }

  function closeDecisionModal() {
    $('modalDecision').classList.add('hidden');
  }

  function sanitizeDraftHtml(input) {
    const html = String(input || '').trim();
    if (!html) return '';

    const parser = new DOMParser();
    const doc = parser.parseFromString(`<div>${html}</div>`, 'text/html');
    const root = doc.body.firstElementChild;
    if (!root) return '';

    const allowed = new Set(['H3', 'P', 'UL', 'LI']);
    const elements = Array.from(root.querySelectorAll('*'));
    for (const el of elements) {
      if (!allowed.has(el.tagName)) {
        el.replaceWith(...Array.from(el.childNodes));
        continue;
      }
      Array.from(el.attributes).forEach(attr => el.removeAttribute(attr.name));
    }

    return root.innerHTML.trim();
  }

  function setDraftPdfState(docId, hasContent = false) {
    const id = Number(docId || 0);
    currentViewedDocId = id > 0 ? id : null;
    $('btnDownloadDraftPdf').disabled = !(id > 0 || hasContent);
  }

  function renderDraftOutput(html, hideInput = false, docId = null) {
    const safeHtml = sanitizeDraftHtml(html);
    setDraftPdfState(docId, safeHtml !== '');
    $('draftHtmlOutput').value = safeHtml;
    $('draftPreview').innerHTML = safeHtml || '<p>Sem conteudo retornado.</p>';
    $('draftResultArea').classList.remove('hidden');

    if (hideInput) $('draftInputArea').classList.add('hidden');
    else $('draftInputArea').classList.remove('hidden');
  }

  function showDraftForm() {
    $('draftInputArea').classList.remove('hidden');
    $('draftResultArea').classList.add('hidden');
    setDraftPdfState(null, false);
  }

  function resetDraftModalState() {
    $('draftStatus').textContent = '';
    $('draftLoading').classList.add('hidden');
    $('draftResultArea').classList.add('hidden');
    $('draftInputArea').classList.remove('hidden');
    $('draftHtmlOutput').value = '';
    $('draftPreview').innerHTML = '';
    $('draft_instructions').value = '';
    $('draft_type').value = 'peticao_inicial';
    $('btnDraftGenerate').disabled = false;
    setDraftPdfState(null, false);
  }

  async function loadDraftHistory(leadId) {
    const lid = Number(leadId || 0);
    const listContainer = $('draftHistoryList');
    if (lid <= 0 || !listContainer) return;

    listContainer.innerHTML = '<p class="text-xs text-slate-500 p-2">Carregando historico...</p>';

    try {
      const j = await Rget(`/api/list-documents.php?lead_id=${encodeURIComponent(lid)}`);
      const docs = Array.isArray(j.data?.documents) ? j.data.documents : [];

      if (!docs.length) {
        listContainer.innerHTML = '<p class="text-xs text-slate-600 p-2 italic text-center">Nenhuma minuta anterior encontrada.</p>';
        return;
      }

      listContainer.innerHTML = docs.map(doc => `
        <button
          type="button"
          data-doc-id="${Number(doc.id || 0)}"
          class="w-full text-left p-2 hover:bg-slate-800 rounded mb-1 border border-slate-700 transition"
        >
          <p class="text-[10px] font-bold text-emerald-400 uppercase">${escapeHtml(doc.doc_type || '')}</p>
          <p class="text-xs text-white truncate">${escapeHtml(doc.title || 'Documento')}</p>
          <p class="text-[9px] text-slate-500">${escapeHtml(formatDateTime(doc.created_at || ''))}</p>
        </button>
      `).join('');
    } catch (e) {
      listContainer.innerHTML = `<p class="text-xs text-rose-300 p-2">${escapeHtml(e.message || 'Falha ao carregar historico.')}</p>`;
    }
  }

  async function viewSavedDraft(docId) {
    const id = Number(docId || 0);
    if (id <= 0) return;

    $('draftStatus').textContent = 'Carregando documento salvo...';
    $('draftLoading').classList.remove('hidden');
    try {
      const j = await Rget(`/api/get-document.php?doc_id=${encodeURIComponent(id)}`);
      const html = String(j.data?.document?.content_html || '');
      renderDraftOutput(html, true, id);
      $('draftStatus').textContent = '';
    } catch (e) {
      alert(e.message || 'Erro ao carregar documento.');
      $('draftStatus').textContent = '';
    } finally {
      $('draftLoading').classList.add('hidden');
    }
  }

  async function openDraftModal(leadId) {
    const lid = Number(leadId || 0);
    if (lid <= 0 || !CURRENT) return;

    $('draft_lead_id').value = String(lid);
    $('draftLeadInfo').textContent = `${CURRENT.nome || 'Cliente'} • Lead #${lid}`;
    resetDraftModalState();
    $('modalDraft').classList.remove('hidden');
    await loadDraftHistory(lid);
  }

  function closeDraftModal() {
    $('modalDraft').classList.add('hidden');
  }

  function downloadCurrentDraft() {
    const content = sanitizeDraftHtml($('draftHtmlOutput').value || '');
    if (!content) {
      alert('Gere ou abra uma minuta antes de baixar em PDF.');
      return;
    }

    const win = window.open('', '_blank', 'noopener,noreferrer');
    if (!win) {
      alert('O navegador bloqueou a abertura da janela de impressao.');
      return;
    }

    win.document.write(`
      <html>
        <head>
          <meta charset="utf-8" />
          <title>Minuta Juridica</title>
          <style>
            body { font-family: Arial, sans-serif; padding: 50px; line-height: 1.6; color: #111827; }
            h3 { text-align: center; text-transform: uppercase; margin-bottom: 30px; }
            p { text-align: justify; margin-bottom: 12px; }
            ul { margin: 0 0 12px 20px; }
            li { margin-bottom: 6px; }
          </style>
        </head>
        <body>${content}</body>
      </html>
    `);
    win.document.close();
    win.focus();
    win.print();
  }

  async function submitGenerateDraft(e) {
    e.preventDefault();
    const leadId = Number($('draft_lead_id').value || 0);
    if (leadId <= 0) {
      alert('Lead invalido para gerar minuta.');
      return;
    }

    const type = String($('draft_type').value || 'peticao_inicial').trim() || 'peticao_inicial';
    const lawyerInstructions = String($('draft_instructions').value || '').trim();

    $('draftStatus').textContent = 'Gerando minuta...';
    $('draftLoading').classList.remove('hidden');
    $('draftResultArea').classList.add('hidden');
    $('btnDraftGenerate').disabled = true;

    try {
      const j = await Rpost('/api/generate-document.php', {
        lead_id: leadId,
        type,
        lawyer_instructions: lawyerInstructions
      });

      const html = String(j.data?.html || '').trim();
      const docId = Number(j.data?.doc_id || 0);
      renderDraftOutput(html, false, docId > 0 ? docId : null);
      $('draftStatus').textContent = 'Minuta gerada com sucesso.';
      setTimeout(() => { $('draftStatus').textContent = ''; }, 1800);

      await loadDraftHistory(leadId);

      if (CURRENT) {
        await loadTimeline();
      }
    } catch (err) {
      alert(err.message || 'Erro ao gerar minuta.');
      $('draftStatus').textContent = '';
    } finally {
      $('draftLoading').classList.add('hidden');
      $('btnDraftGenerate').disabled = false;
    }
  }

  async function copyDraftHtmlOutput() {
    const html = String($('draftHtmlOutput').value || '').trim();
    if (!html) {
      alert('Nao ha conteudo para copiar.');
      return;
    }
    try {
      await navigator.clipboard.writeText(html);
      $('draftStatus').textContent = 'HTML copiado.';
      setTimeout(() => { $('draftStatus').textContent = ''; }, 1200);
    } catch {
      alert('Nao foi possivel copiar automaticamente.');
    }
  }

  async function submitLawyerDecision(e) {
    e.preventDefault();
    if (!CURRENT) return;

    const form = $('formLawyerDecision');
    const data = Object.fromEntries(new FormData(form).entries());
    data.lead_id = Number(data.lead_id || 0);

    if (!data.lead_id || !data.decisao) {
      alert('Dados insuficientes para registrar a decisão.');
      return;
    }

    const submitBtn = form.querySelector('button[type="submit"]');
    if (submitBtn) submitBtn.disabled = true;
    $('rightStatus').textContent = 'Registrando decisão...';

    try {
      await Rpost('/api/lawyer-decision.php', data);
      closeDecisionModal();
      form.reset();
      await loadTimeline();
      $('rightStatus').textContent = 'Decisão registrada com sucesso.';
      setTimeout(() => { $('rightStatus').textContent = ''; }, 1400);
    } catch (err) {
      alert(err.message || 'Erro ao processar requisição.');
      $('rightStatus').textContent = '';
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  }

  // eventos
  $('btnReload').addEventListener('click', loadConversations);
  $('btnReloadMsgs').addEventListener('click', () => CURRENT && loadTimeline());
  $('btnDecision').addEventListener('click', () => CURRENT && openDecisionModal(CURRENT.lead_id));
  $('btnGenerateDraft').addEventListener('click', () => CURRENT && openDraftModal(CURRENT.lead_id));

  $('st_open').addEventListener('click', () => { CURRENT_STATUS = 'open'; setStatusChip('open'); loadConversations(); });
  $('st_closed').addEventListener('click', () => { CURRENT_STATUS = 'closed'; setStatusChip('closed'); loadConversations(); });
  $('st_all').addEventListener('click', () => { CURRENT_STATUS = 'all'; setStatusChip('all'); loadConversations(); });

  $('mine').addEventListener('change', (e) => {
    MINE_ONLY = !!e.target.checked;
    loadConversations();
  });

  let __deb = null;
  $('q').addEventListener('input', () => {
    clearTimeout(__deb);
    __deb = setTimeout(loadConversations, 280);
  });
  $('q').addEventListener('keydown', (e) => {
    if (e.key === 'Enter') {
      clearTimeout(__deb);
      loadConversations();
    }
  });

  $('tpl').addEventListener('change', (e) => fillTemplate(e.target.value));

  $('btnSendOut').addEventListener('click', () => send('out'));
  $('btnSimIn').addEventListener('click', () => send('in'));
  $('btnCopyClientLink').addEventListener('click', copyClientPortalLink);
  $('btnSharePortalWhats').addEventListener('click', shareCurrentPortalWhatsApp);
  $('btnPreviewPortal').addEventListener('click', previewCurrentPortal);
  $('btnCopyLead').addEventListener('click', copyLead);
  $('btnAssignMe').addEventListener('click', assignMe);
  $('btnDecisionCancel').addEventListener('click', closeDecisionModal);
  $('formLawyerDecision').addEventListener('submit', submitLawyerDecision);
  $('btnDraftClose').addEventListener('click', closeDraftModal);
  $('btnDraftCloseTop').addEventListener('click', closeDraftModal);
  $('btnReloadDraftHistory').addEventListener('click', () => {
    const lid = Number($('draft_lead_id').value || 0);
    if (lid > 0) loadDraftHistory(lid);
  });
  $('btnBackToDraftForm').addEventListener('click', showDraftForm);
  $('formGenerateDraft').addEventListener('submit', submitGenerateDraft);
  $('btnCopyDraftHtml').addEventListener('click', copyDraftHtmlOutput);
  $('btnDownloadDraftPdf').addEventListener('click', downloadCurrentDraft);

  $('checklist-container').addEventListener('change', async (e) => {
    const cb = e.target.closest('input[type="checkbox"][data-checklist-key]');
    if (!cb) return;

    const lid = Number(CURRENT?.lead_id || 0);
    if (lid <= 0) {
      cb.checked = false;
      return;
    }

    const key = String(cb.dataset.checklistKey || '');
    const next = !!cb.checked;
    const prev = !next;

    cb.disabled = true;
    $('checklistStatus').textContent = 'Salvando...';

    try {
      await toggleChecklistItem(lid, key, next);
      await loadLeadChecklist(lid);
      $('checklistStatus').textContent = 'Checklist salvo';
      setTimeout(() => {
        if (CURRENT && Number(CURRENT.lead_id) === lid) {
          $('checklistStatus').textContent = '';
        }
      }, 1200);
    } catch (err) {
      cb.checked = prev;
      alert(err.message || 'Erro ao salvar checklist.');
      $('checklistStatus').textContent = 'Falha ao salvar';
    } finally {
      cb.disabled = false;
    }
  });

  $('modalDecision').addEventListener('click', (e) => {
    if (e.target && e.target.id === 'modalDecision') closeDecisionModal();
  });
  $('modalDraft').addEventListener('click', (e) => {
    if (e.target && e.target.id === 'modalDraft') closeDraftModal();
  });
  $('draftHistoryList').addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-doc-id]');
    if (!btn) return;
    viewSavedDraft(btn.dataset.docId);
  });
  window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeDecisionModal();
      closeDraftModal();
    }
  });

  $('convList').addEventListener('click', (e) => {
    const btn = e.target.closest('button[data-cid]');
    if (!btn) return;
    openConversationById(btn.dataset.cid);
  });

  (async () => {
    try {
      setStatusChip(CURRENT_STATUS);
      $('mine').checked = false;

      await loadTemplates();
      await loadConversations();

      setRightEnabled(false);
      updateRiskMeter(null);
      clearChecklistUI();
      $('checklistStatus').textContent = 'Selecione um lead';
      $('msgList').innerHTML = `<div class="text-slate-400 text-sm">Selecione uma conversa à esquerda.</div>`;
    } catch (e) {
      $('convList').innerHTML = `<div class="text-red-300 text-sm">Erro: ${escapeHtml(e.message || String(e))}</div>`;
    }
  })();
</script>
</body>
</html>
