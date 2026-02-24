<?php
declare(strict_types=1);

session_start();

require_once __DIR__ . '/../../includes/helpers.php';

function redirect(string $to): void {
  header("Location: {$to}");
  exit;
}

if (!empty($_SESSION['admin_logged_in'])) {
  redirect('/admin/kanban.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $user = trim((string)($_POST['user'] ?? ''));
  $pass = trim((string)($_POST['pass'] ?? ''));

  // MVP: credenciais via .env (recomendado)
  $envUser = (string)($_ENV['ADMIN_USER'] ?? 'admin');
  $envPass = (string)($_ENV['ADMIN_PASS'] ?? 'admin123');

  if (hash_equals($envUser, $user) && hash_equals($envPass, $pass)) {
    $_SESSION['admin_logged_in'] = true;
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    redirect('/admin/kanban.php');
  }

  $error = 'Usuário ou senha inválidos.';
}
?>
<!doctype html>
<html lang="pt-BR" class="dark">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Admin | POSSESSORIA.AI</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <style>
    body{font-family:Inter,system-ui,-apple-system,"Segoe UI",sans-serif;}
  </style>
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">
  <div class="w-full max-w-md rounded-3xl border border-slate-800 bg-slate-900/60 p-8 shadow-2xl">
    <div class="text-center">
      <div class="inline-flex items-center gap-2 rounded-full border border-slate-700 bg-slate-950/40 px-4 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-300">
        Painel Interno
      </div>
      <h1 class="mt-4 text-2xl font-semibold">POSSESSORIA.AI</h1>
      <p class="mt-2 text-sm text-slate-400">Acesso administrativo</p>
    </div>

    <?php if ($error): ?>
      <div class="mt-6 rounded-2xl border border-red-900/60 bg-red-950/30 p-4 text-sm text-red-200">
        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
      </div>
    <?php endif; ?>

    <form method="post" class="mt-6 space-y-4">
      <div>
        <label class="text-sm text-slate-300">Usuário</label>
        <input name="user" class="mt-2 w-full rounded-2xl border border-slate-700 bg-slate-950/40 px-4 py-3 outline-none focus:ring-2 focus:ring-sky-500" autocomplete="username" />
      </div>
      <div>
        <label class="text-sm text-slate-300">Senha</label>
        <input type="password" name="pass" class="mt-2 w-full rounded-2xl border border-slate-700 bg-slate-950/40 px-4 py-3 outline-none focus:ring-2 focus:ring-sky-500" autocomplete="current-password" />
      </div>
      <button class="w-full rounded-full bg-emerald-500 px-6 py-3 font-semibold text-slate-950 shadow-lg shadow-emerald-500/25 hover:bg-emerald-400">
        Entrar
      </button>

      <p class="text-xs text-slate-500">
        Dica: defina <code>ADMIN_USER</code> e <code>ADMIN_PASS</code> no seu <code>.env</code>.
      </p>
    </form>
  </div>
</body>
</html>
