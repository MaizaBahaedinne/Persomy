-- Persomy — plan de correction, lot 2 (contenu en base). À appliquer UNE fois, après sauvegarde de la base
-- et accord du propriétaire : php bin/migrate.php (colonne website_url) puis php bin/migrate.php --seed

-- ---------- Accueil : message fixe (titre = H1, introduction = sous-titre) ----------
UPDATE page_translations SET
  title = 'Logiciels, plateformes et automatisations sur mesure, entre Paris et Tunis',
  intro = 'Nous concevons le site, le logiciel ou l’outil IA qui suit votre façon de travailler, du cadrage à la mise en ligne.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'home');
UPDATE page_translations SET
  title = 'Custom software, platforms and automation, between Paris and Tunis',
  intro = 'We build the website, software or AI tool that fits the way you work, from scoping to launch.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'home');
UPDATE page_translations SET
  title = 'برمجيات ومنصات وأتمتة مصمّمة حسب الطلب، بين باريس وتونس',
  intro = 'نصمّم الموقع أو البرنامج أو أداة الذكاء الاصطناعي التي تناسب طريقة عملك، من تحديد الاحتياجات إلى الإطلاق.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'home');

-- ---------- Service « Sites web » : icône distincte de « Logiciels » ----------
UPDATE services SET icon = 'web'
WHERE id IN (SELECT service_id FROM (
  SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Sites web%'
) AS s);

-- ---------- Portfolio : catégorie « Sites web », Tunivisions y est rangé ----------
INSERT IGNORE INTO project_categories (slug, sort_order) VALUES ('websites', 5);
INSERT IGNORE INTO project_category_translations (category_id, locale, name) VALUES
((SELECT id FROM project_categories WHERE slug = 'websites'), 'fr', 'Sites web'),
((SELECT id FROM project_categories WHERE slug = 'websites'), 'en', 'Websites'),
((SELECT id FROM project_categories WHERE slug = 'websites'), 'ar', 'مواقع الويب');
UPDATE projects SET category_id = (SELECT id FROM project_categories WHERE slug = 'websites')
WHERE slug = 'tunivisionsfoundation-org';

-- Lien du site : à renseigner dans Administration > Projets une fois l'adresse confirmée par le propriétaire
-- (aucune URL n'est inscrite ici pour ne rien publier d'invérifié).
