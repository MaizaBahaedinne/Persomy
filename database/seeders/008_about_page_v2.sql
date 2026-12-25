-- Persomy : nouvelle page « À propos » (FR / EN / AR), centrée sur l'entreprise : rôle, méthode, Paris-Tunis,
-- réalisations publiées. Remplace le texte précédent (expertises en doublon de la page Services, mission et
-- valeurs non validées). Aucune information non publiée (équipe, date de création, chiffres) n'y figure.
-- À appliquer UNE fois, après sauvegarde de la base : php bin/migrate.php --seed

UPDATE page_translations SET intro = 'Nous construisons des sites, des logiciels et des automatisations qui suivent la façon de travailler de nos clients.',
  content = 'Beaucoup d''entreprises finissent par adapter leur organisation à des outils qui ne leur correspondent pas. Notre approche est inverse : nous partons de votre métier, de vos contraintes et de vos utilisateurs, puis nous concevons l''outil qui s''y ajuste.

Concrètement, nous menons un projet de bout en bout, du cadrage du besoin à la mise en ligne, en passant par la conception et le développement.

## Notre rôle

Faire le lien entre votre métier et la technique : comprendre comment vous travaillez, traduire ce besoin en une solution claire, puis la livrer de façon fiable et évolutive.

## Notre façon de travailler

- **Écoute et cadrage** — Nous analysons votre besoin, vos contraintes et vos objectifs avant de proposer une solution.
- **Conception** — Nous définissons une solution claire, adaptée et évolutive, que vous validez avant le développement.
- **Réalisation** — Nous développons par étapes, avec des points de validation réguliers.
- **Mise en ligne et suivi** — Nous mettons en production et accompagnons l''évolution de la solution.

## Entre Paris et Tunis

Persomy a des bureaux à Paris et à Tunis.

Nous menons nos projets en français, en anglais et en arabe : nos dernières plateformes sont trilingues, avec un affichage de droite à gauche pour l''arabe.

## Quelques réalisations

Le détail de chaque projet est présenté dans notre [portfolio](/fr/portfolio).

- **Tunivisions Foundation** — Plateforme trilingue qui réunit les clubs, les projets, les événements et la communauté de jeunes de la fondation à travers la Tunisie.
- **Queen Park** — Plateforme trilingue pour une maison de réception à Mornag : salles, disponibilités, demande de devis et espace client pour les mariés.
- **Falta Agency** — Site d''une agence de team building en Tunisie : catalogue d''activités, fiches détaillées et demande de devis en ligne.

## Parlons de votre projet

Un site à créer, un outil métier à développer ou une tâche à automatiser ? Décrivez-nous votre besoin : nous l''étudions et revenons vers vous.'
WHERE locale = 'fr' AND page_id = (SELECT id FROM pages WHERE slug = 'about');

UPDATE page_translations SET intro = 'We build websites, software and automation that follow the way our clients work.',
  content = 'Many businesses end up reshaping how they work around tools that don''t really fit them. We take the opposite approach: we start from your business, your constraints and your users, then design the tool around them.

In practice, we run a project from start to finish, from scoping the need to launch, through design and development.

## Our role

Bridging your business and technology: understanding how you work, turning that need into a clear solution, then delivering it in a reliable, scalable way.

## How we work

- **Listening and scoping** — We analyse your needs, constraints and goals before proposing a solution.
- **Design** — We define a clear, fitting and scalable solution, which you approve before development starts.
- **Build** — We develop in stages, with regular review points.
- **Launch and follow-up** — We put the solution into production and support its evolution.

## Between Paris and Tunis

Persomy has offices in Paris and Tunis.

We run our projects in French, English and Arabic: our latest platforms are trilingual, with right-to-left display for Arabic.

## Selected work

Each project is presented in detail in our [portfolio](/en/portfolio).

- **Tunivisions Foundation** — A trilingual platform bringing together the foundation''s clubs, projects, events and youth community across Tunisia.
- **Queen Park** — A trilingual platform for a wedding venue in Mornag: halls, availability, quote requests and a dedicated client area for couples.
- **Falta Agency** — Website for a team-building agency in Tunisia: activity catalogue, detailed pages and online quote requests.

## Let''s talk about your project

A website to create, a business tool to build or a task to automate? Tell us what you need: we''ll review it and get back to you.'
WHERE locale = 'en' AND page_id = (SELECT id FROM pages WHERE slug = 'about');

UPDATE page_translations SET intro = 'نبني مواقع وبرمجيات وحلول أتمتة تتماشى مع طريقة عمل عملائنا.',
  content = 'كثير من الشركات ينتهي بها الأمر إلى تكييف تنظيمها مع أدوات لا تناسبها فعلًا. نهجنا معاكس: ننطلق من نشاطك وقيودك ومستخدميك، ثم نصمّم الأداة التي تتلاءم معهم.

عمليًا، نتولّى المشروع من بدايته إلى نهايته، من تحديد الاحتياجات إلى الإطلاق، مرورًا بالتصميم والتطوير.

## دورنا

الربط بين نشاطك والتقنية: فهم طريقة عملك، وتحويل هذه الحاجة إلى حل واضح، ثم تسليمه بشكل موثوق وقابل للتطوّر.

## طريقتنا في العمل

- **الإصغاء وتحديد الاحتياجات** — نحلّل حاجتك وقيودك وأهدافك قبل اقتراح أي حل.
- **التصميم** — نحدّد حلًا واضحًا وملائمًا وقابلًا للتطوّر، تصادق عليه قبل بدء التطوير.
- **التنفيذ** — نطوّر على مراحل، مع نقاط مراجعة منتظمة.
- **الإطلاق والمتابعة** — نضع الحل قيد التشغيل ونواكب تطوّره.

## بين باريس وتونس

لدى Persomy مكتبان في باريس وتونس.

ننجز مشاريعنا بالفرنسية والإنجليزية والعربية: أحدث منصاتنا ثلاثية اللغة، مع عرض من اليمين إلى اليسار للعربية.

## من إنجازاتنا

تجد تفاصيل كل مشروع في [معرض أعمالنا](/ar/portfolio).

- **Tunivisions Foundation** — منصة ثلاثية اللغة تجمع نوادي المؤسسة ومشاريعها وفعالياتها ومجتمع شبابها في كامل تونس.
- **Queen Park** — منصة ثلاثية اللغة لقاعة أفراح في مرناق: القاعات، والتحقق من التوفر، وطلب عرض السعر، وفضاء خاص بالعرسان.
- **Falta Agency** — موقع وكالة لأنشطة بناء الفريق في تونس: كتالوج أنشطة، وصفحات مفصّلة، وطلب عرض سعر عبر الإنترنت.

## لنتحدث عن مشروعك

موقع تريد إنشاءه، أو أداة عمل تريد تطويرها، أو مهمة تريد أتمتتها؟ صف لنا حاجتك: ندرسها ونعود إليك.'
WHERE locale = 'ar' AND page_id = (SELECT id FROM pages WHERE slug = 'about');
