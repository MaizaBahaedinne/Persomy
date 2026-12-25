-- Persomy — plan de correction, lot 1 (contenu en base). À appliquer UNE fois, après sauvegarde de la base
-- et accord du propriétaire : php bin/migrate.php --seed
-- Supprime les notes internes de la page « À propos » (FR / EN / AR). Le code ignore déjà les « # Titre »
-- et les libellés entre crochets sans lien (« [Nous contacter] ») ; on les retire aussi à la source.

UPDATE page_translations SET content = REPLACE(content, '*Cette formulation est une proposition éditoriale, à valider comme mission officielle de Persomy.*', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET content = REPLACE(content, '*Ces valeurs sont proposées pour la présentation du site et doivent être confirmées par Persomy.*', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET content = REPLACE(content, '*This wording is an editorial proposal, to be validated as Persomy’s official mission.*', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET content = REPLACE(content, '*These values are proposed for the presentation of the site and must be confirmed by Persomy.*', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET content = REPLACE(content, '*هذه الصياغة اقتراح تحريري، ينبغي اعتمادها كمهمة رسمية لـ Persomy.*', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET content = REPLACE(content, '*هذه القيم مقترحة لعرض الموقع وتحتاج إلى تأكيد من Persomy.*', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET content = REPLACE(content, ' [Nous contacter]', '')
WHERE page_id = (SELECT id FROM pages WHERE slug = 'about');
