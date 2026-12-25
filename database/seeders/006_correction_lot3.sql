-- Persomy — plan de correction, lot 3 (SEO). À appliquer UNE fois, après sauvegarde de la base et accord du
-- propriétaire : php bin/migrate.php (migration 005) puis php bin/migrate.php --seed
-- Les titres SEO sont saisis SANS suffixe : « | Persomy » est ajouté par le gabarit quand le nom n'y figure pas.
-- Le champ « title » est le H1 de la page. Anglais et arabe : adaptations, à faire relire.

-- ---------- Accueil (le H1 est fixé par le lot 2) ----------
UPDATE page_translations SET meta_title = 'Logiciels sur mesure, SaaS et IA à Paris et Tunis',
  meta_description = 'Persomy conçoit sites web, logiciels sur mesure, plateformes SaaS et automatisations IA. Équipes à Paris et Tunis. Parlons de votre projet.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'home');
UPDATE page_translations SET meta_title = 'Custom software, SaaS and AI in Paris and Tunis',
  meta_description = 'Persomy builds websites, custom software, SaaS platforms and AI automation, with teams in Paris and Tunis. Tell us about your project.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'home');
UPDATE page_translations SET meta_title = 'برمجيات مخصّصة وSaaS وذكاء اصطناعي في باريس وتونس',
  meta_description = 'تصمّم Persomy مواقع الويب والبرمجيات المخصّصة ومنصات SaaS والأتمتة بالذكاء الاصطناعي، بفريقين في باريس وتونس. حدّثنا عن مشروعك.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'home');

-- ---------- Services ----------
UPDATE page_translations SET title = 'Développement de logiciels, sites et plateformes sur mesure',
  meta_title = 'Développement web, SaaS, IA et automatisation',
  meta_description = 'Sites web, logiciels métier, plateformes SaaS, IA et automatisation : découvrez nos six services et la façon dont nous menons un projet.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'services');
UPDATE page_translations SET title = 'Custom software, website and platform development',
  meta_title = 'Web development, SaaS, AI and automation',
  meta_description = 'Websites, business software, SaaS platforms, AI and automation: explore our six services and how we run a project.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'services');
UPDATE page_translations SET title = 'تطوير برمجيات ومواقع ومنصات حسب الطلب',
  meta_title = 'تطوير الويب وSaaS والذكاء الاصطناعي والأتمتة',
  meta_description = 'مواقع ويب وبرمجيات أعمال ومنصات SaaS وذكاء اصطناعي وأتمتة: اكتشف خدماتنا الست وطريقتنا في إدارة المشاريع.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'services');

-- ---------- Portfolio ----------
UPDATE page_translations SET title = 'Nos réalisations web et logicielles',
  meta_title = 'Réalisations web et plateformes sur mesure',
  meta_description = 'Découvrez nos projets : contexte, solution et résultats pour des plateformes trilingues comme Queen Park et Tunivisions Foundation.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'portfolio');
UPDATE page_translations SET title = 'Our web and software projects',
  meta_title = 'Custom web projects and platforms',
  meta_description = 'Explore our projects, from context to solution and results, including trilingual platforms such as Queen Park and Tunivisions Foundation.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'portfolio');
UPDATE page_translations SET title = 'إنجازاتنا في الويب والبرمجيات',
  meta_title = 'إنجازات ويب ومنصات مخصّصة',
  meta_description = 'اكتشف مشاريعنا: السياق والحل والنتائج، ومنها منصات بثلاث لغات مثل Queen Park وTunivisions Foundation.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'portfolio');

-- ---------- À propos ----------
UPDATE page_translations SET title = 'Persomy, agence de développement à Paris et Tunis',
  meta_title = 'Agence de développement à Paris et Tunis',
  meta_description = 'Qui est Persomy : notre équipe, notre méthode et nos bureaux de Paris et de Tunis.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET title = 'Persomy, a development agency in Paris and Tunis',
  meta_title = 'Software development agency in Paris and Tunis',
  meta_description = 'Who Persomy is: our team, our approach and our offices in Paris and Tunis.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'about');
UPDATE page_translations SET title = 'Persomy، وكالة تطوير في باريس وتونس',
  meta_title = 'وكالة تطوير برمجيات في باريس وتونس',
  meta_description = 'من هي Persomy: فريقنا ومنهجيتنا ومكتبانا في باريس وتونس.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'about');

-- ---------- Contact ----------
UPDATE page_translations SET title = 'Parlons de votre projet',
  meta_title = 'Contacter Persomy : devis et projet numérique',
  meta_description = 'Décrivez votre projet de site, de logiciel ou d''automatisation. Nous étudions votre demande et revenons vers vous.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'contact');
UPDATE page_translations SET title = 'Let''s talk about your project',
  meta_title = 'Contact Persomy: quotes and digital projects',
  meta_description = 'Tell us about your website, software or automation project. We review your request and get back to you.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'contact');
UPDATE page_translations SET title = 'لنتحدث عن مشروعك',
  meta_title = 'تواصل مع Persomy: عرض سعر ومشروع رقمي',
  meta_description = 'صف لنا مشروعك لموقع أو برنامج أو أتمتة. ندرس طلبك ونعود إليك.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'contact');

-- ---------- Identifiants des services = slugs des futures pages /{langue}/services/{slug} ----------
-- Repérage par ancien identifiant du contenu initial OU par titre français (base de production).
-- Vérifier avant d'appliquer : SELECT s.id, s.slug, t.title FROM services s JOIN service_translations t ON t.service_id = s.id AND t.locale = 'fr';
UPDATE services SET slug = 'sites-web' WHERE id IN (SELECT service_id FROM (SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Sites web%') AS x);
UPDATE services SET slug = 'logiciels-sur-mesure' WHERE slug = 'custom-software' OR id IN (SELECT service_id FROM (SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Logiciel%') AS x);
UPDATE services SET slug = 'plateformes-saas' WHERE slug = 'saas-paas' OR id IN (SELECT service_id FROM (SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Plateforme%') AS x);
UPDATE services SET slug = 'intelligence-artificielle' WHERE slug = 'artificial-intelligence' OR id IN (SELECT service_id FROM (SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Intelligence artificielle%') AS x);
UPDATE services SET slug = 'automatisation' WHERE slug = 'automation' OR id IN (SELECT service_id FROM (SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Automatisation%') AS x);
UPDATE services SET slug = 'conseil-integration' WHERE slug = 'consulting-integration' OR id IN (SELECT service_id FROM (SELECT service_id FROM service_translations WHERE locale = 'fr' AND title LIKE 'Conseil%') AS x);
