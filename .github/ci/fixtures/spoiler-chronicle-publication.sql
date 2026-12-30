-- Chronicle publication extension; apply after 001 through 004. MariaDB 11.8.6.
-- Preserves all existing editorial decisions and owner rows.

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_chronicles AS
SELECT b.* FROM dim_chronicles b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='chronicle' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_characters AS
SELECT b.id, b.pretty_id, b.name, b.alias, b.garou_name, b.gender, b.concept, CASE WHEN EXISTS (SELECT 1 FROM public_dim_chronicles c WHERE c.id=b.chronicle_id) THEN b.chronicle_id ELSE NULL END AS chronicle_id, b.reality_id, b.player_id, b.character_kind, b.system_id, b.totem_id, b.status_id, b.character_type_id, b.breed_id, b.auspice_id, b.tribe_id, b.nature_id, b.demeanor_id, b.birthdate_text, b.rank, b.image_url, b.text_color, b.info_text, b.notes, b.is_abandoned, b.created_at, b.updated_at FROM fact_characters b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='character' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_groups AS
SELECT b.id, b.pretty_id, b.name, CASE WHEN EXISTS (SELECT 1 FROM public_dim_chronicles c WHERE c.id=b.chronicle_id) THEN b.chronicle_id ELSE NULL END AS chronicle_id, b.totem_id, b.is_active, b.description, b.created_at, b.updated_at FROM dim_groups b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='group' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_seasons AS
SELECT b.* FROM dim_seasons b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='season' AND p.entity_id=b.id AND p.is_published=0)
  AND (b.chronicle_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_chronicles v WHERE v.id=b.chronicle_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_timeline_events_chronicles AS
SELECT b.* FROM bridge_timeline_events_chronicles b
WHERE EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.event_id)
  AND EXISTS (SELECT 1 FROM public_dim_chronicles v WHERE v.id=b.chronicle_id);

DELIMITER $$
DROP TRIGGER IF EXISTS hg_spoiler_purge_chronicle$$
CREATE TRIGGER hg_spoiler_purge_chronicle BEFORE DELETE ON dim_chronicles
FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM dim_seasons WHERE chronicle_id=OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Reassign or delete seasons before deleting their chronicle';
  END IF;
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_chronicles' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='chronicle' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='chronicle' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='chronicle' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='chronicle' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='chronicle' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='chronicle' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='chronicle' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_chronicles' AND entity_id=OLD.id;
END$$

DELIMITER ;
