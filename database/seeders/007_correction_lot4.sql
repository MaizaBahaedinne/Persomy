-- Persomy — plan de correction, lot 4 (identité). À appliquer UNE fois, après sauvegarde de la base et accord
-- du propriétaire : php bin/migrate.php --seed
-- « Persomy » comme nom unique : titres (suffixe « | Persomy »), og:site_name, données structurées, llms.txt, pied de page.
UPDATE site_settings SET setting_value = 'Persomy' WHERE setting_key = 'site_name';
