-- Persomy : sous-services. Un service peut être rattaché à un service parent (un seul niveau).
-- Page publique d'un sous-service : /{langue}/services/{parent}/{sous-service}.
-- L'identifiant d'URL est unique par parent (« developpement » peut exister sous plusieurs services) ;
-- l'unicité entre services principaux est vérifiée par l'application.
-- La même liste sert au catalogue du CRM (crm_products.site_service_id).

ALTER TABLE services
  ADD COLUMN parent_id INT UNSIGNED NULL AFTER id,
  DROP INDEX uq_services_slug,
  ADD UNIQUE KEY uq_services_parent_slug (parent_id, slug),
  ADD KEY idx_services_parent (parent_id, is_active, sort_order),
  ADD CONSTRAINT fk_services_parent FOREIGN KEY (parent_id) REFERENCES services (id) ON DELETE SET NULL;
