-- Relationship publication gate and cleanup, after chronicle migration 005.
CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_relations AS
SELECT b.* FROM bridge_characters_relations b
WHERE (b.source_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.source_id))
  AND (b.target_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.target_id))
  AND NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='character_relation' AND p.entity_id=b.id AND p.is_published=0);

DELIMITER $$

DROP TRIGGER IF EXISTS hg_spoiler_purge_character$$
CREATE TRIGGER hg_spoiler_purge_character BEFORE DELETE ON fact_characters
FOR EACH ROW BEGIN
  DELETE p FROM fact_spoiler_entity_publication p JOIN bridge_characters_relations r ON p.entity_kind='character_relation' AND p.entity_id=r.id WHERE r.source_id=OLD.id OR r.target_id=OLD.id;
  DELETE h FROM fact_spoiler_entity_publication_history h JOIN bridge_characters_relations r ON h.entity_kind='character_relation' AND h.entity_id=r.id WHERE r.source_id=OLD.id OR r.target_id=OLD.id;
  DELETE u FROM fact_content_updates u JOIN bridge_characters_relations r ON u.entity_type='character_relation' AND u.entity_id=r.id WHERE r.source_id=OLD.id OR r.target_id=OLD.id;
  DELETE h FROM fact_spoiler_layer_publication_history h JOIN bridge_spoiler_character_relations r ON h.subject_type='relation' AND h.subject_id=r.id WHERE r.source_id=OLD.id OR r.target_id=OLD.id;
  DELETE FROM bridge_spoiler_character_relations WHERE source_id=OLD.id OR target_id=OLD.id;
  DELETE FROM fact_tools_topic_viewer WHERE link_scope_type='character' AND link_scope_id=OLD.id;
  DELETE FROM bridge_soundtrack_links WHERE object_type='personaje' AND object_id=OLD.id;
  DELETE FROM bridge_timeline_links WHERE relation_type='personaje' AND ref_id=OLD.id;
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_characters' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='character' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='character' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='character' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='character' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='character' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='character' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='character' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_characters' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_character_relation$$
CREATE TRIGGER hg_spoiler_purge_character_relation BEFORE DELETE ON bridge_characters_relations
FOR EACH ROW BEGIN
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='character_relation' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='character_relation' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='character_relation' AND entity_id=OLD.id;
END$$

DELIMITER ;
