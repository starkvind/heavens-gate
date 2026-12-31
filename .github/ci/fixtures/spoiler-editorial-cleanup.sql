-- Permanent deletion purges editorial history, consistent with layer deletion.
-- Hiding never executes these triggers. No entity-domain cascade deletions in the verified schema.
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

DROP TRIGGER IF EXISTS hg_spoiler_purge_map$$
CREATE TRIGGER hg_spoiler_purge_map BEFORE DELETE ON dim_maps
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_maps' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='map' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='map' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='map' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='map' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_maps' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_map_poi$$
CREATE TRIGGER hg_spoiler_purge_map_poi BEFORE DELETE ON fact_map_pois
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_map_pois' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_poi' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_poi' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_poi' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='map_poi' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='map_poi' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='map_poi' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='map_poi' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_map_pois' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_map_area$$
CREATE TRIGGER hg_spoiler_purge_map_area BEFORE DELETE ON fact_map_areas
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_map_areas' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_area' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_area' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_area' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='map_area' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='map_area' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='map_area' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='map_area' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_map_areas' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_map_category$$
CREATE TRIGGER hg_spoiler_purge_map_category BEFORE DELETE ON dim_map_categories
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_map_categories' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_category' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_category' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='map_category' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='map_category' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='map_category' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='map_category' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='map_category' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_map_categories' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_timeline_event$$
CREATE TRIGGER hg_spoiler_purge_timeline_event BEFORE DELETE ON fact_timeline_events
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_timeline_events' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='timeline_event' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='timeline_event' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='timeline_event' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='timeline_event' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='timeline_event' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='timeline_event' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='timeline_event' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_timeline_events' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_document$$
CREATE TRIGGER hg_spoiler_purge_document BEFORE DELETE ON fact_docs
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_docs' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='document' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='document' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='document' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='document' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='document' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='document' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='document' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_docs' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_chapter$$
CREATE TRIGGER hg_spoiler_purge_chapter BEFORE DELETE ON dim_chapters
FOR EACH ROW BEGIN
  DELETE FROM fact_tools_topic_viewer WHERE chapter_id=OLD.id;
  DELETE FROM bridge_soundtrack_links WHERE object_type='episodio' AND object_id=OLD.id;
  DELETE FROM bridge_timeline_links WHERE relation_type='capitulo' AND ref_id=OLD.id;
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_chapters' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='chapter' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='chapter' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='chapter' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='chapter' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='chapter' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='chapter' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='chapter' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_chapters' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_season$$
CREATE TRIGGER hg_spoiler_purge_season BEFORE DELETE ON dim_seasons
FOR EACH ROW BEGIN
  IF EXISTS (SELECT 1 FROM dim_chapters WHERE season_id=OLD.id) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Move or delete episodes explicitly before deleting a season'; END IF;
  DELETE FROM bridge_soundtrack_links WHERE object_type='temporada' AND object_id=OLD.id;
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_seasons' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='season' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='season' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='season' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='season' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='season' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='season' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='season' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_seasons' AND entity_id=OLD.id;
END$$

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

DROP TRIGGER IF EXISTS hg_spoiler_purge_item$$
CREATE TRIGGER hg_spoiler_purge_item BEFORE DELETE ON fact_items
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_items' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='item' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='item' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='item' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='item' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='item' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='item' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='item' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_items' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_organization$$
CREATE TRIGGER hg_spoiler_purge_organization BEFORE DELETE ON dim_organizations
FOR EACH ROW BEGIN
  DELETE FROM fact_tools_topic_viewer WHERE link_scope_type='organization' AND link_scope_id=OLD.id;
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_organizations' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='organization' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='organization' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='organization' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='organization' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='organization' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='organization' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='organization' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_organizations' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_group$$
CREATE TRIGGER hg_spoiler_purge_group BEFORE DELETE ON dim_groups
FOR EACH ROW BEGIN
  DELETE FROM fact_tools_topic_viewer WHERE link_scope_type='group' AND link_scope_id=OLD.id;
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_groups' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='group' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='group' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='group' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='group' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='group' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='group' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='group' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_groups' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_soundtrack$$
CREATE TRIGGER hg_spoiler_purge_soundtrack BEFORE DELETE ON dim_soundtracks
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_soundtracks' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='soundtrack' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='soundtrack' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='soundtrack' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='soundtrack' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='soundtrack' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='soundtrack' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='soundtrack' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_soundtracks' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_system$$
CREATE TRIGGER hg_spoiler_purge_system BEFORE DELETE ON dim_systems
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_systems' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='system' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='system' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='system' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='system' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='system' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='system' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='system' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_systems' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_resource$$
CREATE TRIGGER hg_spoiler_purge_resource BEFORE DELETE ON dim_systems_resources
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_systems_resources' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='resource' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='resource' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='resource' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='resource' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='resource' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='resource' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='resource' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_systems_resources' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_breed$$
CREATE TRIGGER hg_spoiler_purge_breed BEFORE DELETE ON dim_breeds
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_breeds' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='breed' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='breed' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='breed' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='breed' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='breed' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='breed' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='breed' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_breeds' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_auspice$$
CREATE TRIGGER hg_spoiler_purge_auspice BEFORE DELETE ON dim_auspices
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_auspices' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='auspice' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='auspice' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='auspice' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='auspice' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='auspice' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='auspice' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='auspice' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_auspices' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_tribe$$
CREATE TRIGGER hg_spoiler_purge_tribe BEFORE DELETE ON dim_tribes
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_tribes' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='tribe' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='tribe' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='tribe' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='tribe' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='tribe' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='tribe' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='tribe' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_tribes' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_gift$$
CREATE TRIGGER hg_spoiler_purge_gift BEFORE DELETE ON fact_gifts
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_gifts' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='gift' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='gift' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='gift' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='gift' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='gift' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='gift' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='gift' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_gifts' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_rite$$
CREATE TRIGGER hg_spoiler_purge_rite BEFORE DELETE ON fact_rites
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_rites' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='rite' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='rite' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='rite' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='rite' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='rite' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='rite' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='rite' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_rites' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_totem$$
CREATE TRIGGER hg_spoiler_purge_totem BEFORE DELETE ON dim_totems
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_totems' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='totem' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='totem' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='totem' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='totem' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='totem' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='totem' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='totem' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_totems' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_discipline$$
CREATE TRIGGER hg_spoiler_purge_discipline BEFORE DELETE ON fact_discipline_powers
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_discipline_powers' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='discipline' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='discipline' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='discipline' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='discipline' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='discipline' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='discipline' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='discipline' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_discipline_powers' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_trait$$
CREATE TRIGGER hg_spoiler_purge_trait BEFORE DELETE ON dim_traits
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_traits' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='trait' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='trait' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='trait' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='trait' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='trait' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='trait' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='trait' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_traits' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_merit_flaw$$
CREATE TRIGGER hg_spoiler_purge_merit_flaw BEFORE DELETE ON dim_merits_flaws
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_merits_flaws' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='merit_flaw' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='merit_flaw' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='merit_flaw' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='merit_flaw' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='merit_flaw' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='merit_flaw' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='merit_flaw' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_merits_flaws' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_action$$
CREATE TRIGGER hg_spoiler_purge_action BEFORE DELETE ON fact_actions
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_actions' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='action' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='action' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='action' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='action' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='action' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='action' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='action' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_actions' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_maneuver$$
CREATE TRIGGER hg_spoiler_purge_maneuver BEFORE DELETE ON fact_combat_maneuvers
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_combat_maneuvers' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='maneuver' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='maneuver' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='maneuver' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='maneuver' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='maneuver' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='maneuver' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='maneuver' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_combat_maneuvers' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_condition$$
CREATE TRIGGER hg_spoiler_purge_condition BEFORE DELETE ON dim_character_conditions
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_character_conditions' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='condition' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='condition' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='condition' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='condition' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='condition' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='condition' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='condition' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_character_conditions' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_archetype$$
CREATE TRIGGER hg_spoiler_purge_archetype BEFORE DELETE ON dim_archetypes
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_archetypes' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='archetype' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='archetype' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='archetype' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='archetype' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='archetype' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='archetype' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='archetype' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_archetypes' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_form$$
CREATE TRIGGER hg_spoiler_purge_form BEFORE DELETE ON dim_forms
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_forms' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='form' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='form' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='form' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='form' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='form' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='form' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='form' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_forms' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_system_detail$$
CREATE TRIGGER hg_spoiler_purge_system_detail BEFORE DELETE ON fact_misc_systems
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='fact_misc_systems' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='system_detail' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='system_detail' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='system_detail' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='system_detail' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='system_detail' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='system_detail' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='system_detail' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='fact_misc_systems' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_reality$$
CREATE TRIGGER hg_spoiler_purge_reality BEFORE DELETE ON dim_realities
FOR EACH ROW BEGIN
  DELETE FROM bridge_bibliography_publications WHERE entity_table='dim_realities' AND entity_id=OLD.id;
  DELETE c FROM bridge_spoiler_character_relations c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='reality' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_texts c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='reality' AND l.entity_id=OLD.id;
  DELETE c FROM fact_spoiler_layer_publication_history c JOIN fact_spoiler_layers l ON l.id=c.layer_id WHERE l.entity_kind='reality' AND l.entity_id=OLD.id;
  DELETE FROM fact_spoiler_layers WHERE entity_kind='reality' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='reality' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='reality' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='reality' AND entity_id=OLD.id;
  DELETE FROM fact_pretty_id_aliases WHERE table_name='dim_realities' AND entity_id=OLD.id;
END$$

DROP TRIGGER IF EXISTS hg_spoiler_purge_character_relation$$
CREATE TRIGGER hg_spoiler_purge_character_relation BEFORE DELETE ON bridge_characters_relations
FOR EACH ROW BEGIN
  DELETE FROM fact_spoiler_entity_publication WHERE entity_kind='character_relation' AND entity_id=OLD.id;
  DELETE FROM fact_spoiler_entity_publication_history WHERE entity_kind='character_relation' AND entity_id=OLD.id;
  DELETE FROM fact_content_updates WHERE entity_type='character_relation' AND entity_id=OLD.id;
END$$

DELIMITER ;
