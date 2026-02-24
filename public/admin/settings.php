<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: /admin/login.php');
    exit;
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$csrf = (string)$_SESSION['csrf'];
$brand = get_branding();
$brandName = (string)($brand['name'] ?? 'POSSESSORIA-AI');
$brandLogo = (string)($brand['logo'] ?? '/assets/default-logo.png');
$brandColor = (string)($brand['color'] ?? '#10b981');
$brandColor = preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $brandColor) ? $brandColor : '#10b981';
$brandFooter = (string)($brand['footer'] ?? 'Inteligencia Juridica Assistida');
$brandDevCredit = (string)($brand['dev_credit'] ?? 'Desenvolvido por [Sua Empresa/Seu Nome]');
?>
<!doctype html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Configuracoes | <?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    :root { --brand-color: <?= htmlspecialchars($brandColor, ENT_QUOTES, 'UTF-8') ?>; }
    body { font-family: Inter, system-ui, -apple-system, "Segoe UI", sans-serif; }
    .glass { background: linear-gradient(145deg, rgba(2,6,23,.72), rgba(15,23,42,.55)); border: 1px solid rgba(51,65,85,.62); backdrop-filter: blur(10px); }
    .brand-ring { border-color: var(--brand-color) !important; }
  </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100">
  <div class="mx-auto max-w-6xl px-4 py-6">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full border border-slate-800 bg-slate-900/60 px-4 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-300">
          White Label
        </div>
        <h1 class="mt-3 text-2xl font-semibold">Configuracoes de Marca</h1>
        <p class="mt-1 text-sm text-slate-400">Ajuste nome, logo, cor e rodape para personalizar todo o sistema.</p>
      </div>

      <div class="flex flex-wrap items-center gap-3">
        <a href="/admin/dashboard.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">Dashboard</a>
        <a href="/admin/inbox.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">Inbox</a>
        <a href="/admin/kanban.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">Kanban</a>
        <a href="/admin/logout.php" class="rounded-full border border-slate-700 px-4 py-2 text-sm font-semibold text-slate-200 hover:border-slate-500 hover:text-white">Sair</a>
      </div>
    </header>

    <main class="mt-6 grid gap-4 lg:grid-cols-[1.2fr_1fr]">
      <section class="glass rounded-3xl p-6">
        <h2 class="text-sm font-semibold uppercase tracking-[0.2em] text-slate-300">Identidade do Escritorio</h2>
        <form id="formBranding" class="mt-4 space-y-4">
          <div>
            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400" for="brand_name">Nome do escritorio</label>
            <input id="brand_name" name="brand_name" value="<?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?>" required
              class="mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900/60 px-4 py-3 text-sm text-slate-100 outline-none focus:ring-2 focus:ring-sky-500" />
          </div>

          <div>
            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400" for="brand_logo_url">Logo (URL)</label>
            <input id="brand_logo_url" name="brand_logo_url" value="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="https://exemplo.com/logo.png"
              class="mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900/60 px-4 py-3 text-sm text-slate-100 outline-none focus:ring-2 focus:ring-sky-500" />
          </div>

          <div class="grid gap-3 sm:grid-cols-[1fr_70px]">
            <div>
              <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400" for="brand_color_primary">Cor principal (HEX)</label>
              <input id="brand_color_primary" name="brand_color_primary" value="<?= htmlspecialchars($brandColor, ENT_QUOTES, 'UTF-8') ?>"
                placeholder="#10b981"
                class="mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900/60 px-4 py-3 text-sm text-slate-100 outline-none focus:ring-2 focus:ring-sky-500" />
            </div>
            <div>
              <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400" for="brand_color_picker">Preview</label>
              <input id="brand_color_picker" type="color" value="<?= htmlspecialchars($brandColor, ENT_QUOTES, 'UTF-8') ?>"
                class="mt-2 h-[46px] w-full rounded-xl border border-slate-700 bg-slate-900 p-1" />
            </div>
          </div>

          <div>
            <label class="text-xs font-semibold uppercase tracking-[0.2em] text-slate-400" for="brand_footer_text">Texto de rodape</label>
            <input id="brand_footer_text" name="brand_footer_text" value="<?= htmlspecialchars($brandFooter, ENT_QUOTES, 'UTF-8') ?>"
              class="mt-2 w-full rounded-2xl border border-slate-700 bg-slate-900/60 px-4 py-3 text-sm text-slate-100 outline-none focus:ring-2 focus:ring-sky-500" />
          </div>

          <div class="flex flex-wrap items-center gap-3">
            <button id="btnSaveBranding" type="submit" class="rounded-full px-5 py-2.5 text-sm font-semibold text-slate-950" style="background: var(--brand-color);">
              Salvar configuracoes
            </button>
            <span id="saveStatus" class="text-xs text-slate-400"></span>
          </div>
        </form>
      </section>

      <aside class="glass rounded-3xl p-6">
        <h2 class="text-sm font-semibold uppercase tracking-[0.2em] text-slate-300">Preview da Marca</h2>
        <div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/55 p-5 brand-ring">
          <div class="flex items-center gap-3">
            <img id="previewLogo" src="<?= htmlspecialchars($brandLogo, ENT_QUOTES, 'UTF-8') ?>" alt="Logo"
              class="h-10 w-auto rounded object-contain bg-slate-950/60 p-1" onerror="this.style.display='none';" />
            <div>
              <p id="previewName" class="text-base font-semibold"><?= htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8') ?></p>
              <p class="text-xs text-slate-400">Portal e documentos personalizados</p>
            </div>
          </div>
          <div class="mt-5 rounded-xl border border-slate-800 bg-slate-950/60 p-4">
            <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Rodape</p>
            <p id="previewFooter" class="mt-2 text-sm text-slate-200"><?= htmlspecialchars($brandFooter, ENT_QUOTES, 'UTF-8') ?></p>
          </div>
          <button id="previewCta" type="button" class="mt-4 w-full rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-950" style="background: var(--brand-color);">
            Botao com cor da marca
          </button>
        </div>

        <div class="mt-4 rounded-2xl border border-slate-800 bg-slate-900/40 p-4 text-xs text-slate-400">
          <p>Credito tecnico:</p>
          <p class="mt-1 text-slate-300"><?= htmlspecialchars($brandDevCredit, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
      </aside>
    </main>
  </div>

  <script>
    const CSRF = <?= json_encode($csrf) ?>;
    const $ = (id) => document.getElementById(id);

    function normHex(input) {
      const raw = String(input || '').trim();
      if (/^#[0-9a-fA-F]{6}$/.test(raw)) return raw;
      if (/^#[0-9a-fA-F]{3}$/.test(raw)) {
        const h = raw.slice(1);
        return `#${h[0]}${h[0]}${h[1]}${h[1]}${h[2]}${h[2]}`;
      }
      return '#10b981';
    }

    function applyPreview() {
      const name = ($('brand_name').value || '').trim() || 'POSSESSORIA-AI';
      const logo = ($('brand_logo_url').value || '').trim() || '/assets/default-logo.png';
      const footer = ($('brand_footer_text').value || '').trim() || 'Inteligencia Juridica Assistida';
      const color = normHex(($('brand_color_primary').value || '').trim());

      document.documentElement.style.setProperty('--brand-color', color);
      $('previewName').textContent = name;
      $('previewFooter').textContent = footer;
      $('previewLogo').src = logo;
      $('previewLogo').style.display = '';
      $('brand_color_picker').value = color;
    }

    async function saveBranding(e) {
      e.preventDefault();

      const status = $('saveStatus');
      const btn = $('btnSaveBranding');
      const payload = {
        brand_name: ($('brand_name').value || '').trim(),
        brand_logo_url: ($('brand_logo_url').value || '').trim(),
        brand_color_primary: normHex(($('brand_color_primary').value || '').trim()),
        brand_footer_text: ($('brand_footer_text').value || '').trim(),
      };

      status.textContent = 'Salvando...';
      btn.disabled = true;

      try {
        const resp = await fetch('/api/update-settings.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF,
          },
          body: JSON.stringify(payload),
        });

        const txt = await resp.text();
        let json = {};
        try { json = JSON.parse(txt || '{}'); } catch (_) {}

        if (!resp.ok || !json.ok) {
          throw new Error(json.error || 'Falha ao salvar configuracoes.');
        }

        status.textContent = json.data?.message || 'Configuracoes salvas.';
        applyPreview();
        setTimeout(() => {
          if (status.textContent === (json.data?.message || 'Configuracoes salvas.')) status.textContent = '';
        }, 1800);
      } catch (err) {
        status.textContent = err.message || 'Erro ao salvar.';
      } finally {
        btn.disabled = false;
      }
    }

    $('formBranding').addEventListener('submit', saveBranding);

    $('brand_name').addEventListener('input', applyPreview);
    $('brand_logo_url').addEventListener('input', applyPreview);
    $('brand_color_primary').addEventListener('input', applyPreview);
    $('brand_footer_text').addEventListener('input', applyPreview);
    $('brand_color_picker').addEventListener('input', (e) => {
      $('brand_color_primary').value = e.target.value;
      applyPreview();
    });

    applyPreview();
  </script>
</body>
</html>
