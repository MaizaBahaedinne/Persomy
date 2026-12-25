-- Persomy : lien vers le site en ligne d'un projet (affiché sur la fiche projet s'il est renseigné).

ALTER TABLE projects
  ADD COLUMN website_url VARCHAR(255) NULL AFTER client_logo;
