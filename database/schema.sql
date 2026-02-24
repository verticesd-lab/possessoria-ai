CREATE DATABASE IF NOT EXISTS possessoria_ai
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE possessoria_ai;

-- =========================
-- USUÁRIOS ADMIN
-- =========================
CREATE TABLE IF NOT EXISTS users_admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =========================
-- LEADS (NÚCLEO)
-- =========================
CREATE TABLE IF NOT EXISTS leads (
  id INT AUTO_INCREMENT PRIMARY KEY,

  -- Contato
  nome VARCHAR(190) NOT NULL,
  email VARCHAR(190) NULL,
  telefone VARCHAR(40) NOT NULL,

  -- Imóvel
  tipo_imovel ENUM('urbano','rural') NOT NULL,
  cidade_uf VARCHAR(190) NULL,
  endereco_texto VARCHAR(255) NULL,
  latitude_longitude VARCHAR(100) NULL,

  -- Perfil / Conflito
  perfil_solicitante ENUM('possuidor','proprietario','herdeiro','inquilino','outro') NULL,
  situacao ENUM('esbulho','turbacao','ameaca','conflito_familiar','limites_vizinho','outro') NOT NULL,

  -- Tempo
  data_fato DATE NULL,
  dias_desde_fato INT NULL,
  status_forca ENUM('forca_nova','forca_velha') NULL,

  -- Provas / Risco
  provas_json JSON NULL,
  pode_enviar_docs ENUM('sim','nao','depois') NULL,
  risco_flags_json JSON NULL,

  -- Inputs
  urgencia_raw ENUM('baixa','media','alta') NULL,
  risco_imediato_raw ENUM('sim','nao') NULL,
  melhor_horario VARCHAR(120) NULL,
  relato TEXT NULL,

  -- Agro
  car_numero VARCHAR(80) NULL,
  ccir_numero VARCHAR(80) NULL,
  itr_info VARCHAR(120) NULL,

  -- IA
  tipo_acao_sugerida ENUM('reintegracao','manutencao','interdito','orientacao') NULL,
  enquadramento ENUM('esbulho','turbacao','ameaca','conflito_familiar','limites_vizinho','outro') NULL,
  liminar_indicada ENUM('sim','nao','depende') NULL,
  motivo_liminar VARCHAR(255) NULL,
  urgencia_ai ENUM('baixa','media','alta') NULL,
  score_potencial INT NULL,
  checklist_provas_json JSON NULL,
  checklist_liminar_json JSON NULL,
  tags_ai_json JSON NULL,
  resumo_ai TEXT NULL,
  proximo_passo_sugerido ENUM('contato_imediato','solicitar_documentos','agendar_reuniao','orientar_extrajudicial') NULL,
  fundamento_legal_provavel_json JSON NULL,

  -- CRM / Escritório
  status_kanban ENUM(
    'triagem_critica',
    'analise_provas',
    'peticionamento_urgente',
    'audiencia_justificacao',
    'cumprimento_mandado',
    'pos_crise_indicacao',
    'encerrado',
    'descartado',
    'sem_ia'
  ) NOT NULL DEFAULT 'triagem_critica',

  responsavel_user_id INT NULL,
  prazo_sla_at DATETIME NULL,
  lembrete_at DATETIME NULL,

  origem ENUM('quiz','whatsapp','manual') NOT NULL DEFAULT 'quiz',

  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

  INDEX idx_status (status_kanban),
  INDEX idx_tel (telefone),
  INDEX idx_forca (status_forca),
  CONSTRAINT fk_leads_resp FOREIGN KEY (responsavel_user_id)
    REFERENCES users_admin(id)
    ON DELETE SET NULL
) ENGINE=InnoDB;

-- =========================
-- NOTAS
-- =========================
CREATE TABLE IF NOT EXISTS lead_notes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lead_id INT NOT NULL,
  note TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notes_lead FOREIGN KEY (lead_id)
    REFERENCES leads(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================
-- CHECKLIST POR ITEM
-- =========================
CREATE TABLE IF NOT EXISTS lead_checklist (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lead_id INT NOT NULL,
  item_key VARCHAR(120) NOT NULL,
  completed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lead_item (lead_id, item_key),
  INDEX idx_lead_completed (lead_id, completed),
  CONSTRAINT fk_checklist_lead FOREIGN KEY (lead_id)
    REFERENCES leads(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;

-- =========================
-- EVENTOS / AUDITORIA
-- =========================
CREATE TABLE IF NOT EXISTS lead_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lead_id INT NOT NULL,
  event_type VARCHAR(60) NOT NULL,
  payload_json JSON NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_event_type (event_type),
  CONSTRAINT fk_events_lead FOREIGN KEY (lead_id)
    REFERENCES leads(id)
    ON DELETE CASCADE
) ENGINE=InnoDB;
