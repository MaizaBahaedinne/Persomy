-- Persomy : certifications affichées sur la vitrine (gérées dans Administration > Certifications).
-- Une certification n'est affichée que si elle est active et non expirée (valid_until vide ou à venir).

CREATE TABLE IF NOT EXISTS certifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  logo VARCHAR(80) NULL,
  url VARCHAR(255) NULL,
  year_obtained SMALLINT UNSIGNED NULL,
  valid_until DATE NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_certifications_sort (is_active, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certification_translations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  certification_id INT UNSIGNED NOT NULL,
  locale VARCHAR(5) NOT NULL,
  title VARCHAR(200) NOT NULL DEFAULT '',
  issuer VARCHAR(200) NOT NULL DEFAULT '',
  description VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_certification_locale (certification_id, locale),
  CONSTRAINT fk_cert_tr_certification FOREIGN KEY (certification_id) REFERENCES certifications (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
