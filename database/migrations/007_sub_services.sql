-- Persomy : sous-services. Un service peut être rattaché à un service parent (un seul niveau).
-- Page publique d'un sous-service : /{langue}/services/{parent}/{sous-service}.
-- La même liste sert au catalogue du CRM (crm_products.site_service_id).

ALTER TABLE services
  ADD COLUMN parent_id INT UNSIGNED NULL AFTER id,
  ADD KEY idx_services_parent (parent_id, is_active, sort_order),
  ADD CONSTRAINT fk_services_parent FOREIGN KEY (parent_id) REFERENCES services (id) ON DELETE SET NULL;
