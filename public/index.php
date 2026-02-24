<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="pt-BR">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>POSSESSORIA.AI | Triagem Jurídica</title>
    <meta name="description" content="Triagem jurídica rápida para proteção possessória. Responda em poucos passos e receba orientação especializada." />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
      :root {
        color-scheme: dark;
        --navy: #0f172a;
        --card: #0b1220;
        --card-soft: #111827;
        --slate: #334155;
        --emerald: #10b981;
        --sky: #0ea5e9;
      }

      body {
        font-family: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
        background:
          radial-gradient(circle at 10% 10%, rgba(16, 185, 129, 0.16), transparent 40%),
          radial-gradient(circle at 90% 0%, rgba(14, 165, 233, 0.18), transparent 45%),
          linear-gradient(160deg, rgba(15, 23, 42, 0.95), rgba(11, 18, 32, 0.95)),
          var(--navy);
        min-height: 100vh;
        position: relative;
      }

      body::before {
        content: "";
        position: fixed;
        inset: 0;
        background-image:
          linear-gradient(rgba(148, 163, 184, 0.07) 1px, transparent 1px),
          linear-gradient(90deg, rgba(148, 163, 184, 0.06) 1px, transparent 1px);
        background-size: 42px 42px;
        opacity: 0.2;
        pointer-events: none;
        z-index: 0;
      }

      .glass-card {
        background: linear-gradient(145deg, rgba(11, 18, 32, 0.98), rgba(15, 23, 42, 0.92));
        border: 1px solid rgba(51, 65, 85, 0.7);
        box-shadow: 0 20px 60px rgba(2, 6, 23, 0.55);
        backdrop-filter: blur(10px);
      }

      .step {
        opacity: 0;
        transform: translateY(18px);
        pointer-events: none;
        position: absolute;
        inset: 0;
        transition: opacity 0.35s ease, transform 0.35s ease;
      }

      .step.active {
        opacity: 1;
        transform: translateY(0);
        pointer-events: auto;
        position: relative;
      }

      .option-btn {
        width: 100%;
        text-align: left;
        border-radius: 16px;
        border: 1px solid rgba(51, 65, 85, 0.9);
        padding: 16px 18px;
        background: rgba(11, 18, 32, 0.7);
        color: #e2e8f0;
        transition: transform 0.2s ease, border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
      }

      .option-btn:hover {
        transform: translateY(-2px);
        border-color: rgba(14, 165, 233, 0.75);
        box-shadow: 0 10px 30px rgba(14, 165, 233, 0.15);
      }

      .option-btn.selected {
        border-color: rgba(16, 185, 129, 0.9);
        background: rgba(16, 185, 129, 0.12);
        box-shadow: 0 12px 34px rgba(16, 185, 129, 0.18);
      }

      .input-field {
        width: 100%;
        border-radius: 14px;
        border: 1px solid rgba(51, 65, 85, 0.9);
        background: rgba(15, 23, 42, 0.65);
        color: #e2e8f0;
        padding: 12px 14px;
        transition: border-color 0.2s ease, box-shadow 0.2s ease;
      }

      .input-field:focus {
        outline: none;
        border-color: rgba(14, 165, 233, 0.9);
        box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.2);
      }

      .input-field.input-error {
        border-color: rgba(248, 113, 113, 0.9);
        box-shadow: 0 0 0 3px rgba(248, 113, 113, 0.2);
      }

      .error-msg {
        display: none;
        color: #f87171;
        font-size: 0.9rem;
        margin-top: 10px;
      }

      .error-msg.visible {
        display: block;
      }

      .progress-track {
        background: rgba(30, 41, 59, 0.6);
      }

      .progress-fill {
        background: linear-gradient(90deg, var(--emerald), var(--sky));
        transition: width 0.4s ease;
      }

      .pill {
        border-radius: 999px;
        border: 1px solid rgba(51, 65, 85, 0.7);
        padding: 6px 12px;
        font-size: 0.75rem;
        color: #94a3b8;
      }
    </style>
  </head>
  <body class="text-slate-100 antialiased">
    <div class="relative z-10 min-h-screen px-4 py-10 sm:px-6 sm:py-16">
      <div class="mx-auto max-w-4xl">
        <header class="text-center sm:text-left">
          <div class="inline-flex items-center gap-3 rounded-full border border-slate-700/70 bg-slate-900/60 px-4 py-2 text-xs font-semibold uppercase tracking-[0.3em] text-emerald-300">
            Triagem Jurídica Premium
          </div>
          <h1 class="mt-5 text-3xl font-semibold text-slate-50 sm:text-4xl">
            POSSESSORIA.AI
          </h1>
          <p class="mt-3 max-w-2xl text-base text-slate-300">
            Responda em poucos passos e receba orientação estratégica sobre sua situação possessória.
          </p>
        </header>

        <main class="mt-8">
          <div class="glass-card rounded-3xl p-6 sm:p-10">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
              <div>
                <p class="text-sm uppercase tracking-[0.25em] text-slate-400">Fluxo protegido</p>
                <p class="mt-2 text-lg font-semibold text-slate-50">Triagem confidencial e segura</p>
              </div>
              <div class="flex items-center gap-3">
                <span class="pill">Tempo médio: 2-3 min</span>
                <span class="pill">Mobile first</span>
              </div>
            </div>

            <div class="mt-8">
              <div class="flex items-center justify-between text-xs text-slate-400">
                <span id="stepCounter" aria-live="polite">Etapa 1 de 11</span>
                <span id="stepHint">Preencha com atenção</span>
              </div>
              <div class="progress-track mt-3 h-2 w-full overflow-hidden rounded-full">
                <div id="progressBar" class="progress-fill h-full w-[9%]" role="progressbar" aria-valuenow="1" aria-valuemin="1" aria-valuemax="11"></div>
              </div>
            </div>

            <div id="stepContainer" class="relative mt-8 min-h-[320px]">
              <section class="step active" data-step="0" data-autonext="true">
                <h2 class="text-2xl font-semibold text-slate-50">Tipo de imóvel</h2>
                <p class="mt-2 text-sm text-slate-400">Escolha a natureza do imóvel em disputa.</p>
                <div class="mt-6 grid gap-3">
                  <button type="button" class="option-btn" data-field="tipo_imovel" data-value="urbano" aria-label="Imóvel urbano">
                    Urbano
                  </button>
                  <button type="button" class="option-btn" data-field="tipo_imovel" data-value="rural" aria-label="Imóvel rural">
                    Rural
                  </button>
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="1" data-autonext="true">
                <h2 class="text-2xl font-semibold text-slate-50">Qual a situação?</h2>
                <p class="mt-2 text-sm text-slate-400">Selecione o cenário que melhor descreve sua demanda.</p>
                <div class="mt-6 grid gap-3">
                  <button type="button" class="option-btn" data-field="situacao" data-value="esbulho" aria-label="Esbulho: perdi a posse ou invadiram">
                    <span class="font-semibold text-slate-50">Esbulho</span>
                    <span class="mt-1 block text-sm text-slate-400">Perdi a posse / invadiram</span>
                  </button>
                  <button type="button" class="option-btn" data-field="situacao" data-value="turbacao" aria-label="Turbação: estão perturbando meu uso">
                    <span class="font-semibold text-slate-50">Turbação</span>
                    <span class="mt-1 block text-sm text-slate-400">Estão perturbando meu uso</span>
                  </button>
                  <button type="button" class="option-btn" data-field="situacao" data-value="ameaca" aria-label="Ameaça: estão ameaçando invadir">
                    <span class="font-semibold text-slate-50">Ameaça</span>
                    <span class="mt-1 block text-sm text-slate-400">Estão ameaçando invadir</span>
                  </button>
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="2">
                <div class="flex items-center gap-3">
                  <h2 class="text-2xl font-semibold text-slate-50">Data do fato</h2>
                  <span class="pill">Opcional</span>
                </div>
                <p class="mt-2 text-sm text-slate-400">Ajuda a identificar FORÇA NOVA ou FORÇA VELHA.</p>
                <div class="mt-6">
                  <label for="data_fato" class="text-sm text-slate-300">Quando ocorreu?</label>
                  <input id="data_fato" type="date" class="input-field mt-3" data-field="data_fato" aria-label="Data do fato" />
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="3">
                <h2 class="text-2xl font-semibold text-slate-50">Cidade/UF</h2>
                <p class="mt-2 text-sm text-slate-400">Obrigatório para localizar a competência.</p>
                <div class="mt-6">
                  <label for="cidade_uf" class="text-sm text-slate-300">Informe sua cidade</label>
                  <input id="cidade_uf" type="text" class="input-field mt-3" data-field="cidade_uf" placeholder="Ex: Goiânia/GO" aria-label="Cidade e UF" />
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="4">
                <div class="flex items-center gap-3">
                  <h2 class="text-2xl font-semibold text-slate-50">Provas que possui</h2>
                  <span class="pill">Opcional</span>
                </div>
                <p class="mt-2 text-sm text-slate-400">Selecione tudo que puder reforçar sua narrativa.</p>
                <div class="mt-6 grid gap-3 sm:grid-cols-2">
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="fotos" aria-label="Fotos" />
                    Fotos
                  </label>
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="videos" aria-label="Vídeos" />
                    Vídeos
                  </label>
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="boletim_ocorrencia" aria-label="Boletim de ocorrência" />
                    Boletim de ocorrência
                  </label>
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="testemunhas" aria-label="Testemunhas" />
                    Testemunhas
                  </label>
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="escritura_matricula" aria-label="Escritura ou matrícula" />
                    Escritura ou matrícula
                  </label>
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="contrato_locacao" aria-label="Contrato de locação" />
                    Contrato de locação
                  </label>
                  <label class="flex cursor-pointer items-center gap-3 rounded-2xl border border-slate-700/70 bg-slate-950/40 px-4 py-3 text-sm text-slate-200 transition hover:border-sky-400/60 sm:col-span-2">
                    <input type="checkbox" class="h-4 w-4 accent-emerald-400" data-field="provas" value="outros" aria-label="Outros" />
                    Outros
                  </label>
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="5">
                <h2 class="text-2xl font-semibold text-slate-50">Relato</h2>
                <p class="mt-2 text-sm text-slate-400">Explique em poucas linhas o que aconteceu.</p>
                <div class="mt-6">
                  <label for="relato" class="text-sm text-slate-300">Seu relato</label>
                  <textarea id="relato" rows="5" class="input-field mt-3" data-field="relato" placeholder="Ex: vizinho mudou a cerca, invadiram, trancaram acesso..." aria-label="Relato detalhado"></textarea>
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="6">
                <h2 class="text-2xl font-semibold text-slate-50">Seu nome completo</h2>
                <p class="mt-2 text-sm text-slate-400">Precisamos identificá-lo corretamente.</p>
                <div class="mt-6">
                  <label for="nome" class="text-sm text-slate-300">Nome</label>
                  <input id="nome" type="text" class="input-field mt-3" data-field="nome" placeholder="Digite seu nome" aria-label="Nome completo" />
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="7">
                <h2 class="text-2xl font-semibold text-slate-50">WhatsApp</h2>
                <p class="mt-2 text-sm text-slate-400">Canal rápido para retorno imediato.</p>
                <div class="mt-6">
                  <label for="telefone" class="text-sm text-slate-300">Número</label>
                  <input id="telefone" type="tel" class="input-field mt-3" data-field="telefone" placeholder="(11) 99999-9999" aria-label="WhatsApp" inputmode="tel" />
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="8">
                <div class="flex items-center gap-3">
                  <h2 class="text-2xl font-semibold text-slate-50">Email</h2>
                  <span class="pill">Opcional</span>
                </div>
                <p class="mt-2 text-sm text-slate-400">Usado apenas para confirmação de recebimento.</p>
                <div class="mt-6">
                  <label for="email" class="text-sm text-slate-300">Email</label>
                  <input
                    id="email"
                    type="email"
                    inputmode="email"
                    autocomplete="email"
                    class="input-field mt-3"
                    data-field="email"
                    placeholder="voce@email.com"
                    aria-label="Email"
                  />
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="9" data-autonext="true">
                <div class="flex items-center gap-3">
                  <h2 class="text-2xl font-semibold text-slate-50">Urgência percebida</h2>
                  <span class="pill">Opcional</span>
                </div>
                <p class="mt-2 text-sm text-slate-400">Escolha o nível de urgência da sua situação.</p>
                <div class="mt-6 grid gap-3">
                  <button type="button" class="option-btn" data-field="urgencia_raw" data-value="baixa" aria-label="Urgência baixa">
                    Baixa
                  </button>
                  <button type="button" class="option-btn" data-field="urgencia_raw" data-value="media" aria-label="Urgência média">
                    Média
                  </button>
                  <button type="button" class="option-btn" data-field="urgencia_raw" data-value="alta" aria-label="Urgência alta">
                    Alta
                  </button>
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>

              <section class="step" data-step="10" data-autonext="true">
                <div class="flex items-center gap-3">
                  <h2 class="text-2xl font-semibold text-slate-50">Risco imediato?</h2>
                  <span class="pill">Opcional</span>
                </div>
                <p class="mt-2 text-sm text-slate-400">Existe ameaça real de agravamento nas próximas horas?</p>
                <div class="mt-6 grid gap-3">
                  <button type="button" class="option-btn" data-field="risco_imediato_raw" data-value="sim" aria-label="Risco imediato: sim">
                    Sim
                  </button>
                  <button type="button" class="option-btn" data-field="risco_imediato_raw" data-value="nao" aria-label="Risco imediato: não">
                    Não
                  </button>
                </div>
                <div class="error-msg" data-error role="alert"></div>
              </section>
            </div>

            <div id="navControls" class="mt-10 flex items-center justify-between gap-4">
              <button id="backBtn" type="button" class="rounded-full border border-slate-600/80 px-6 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-400 hover:text-white" aria-label="Voltar">
                Voltar
              </button>
              <button id="nextBtn" type="button" class="rounded-full bg-emerald-500 px-8 py-3 text-sm font-semibold text-slate-900 shadow-lg shadow-emerald-500/30 transition hover:bg-emerald-400 hover:shadow-emerald-500/50" aria-label="Próximo">
                Próximo
              </button>
            </div>

            <div id="loadingScreen" class="hidden py-12 text-center">
              <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full border border-slate-700/60 bg-slate-900/60">
                <div class="h-8 w-8 animate-spin rounded-full border-2 border-emerald-400 border-t-transparent"></div>
              </div>
              <h3 class="mt-6 text-xl font-semibold text-slate-50">Enviando sua triagem</h3>
              <p class="mt-2 text-sm text-slate-400">Estamos registrando suas informações com segurança.</p>
            </div>

            <div id="successScreen" class="hidden py-8 text-center">
              <div class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500/15">
                <span class="text-2xl text-emerald-300">✓</span>
              </div>
              <h3 class="mt-6 text-2xl font-semibold text-slate-50">Triagem recebida</h3>
              <p class="mt-2 text-sm text-slate-400">ID do lead: <span id="leadId" class="font-semibold text-emerald-300">-</span></p>
              <div class="mt-6 rounded-2xl border border-slate-700/60 bg-slate-900/60 px-5 py-4 text-left text-sm text-slate-300">
                <p class="text-xs uppercase tracking-[0.2em] text-slate-400">Resumo enviado</p>
                <div class="mt-3 grid gap-2">
                  <div><span class="text-slate-400">Tipo de imóvel:</span> <span id="summaryTipo">-</span></div>
                  <div><span class="text-slate-400">Situação:</span> <span id="summarySituacao">-</span></div>
                  <div><span class="text-slate-400">Cidade/UF:</span> <span id="summaryCidade">-</span></div>
                  <div><span class="text-slate-400">Data do fato:</span> <span id="summaryData">-</span></div>
                </div>
              </div>
              <a id="whatsappLink" href="#" target="_blank" rel="noopener" class="mt-8 inline-flex w-full items-center justify-center gap-3 rounded-full bg-sky-500 px-6 py-4 text-base font-semibold text-slate-900 shadow-lg shadow-sky-500/30 transition hover:bg-sky-400 hover:shadow-sky-500/50" aria-label="Falar no WhatsApp agora">
                Falar no WhatsApp agora
              </a>
              <p class="mt-4 text-xs text-slate-400">Ou aguarde retorno de nossa equipe jurídica.</p>
            </div>

            <div id="errorScreen" class="hidden py-8 text-center">
              <div class="mx-auto inline-flex h-16 w-16 items-center justify-center rounded-full bg-red-500/15">
                <span class="text-2xl text-red-300">!</span>
              </div>
              <h3 class="mt-6 text-2xl font-semibold text-slate-50">Não foi possível enviar</h3>
              <p id="errorMessage" class="mt-2 text-sm text-slate-400">Tente novamente em instantes.</p>
              <button id="retryBtn" type="button" class="mt-6 inline-flex items-center justify-center rounded-full border border-slate-600/80 px-6 py-3 text-sm font-semibold text-slate-200 transition hover:border-slate-400 hover:text-white" aria-label="Tentar novamente">
                Tentar novamente
              </button>
            </div>

            <p class="mt-8 text-xs text-slate-500">
              Ao enviar, você autoriza o contato para fins de triagem jurídica. Seus dados são protegidos.
            </p>
          </div>
        </main>
      </div>
    </div>

    <noscript>
      <div class="mx-auto mt-6 max-w-xl rounded-2xl border border-slate-700/60 bg-slate-900/60 p-4 text-center text-sm text-slate-300">
        Para continuar, habilite o JavaScript no navegador.
      </div>
    </noscript>

    <script>
      const WHATSAPP_NUMBER = "5511999999999";

      const steps = Array.from(document.querySelectorAll(".step"));
      const stepCounter = document.getElementById("stepCounter");
      const progressBar = document.getElementById("progressBar");
      const stepHint = document.getElementById("stepHint");
      const backBtn = document.getElementById("backBtn");
      const nextBtn = document.getElementById("nextBtn");
      const navControls = document.getElementById("navControls");
      const loadingScreen = document.getElementById("loadingScreen");
      const successScreen = document.getElementById("successScreen");
      const errorScreen = document.getElementById("errorScreen");
      const retryBtn = document.getElementById("retryBtn");
      const errorMessage = document.getElementById("errorMessage");

      const emailEl = document.getElementById("email");

      const formData = { provas: [] };
      let currentStep = 0;

      const stepHints = [
        "Escolha uma opção",
        "Selecione o cenário",
        "Informe se souber",
        "Cidade obrigatória",
        "Marque as provas",
        "Descreva o ocorrido",
        "Informe seu nome",
        "WhatsApp para retorno",
        "Email opcional",
        "Nível de urgência",
        "Risco imediato"
      ];

      const normalizeText = (value) => (value || "").trim();

      const formatDateDisplay = (value) => {
        if (!value) return "Não informado";
        const [year, month, day] = value.split("-");
        if (!year || !month || !day) return value;
        return `${day}/${month}/${year}`;
      };

      const computeForcaLabel = (value) => {
        if (!value) return null;
        const parsed = new Date(`${value}T00:00:00`);
        if (Number.isNaN(parsed.getTime())) return null;
        const today = new Date();
        today.setHours(0, 0, 0, 0);
        let diffDays = Math.round((today - parsed) / 86400000);
        if (diffDays < 0) diffDays = 0;
        return diffDays <= 366 ? "FORÇA NOVA" : "FORÇA VELHA";
      };

      const formatPhoneBR = (value) => {
        const digits = value.replace(/\D/g, "").slice(0, 11);
        let formatted = digits;
        if (digits.length >= 11) {
          formatted = `(${digits.slice(0, 2)}) ${digits.slice(2, 7)}-${digits.slice(7)}`;
        } else if (digits.length >= 10) {
          formatted = `(${digits.slice(0, 2)}) ${digits.slice(2, 6)}-${digits.slice(6)}`;
        } else if (digits.length >= 3) {
          formatted = `(${digits.slice(0, 2)}) ${digits.slice(2)}`;
        } else if (digits.length >= 1) {
          formatted = `(${digits}`;
        }
        return { digits, formatted };
      };

      // Labels humanizados no resumo
      const labelTipoImovel = (v) => ({ urbano: "Urbano", rural: "Rural" }[v] || "-");
      const labelSituacao = (v) => ({
        esbulho: "Esbulho (perda/invasão)",
        turbacao: "Turbação (perturbação)",
        ameaca: "Ameaça (risco de invasão)"
      }[v] || "-");

      // Email opcional: vazio OK, preenchido precisa ser válido
      const validateEmailOptional = () => {
        const v = normalizeText(emailEl?.value);
        if (!v) return true;
        return emailEl.checkValidity();
      };

      const setSelectedOption = (field, value, scope) => {
        const container = scope || document;
        const buttons = container.querySelectorAll(`.option-btn[data-field="${field}"]`);
        buttons.forEach((button) => {
          button.classList.toggle("selected", button.dataset.value === value);
        });
      };

      const syncProvas = () => {
        const selected = Array.from(document.querySelectorAll('input[type="checkbox"][data-field="provas"]:checked'))
          .map((input) => input.value);
        formData.provas = selected;
      };

      const clearError = (stepIndex) => {
        const step = steps[stepIndex];
        if (!step) return;
        const error = step.querySelector("[data-error]");
        if (error) {
          error.textContent = "";
          error.classList.remove("visible");
        }
        step.querySelectorAll(".input-field").forEach((input) => input.classList.remove("input-error"));
      };

      const showError = (stepIndex, message) => {
        const step = steps[stepIndex];
        if (!step) return;
        const error = step.querySelector("[data-error]");
        if (error) {
          error.textContent = message;
          error.classList.add("visible");
        }
        step.querySelectorAll(".input-field").forEach((input) => input.classList.add("input-error"));
      };

      const validateStep = (stepIndex) => {
        switch (stepIndex) {
          case 0:
            if (!formData.tipo_imovel) return "Selecione o tipo de imóvel.";
            return null;
          case 1:
            if (!formData.situacao) return "Selecione a situação.";
            return null;
          case 2:
            if (formData.data_fato) {
              const parsed = new Date(`${formData.data_fato}T00:00:00`);
              if (Number.isNaN(parsed.getTime())) return "Informe uma data válida.";
            }
            return null;
          case 3:
            if (!normalizeText(formData.cidade_uf)) return "Informe a cidade/UF.";
            return null;
          case 4:
            return null;
          case 5:
            if (!normalizeText(formData.relato)) return "Escreva um breve relato.";
            return null;
          case 6:
            if (normalizeText(formData.nome).length < 2) return "Informe seu nome completo.";
            return null;
          case 7:
            if (!formData.telefone || formData.telefone.length < 10) return "Informe um WhatsApp válido.";
            return null;
          case 8: {
            // fonte da verdade: input
            if (!validateEmailOptional()) return "Informe um email válido.";
            const v = normalizeText(emailEl.value);
            formData.email = v || "";
            return null;
          }
          case 9:
          case 10:
            return null;
          default:
            return null;
        }
      };

      const updateProgress = () => {
        const total = steps.length;
        const current = currentStep + 1;
        const percentage = Math.round((current / total) * 100);
        stepCounter.textContent = `Etapa ${current} de ${total}`;
        progressBar.style.width = `${percentage}%`;
        progressBar.setAttribute("aria-valuenow", current);
        stepHint.textContent = stepHints[currentStep] || "";
      };

      const showStep = (index) => {
        steps.forEach((step, idx) => {
          step.classList.toggle("active", idx === index);
        });
        backBtn.disabled = index === 0;
        backBtn.classList.toggle("opacity-40", index === 0);
        backBtn.classList.toggle("cursor-not-allowed", index === 0);
        nextBtn.textContent = index === steps.length - 1 ? "Enviar" : "Próximo";
        updateProgress();
      };

      const goNext = () => {
        const error = validateStep(currentStep);
        clearError(currentStep);
        if (error) {
          showError(currentStep, error);
          return;
        }
        if (currentStep === steps.length - 1) {
          submitLead();
          return;
        }
        currentStep = Math.min(currentStep + 1, steps.length - 1);
        showStep(currentStep);
      };

      const goBack = () => {
        if (currentStep === 0) return;
        currentStep = Math.max(currentStep - 1, 0);
        showStep(currentStep);
      };

      const toggleScreens = (screen) => {
        loadingScreen.classList.add("hidden");
        successScreen.classList.add("hidden");
        errorScreen.classList.add("hidden");
        navControls.classList.remove("hidden");
        document.getElementById("stepContainer").classList.remove("hidden");

        // Ajuste profissional do cabeçalho nas telas finais
        if (screen === "loading") {
          stepCounter.textContent = "Enviando...";
          stepHint.textContent = "Aguarde alguns segundos";
        } else if (screen === "success") {
          stepCounter.textContent = "Concluído";
          stepHint.textContent = "Triagem registrada com sucesso";
        } else if (screen === "error") {
          stepCounter.textContent = "Falha no envio";
          stepHint.textContent = "Revise e tente novamente";
        } else {
          // volta ao modo normal
          updateProgress();
        }

        if (screen === "loading") {
          navControls.classList.add("hidden");
          document.getElementById("stepContainer").classList.add("hidden");
          loadingScreen.classList.remove("hidden");
        } else if (screen === "success") {
          navControls.classList.add("hidden");
          document.getElementById("stepContainer").classList.add("hidden");
          successScreen.classList.remove("hidden");
        } else if (screen === "error") {
          navControls.classList.add("hidden");
          document.getElementById("stepContainer").classList.add("hidden");
          errorScreen.classList.remove("hidden");
        }
      };

      const buildPayload = () => {
        const payload = {
          nome: normalizeText(formData.nome),
          telefone: formData.telefone || "",
          tipo_imovel: formData.tipo_imovel || "",
          situacao: formData.situacao || "",
          data_fato: normalizeText(formData.data_fato) || null,
          cidade_uf: normalizeText(formData.cidade_uf) || null,
          relato: normalizeText(formData.relato) || null,
          email: normalizeText(formData.email) || null,
          urgencia_raw: formData.urgencia_raw || null,
          risco_imediato_raw: formData.risco_imediato_raw || null
        };

        if (Array.isArray(formData.provas) && formData.provas.length) {
          payload.provas = formData.provas;
        }

        Object.keys(payload).forEach((key) => {
          if (payload[key] === null || payload[key] === "") {
            delete payload[key];
          }
        });

        return payload;
      };

      const buildWhatsappMessage = (leadId) => {
        const nome = normalizeText(formData.nome) || "Não informado";
        const tipo = labelTipoImovel(formData.tipo_imovel);
        const situacao = labelSituacao(formData.situacao);
        const data = formData.data_fato ? formatDateDisplay(formData.data_fato) : "Não informada";
        const cidade = normalizeText(formData.cidade_uf) || "Não informada";
        const forca = computeForcaLabel(formData.data_fato);

        const lines = [
          `Olá, meu nome é ${nome}.`,
          `Tipo de imóvel: ${tipo}.`,
          `Situação: ${situacao}.`,
          `Data do fato: ${data}.`,
          `Cidade/UF: ${cidade}.`,
          `Lead ID: ${leadId}.`
        ];

        if (forca) {
          lines.push(`Urgência jurídica: ${forca}.`);
        }

        return lines.join("\n");
      };

      const updateSuccessSummary = (leadId) => {
        document.getElementById("leadId").textContent = leadId || "-";
        document.getElementById("summaryTipo").textContent = labelTipoImovel(formData.tipo_imovel);
        document.getElementById("summarySituacao").textContent = labelSituacao(formData.situacao);
        document.getElementById("summaryCidade").textContent = normalizeText(formData.cidade_uf) || "-";
        document.getElementById("summaryData").textContent = formData.data_fato ? formatDateDisplay(formData.data_fato) : "Não informada";
        const whatsappLink = document.getElementById("whatsappLink");
        const message = buildWhatsappMessage(leadId || "-");
        whatsappLink.href = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(message)}`;
      };

      const getFriendlyError = (message) => {
        if (!message) return "Não foi possível enviar. Tente novamente em instantes.";
        const lower = message.toLowerCase();
        if (lower.includes("fetch")) return "Falha de conexão. Verifique sua internet e tente novamente.";
        if (lower.includes("unexpected")) return "Resposta inválida do servidor. Tente novamente em instantes.";
        return message;
      };

      const submitLead = async () => {
        toggleScreens("loading");
        const payload = buildPayload();

        try {
          const response = await fetch("/api/new-lead.php", {
            method: "POST",
            headers: {
              "Content-Type": "application/json"
            },
            body: JSON.stringify(payload)
          });

          const data = await response.json();
          if (!response.ok || !data.ok) {
            throw new Error(data.error || "Não foi possível enviar.");
          }

          updateSuccessSummary(data.data?.lead_id);
          toggleScreens("success");
        } catch (error) {
          const message = error instanceof Error ? error.message : "";
          errorMessage.textContent = getFriendlyError(message);
          toggleScreens("error");
        }
      };

      document.querySelectorAll(".option-btn").forEach((button) => {
        button.addEventListener("click", () => {
          const field = button.dataset.field;
          const value = button.dataset.value;
          formData[field] = value;
          setSelectedOption(field, value, button.closest(".step"));
          clearError(currentStep);

          const step = button.closest(".step");
          if (step && step.dataset.autonext === "true") {
            setTimeout(goNext, 150);
          }
        });
      });

      document.querySelectorAll("input[data-field], textarea[data-field]").forEach((input) => {
        if (input.type === "checkbox") {
          input.addEventListener("change", syncProvas);
          return;
        }

        input.addEventListener("input", (event) => {
          const field = event.target.dataset.field;

          if (field === "telefone") {
            const formatted = formatPhoneBR(event.target.value);
            event.target.value = formatted.formatted;
            formData.telefone = formatted.digits;
            return;
          }

          formData[field] = event.target.value;
        });
      });

      if (emailEl) {
        emailEl.addEventListener("blur", () => {
          if (currentStep === 8) {
            clearError(currentStep);
            if (!validateEmailOptional()) {
              showError(currentStep, "Informe um email válido.");
            }
          }
        });
      }

      backBtn.addEventListener("click", goBack);
      nextBtn.addEventListener("click", goNext);
      retryBtn.addEventListener("click", submitLead);

      document.addEventListener("keydown", (event) => {
        if (event.key !== "Enter") return;
        const activeElement = document.activeElement;
        if (activeElement && activeElement.tagName === "TEXTAREA") return;
        if (activeElement && activeElement.tagName === "BUTTON") return;
        if (activeElement && activeElement.tagName === "INPUT") {
          const type = activeElement.getAttribute("type") || "text";
          if (!["text", "tel", "email", "date"].includes(type)) return;
        }
        event.preventDefault();
        goNext();
      });

      showStep(currentStep);
      syncProvas();
    </script>
  </body>
</html>
