-- Canonical public read-model contract; MariaDB 11.8.6.
-- No fallback to storage tables when a view fails.

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_chronicles AS
SELECT b.* FROM dim_chronicles b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='chronicle' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_characters AS
SELECT b.id, b.pretty_id, b.name, b.alias, b.garou_name, b.gender, b.concept, CASE WHEN EXISTS (SELECT 1 FROM public_dim_chronicles c WHERE c.id=b.chronicle_id) THEN b.chronicle_id ELSE NULL END AS chronicle_id, b.reality_id, b.player_id, b.character_kind, b.system_id, b.totem_id, b.status_id, b.character_type_id, b.breed_id, b.auspice_id, b.tribe_id, b.nature_id, b.demeanor_id, b.birthdate_text, b.rank, b.image_url, b.text_color, b.info_text, b.notes, b.is_abandoned, b.created_at, b.updated_at FROM fact_characters b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='character' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_groups AS
SELECT b.id, b.pretty_id, b.name, CASE WHEN EXISTS (SELECT 1 FROM public_dim_chronicles c WHERE c.id=b.chronicle_id) THEN b.chronicle_id ELSE NULL END AS chronicle_id, b.totem_id, b.is_active, b.description, b.created_at, b.updated_at FROM dim_groups b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='group' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_organizations AS
SELECT b.* FROM dim_organizations b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='organization' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_seasons AS
SELECT b.* FROM dim_seasons b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='season' AND p.entity_id=b.id AND p.is_published=0)
  AND (b.chronicle_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_chronicles v WHERE v.id=b.chronicle_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_chapters AS
SELECT b.* FROM dim_chapters b
WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='chapter' AND p.entity_id=b.id AND p.is_published=0)
  AND (b.season_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_seasons v WHERE v.id=b.season_id));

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

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_groups AS
SELECT b.* FROM bridge_characters_groups b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id))
  AND (b.group_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_groups v WHERE v.id=b.group_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_organizations AS
SELECT b.* FROM bridge_characters_organizations b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id))
  AND (b.organization_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_organizations v WHERE v.id=b.organization_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_organizations_groups AS
SELECT b.* FROM bridge_organizations_groups b
WHERE (b.organization_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_organizations v WHERE v.id=b.organization_id))
  AND (b.group_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_groups v WHERE v.id=b.group_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_org AS
SELECT b.id, b.character_id, b.organization_id, b.department_id, CASE WHEN EXISTS (SELECT 1 FROM bridge_characters_org parent JOIN public_fact_characters pc ON pc.id=parent.character_id JOIN public_dim_organizations po ON po.id=parent.organization_id WHERE parent.id=b.parent_bridge_id) THEN b.parent_bridge_id ELSE NULL END AS parent_bridge_id, b.hierarchy_level, b.position_name, b.position_code, b.scope_label, b.responsibility, b.is_head, b.is_primary, b.is_active, b.sort_order, b.created_at, b.updated_at FROM bridge_characters_org b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id))
  AND (b.organization_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_organizations v WHERE v.id=b.organization_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_organization_departments AS
SELECT b.* FROM dim_organization_departments b
WHERE (b.organization_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_organizations v WHERE v.id=b.organization_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_relations AS
SELECT b.* FROM bridge_characters_relations b
WHERE (b.source_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.source_id))
  AND (b.target_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.target_id))
  AND NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='character_relation' AND p.entity_id=b.id AND p.is_published=0);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_chapters_characters AS
SELECT b.* FROM bridge_chapters_characters b
WHERE (b.chapter_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=b.chapter_id))
  AND (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_timeline_events_characters AS
SELECT b.* FROM bridge_timeline_events_characters b
WHERE (b.event_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.event_id))
  AND (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_timeline_events_chapters AS
SELECT b.* FROM bridge_timeline_events_chapters b
WHERE (b.event_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.event_id))
  AND (b.chapter_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=b.chapter_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_items AS
SELECT b.* FROM bridge_characters_items b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id))
  AND (b.item_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_items v WHERE v.id=b.item_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_docs AS
SELECT b.* FROM bridge_characters_docs b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id))
  AND (b.doc_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_docs v WHERE v.id=b.doc_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_character_avatar_variants AS
SELECT b.* FROM fact_character_avatar_variants b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_characters_deaths AS
SELECT b.* FROM fact_characters_deaths b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id))
  AND (b.killer_character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.killer_character_id))
  AND (b.death_timeline_event_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.death_timeline_event_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_characters_comments AS
SELECT b.* FROM fact_characters_comments b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_party_members AS
SELECT b.* FROM fact_party_members b
WHERE (b.base_char_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.base_char_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_traits AS
SELECT b.* FROM bridge_characters_traits b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_system_resources AS
SELECT b.* FROM bridge_characters_system_resources b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_misc_systems AS
SELECT b.* FROM bridge_characters_misc_systems b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_powers AS
SELECT b.* FROM bridge_characters_powers b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_merits_flaws AS
SELECT b.* FROM bridge_characters_merits_flaws b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_conditions AS
SELECT b.* FROM bridge_characters_conditions b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_characters_external_links AS
SELECT b.* FROM bridge_characters_external_links b
WHERE (b.character_id IS NULL OR EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.character_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_season_order_nodes AS
SELECT b.id, b.order_key, b.order_label, b.position, b.branch_type, CASE WHEN EXISTS (SELECT 1 FROM bridge_season_order_nodes parent WHERE parent.id=b.parent_node_id AND (parent.season_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_seasons v WHERE v.id=parent.season_id)) AND NOT EXISTS (SELECT 1 FROM dim_chapters c WHERE c.season_id=parent.season_id AND c.chapter_number BETWEEN COALESCE(parent.episode_start,0) AND COALESCE(parent.episode_end,2147483647) AND NOT EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=c.id))) THEN b.parent_node_id ELSE NULL END AS parent_node_id, b.node_kind, b.season_id, b.episode_start, b.episode_end, b.label, b.description, b.is_active, b.created_at, b.updated_at FROM bridge_season_order_nodes b
WHERE (b.season_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_seasons v WHERE v.id=b.season_id)) AND NOT EXISTS (SELECT 1 FROM dim_chapters c WHERE c.season_id=b.season_id AND c.chapter_number BETWEEN COALESCE(b.episode_start,0) AND COALESCE(b.episode_end,2147483647) AND NOT EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=c.id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_tools_topic_viewer AS
SELECT b.* FROM fact_tools_topic_viewer b
WHERE (b.chapter_id IS NULL OR EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=b.chapter_id))
  AND ((b.link_scope_type IS NULL AND b.link_scope_id IS NULL) OR (b.link_scope_type='character' AND EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.link_scope_id)) OR (b.link_scope_type='group' AND EXISTS (SELECT 1 FROM public_dim_groups v WHERE v.id=b.link_scope_id)) OR (b.link_scope_type='organization' AND EXISTS (SELECT 1 FROM public_dim_organizations v WHERE v.id=b.link_scope_id)));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_soundtrack_links AS
SELECT b.* FROM bridge_soundtrack_links b
WHERE (b.object_type='personaje' AND EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.object_id)) OR (b.object_type='temporada' AND EXISTS (SELECT 1 FROM public_dim_seasons v WHERE v.id=b.object_id)) OR (b.object_type='episodio' AND EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=b.object_id));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_timeline_links AS
SELECT b.* FROM bridge_timeline_links b
WHERE EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.event_id) AND ((b.relation_type='personaje' AND EXISTS (SELECT 1 FROM public_fact_characters v WHERE v.id=b.ref_id)) OR (b.relation_type='capitulo' AND EXISTS (SELECT 1 FROM public_dim_chapters v WHERE v.id=b.ref_id)));

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_fact_party_members_changes AS
SELECT b.* FROM fact_party_members_changes b
WHERE EXISTS (SELECT 1 FROM public_fact_party_members v WHERE v.id=b.party_member_id);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_dim_soundtracks AS
SELECT b.* FROM dim_soundtracks b
WHERE NOT EXISTS (SELECT 1 FROM bridge_soundtrack_links v WHERE v.soundtrack_id=b.id) OR EXISTS (SELECT 1 FROM public_bridge_soundtrack_links v WHERE v.soundtrack_id=b.id);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_timeline_events_chronicles AS
SELECT b.* FROM bridge_timeline_events_chronicles b
WHERE EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.event_id)
  AND EXISTS (SELECT 1 FROM public_dim_chronicles v WHERE v.id=b.chronicle_id);

CREATE OR REPLACE SQL SECURITY INVOKER VIEW public_bridge_timeline_events_realities AS
SELECT b.* FROM bridge_timeline_events_realities b
WHERE EXISTS (SELECT 1 FROM public_fact_timeline_events v WHERE v.id=b.event_id);
