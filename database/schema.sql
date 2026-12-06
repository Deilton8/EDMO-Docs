-- EDMO Docs — esquema da base de dados (MySQL 5.7+ / MariaDB 10.3+)
-- Cada instrução termina com ";" no fim da linha (o instalador executa-as uma a uma).

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(120) NOT NULL,
  username      VARCHAR(40) NOT NULL,
  email         VARCHAR(190) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','operator') NOT NULL DEFAULT 'operator',
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at    DATETIME NOT NULL,
  updated_at    DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  identifier   VARCHAR(190) NOT NULL,
  ip           VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_attempts_identifier (identifier, attempted_at),
  KEY idx_attempts_ip (ip, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  setting_key   VARCHAR(64) NOT NULL,
  setting_value MEDIUMTEXT NOT NULL,
  updated_at    DATETIME NOT NULL,
  PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clients (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name       VARCHAR(190) NOT NULL,
  nuit       VARCHAR(30) NOT NULL DEFAULT '',
  address    VARCHAR(255) NOT NULL DEFAULT '',
  city       VARCHAR(100) NOT NULL DEFAULT '',
  mobile     VARCHAR(40) NOT NULL DEFAULT '',
  phone      VARCHAR(40) NOT NULL DEFAULT '',
  email      VARCHAR(190) NOT NULL DEFAULT '',
  notes      VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_clients_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sequences (
  doc_type    VARCHAR(20) NOT NULL,
  seq_year    SMALLINT UNSIGNED NOT NULL,
  last_number INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (doc_type, seq_year)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS documents (
  id                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  doc_type            ENUM('invoice','receipt','delivery') NOT NULL,
  status              ENUM('draft','issued','cancelled') NOT NULL DEFAULT 'draft',
  number_year         SMALLINT UNSIGNED NULL,
  number_seq          INT UNSIGNED NULL,
  number_label        VARCHAR(40) NULL,
  issue_date          DATE NOT NULL,
  due_date            DATE NULL,
  client_id           INT UNSIGNED NULL,
  related_id          BIGINT UNSIGNED NULL,
  party_name          VARCHAR(190) NOT NULL DEFAULT '',
  party_nuit          VARCHAR(30) NOT NULL DEFAULT '',
  party_address       VARCHAR(255) NOT NULL DEFAULT '',
  party_city          VARCHAR(100) NOT NULL DEFAULT '',
  party_mobile        VARCHAR(40) NOT NULL DEFAULT '',
  party_phone         VARCHAR(40) NOT NULL DEFAULT '',
  party_email         VARCHAR(190) NOT NULL DEFAULT '',
  currency            VARCHAR(8) NOT NULL DEFAULT 'MT',
  vat_rate_bp         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  discount_commercial DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  discount_financial  DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  subtotal            DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  tax_base            DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  vat_amount          DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  total               DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  notes               TEXT NULL,
  data                MEDIUMTEXT NULL,
  issued_at           DATETIME NULL,
  issued_by           INT UNSIGNED NULL,
  cancelled_at        DATETIME NULL,
  cancelled_by        INT UNSIGNED NULL,
  cancel_reason       VARCHAR(255) NULL,
  created_by          INT UNSIGNED NULL,
  created_at          DATETIME NOT NULL,
  updated_at          DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_documents_number (doc_type, number_label),
  KEY idx_documents_list (doc_type, status, issue_date),
  KEY idx_documents_client (client_id),
  KEY idx_documents_related (related_id),
  CONSTRAINT fk_documents_client FOREIGN KEY (client_id) REFERENCES clients (id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_related FOREIGN KEY (related_id) REFERENCES documents (id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_created_by FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_issued_by FOREIGN KEY (issued_by) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_documents_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS document_items (
  id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  document_id BIGINT UNSIGNED NOT NULL,
  position    SMALLINT UNSIGNED NOT NULL,
  description VARCHAR(500) NOT NULL,
  quantity    DECIMAL(12,3) NOT NULL DEFAULT 1.000,
  unit        VARCHAR(20) NOT NULL DEFAULT '',
  unit_price  DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  line_total  DECIMAL(16,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id),
  KEY idx_items_document (document_id, position),
  CONSTRAINT fk_items_document FOREIGN KEY (document_id) REFERENCES documents (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_log (
  id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  user_name  VARCHAR(120) NOT NULL DEFAULT '',
  action     VARCHAR(40) NOT NULL,
  entity     VARCHAR(30) NOT NULL DEFAULT '',
  entity_id  BIGINT UNSIGNED NULL,
  details    VARCHAR(500) NOT NULL DEFAULT '',
  ip         VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_audit_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
