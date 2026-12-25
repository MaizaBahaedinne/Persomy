-- Persomy : une page par service (contenu, FAQ, titre et description SEO propres, projet lié).
-- Une page service n'est publiée que lorsque son contenu est renseigné (sinon 404, hors sitemap).

ALTER TABLE service_translations
  ADD COLUMN meta_title VARCHAR(200) NOT NULL DEFAULT '' AFTER summary,
  ADD COLUMN meta_description VARCHAR(320) NOT NULL DEFAULT '' AFTER meta_title,
  ADD COLUMN content MEDIUMTEXT NULL AFTER meta_description,
  ADD COLUMN faq TEXT NULL AFTER content;

ALTER TABLE services
  ADD COLUMN project_id INT UNSIGNED NULL AFTER icon,
  ADD CONSTRAINT fk_services_project FOREIGN KEY (project_id) REFERENCES projects (id) ON DELETE SET NULL;
