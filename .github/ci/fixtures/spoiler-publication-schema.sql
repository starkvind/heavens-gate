-- Recovery of the migration referenced but absent at f52319b.
-- Requires the existing per-field publication migration and a verified backup.
ALTER TABLE fact_spoiler_layers DROP FOREIGN KEY IF EXISTS fk_spoiler_layer_character;
ALTER TABLE fact_spoiler_layers DROP CONSTRAINT IF EXISTS chk_spoiler_layer_entity_kind;
ALTER TABLE fact_spoiler_layers ADD CONSTRAINT chk_spoiler_layer_entity_kind CHECK (entity_kind IN ('character','map','map_poi','map_area','map_category','timeline_event','document','chapter','season','chronicle','item','organization','group','soundtrack','system','resource','breed','auspice','tribe','gift','rite','totem','discipline','trait','merit_flaw','action','maneuver','condition','archetype','form','system_detail','reality'));
CREATE TABLE IF NOT EXISTS fact_spoiler_entity_publication (
 entity_kind VARCHAR(40) NOT NULL, entity_id BIGINT UNSIGNED NOT NULL,
 is_published TINYINT(1) NOT NULL DEFAULT 0,
 changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(entity_kind,entity_id), CONSTRAINT chk_spoiler_entity_publication CHECK (is_published IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS fact_spoiler_entity_publication_history (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 entity_kind VARCHAR(40) NOT NULL, entity_id BIGINT UNSIGNED NOT NULL,
 action ENUM('hide','publish') NOT NULL,
 changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 KEY idx_entity(entity_kind,entity_id,changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
ALTER TABLE fact_spoiler_entity_publication_history ADD COLUMN IF NOT EXISTS actor VARCHAR(190) NOT NULL DEFAULT 'admin';
CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_map_pois AS
SELECT b.* FROM fact_map_pois b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='map_poi' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_items AS
SELECT b.* FROM fact_items b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='item' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_docs AS
SELECT b.* FROM fact_docs b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='document' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_timeline_events AS
SELECT b.* FROM fact_timeline_events b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='timeline_event' AND p.entity_id=b.id AND p.is_published=0);
