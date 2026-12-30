-- Persomy : avis clients déposés depuis l'espace client du CRM sur un projet terminé.
-- Un avis n'est affiché sur le site qu'après relecture et publication dans le CRM (Site web > Avis clients),
-- et seulement si le client a donné son accord à la publication (consent_at). Le texte reste dans la langue du client.

CREATE TABLE IF NOT EXISTS testimonials (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NULL,
  crm_project_id BIGINT UNSIGNED NULL,
  crm_company_id BIGINT UNSIGNED NULL,
  author_name VARCHAR(120) NOT NULL,
  author_role VARCHAR(120) NULL,
  company_name VARCHAR(150) NULL,
  rating TINYINT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  locale VARCHAR(5) NOT NULL DEFAULT 'fr',
  is_published TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL,
  sort_order INT NOT NULL DEFAULT 0,
  consent_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_testimonials_crm_project (crm_project_id),
  KEY idx_testimonials_published (is_published, sort_order, published_at),
  KEY idx_testimonials_project (project_id),
  CONSTRAINT fk_testimonials_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
