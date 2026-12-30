/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_auspices_energy_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `auspice_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `energy_value` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_auspices_energy_resources_detail_resource` (`auspice_id`,`resource_id`),
  KEY `idx_bridge_auspices_energy_resources_detail` (`auspice_id`),
  KEY `idx_bridge_auspices_energy_resources_resource` (`resource_id`),
  KEY `idx_bridge_auspices_energy_resources_active_sort` (`is_active`,`sort_order`),
  CONSTRAINT `fk_baer_auspice` FOREIGN KEY (`auspice_id`) REFERENCES `dim_auspices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_baer_resource` FOREIGN KEY (`resource_id`) REFERENCES `dim_systems_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_bibliography_publications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bibliography_id` int(10) unsigned NOT NULL,
  `entity_table` varchar(64) NOT NULL,
  `entity_id` int(10) unsigned NOT NULL,
  `context_system_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bib_publication_member` (`bibliography_id`,`entity_table`,`entity_id`,`context_system_id`),
  KEY `idx_bib_publication_lookup` (`entity_table`,`entity_id`,`context_system_id`),
  CONSTRAINT `fk_bib_publication_book` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_breeds_energy_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `breed_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `energy_value` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_breeds_energy_resources_detail_resource` (`breed_id`,`resource_id`),
  KEY `idx_bridge_breeds_energy_resources_detail` (`breed_id`),
  KEY `idx_bridge_breeds_energy_resources_resource` (`resource_id`),
  KEY `idx_bridge_breeds_energy_resources_active_sort` (`is_active`,`sort_order`),
  CONSTRAINT `fk_brer_breed` FOREIGN KEY (`breed_id`) REFERENCES `dim_breeds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_brer_resource` FOREIGN KEY (`resource_id`) REFERENCES `dim_systems_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_chapters_characters` (
  `chapter_id` int(10) unsigned NOT NULL,
  `character_id` int(10) unsigned NOT NULL,
  `participation_role` enum('npc','player') NOT NULL DEFAULT 'npc',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`chapter_id`,`character_id`),
  KEY `fk_bcc_character` (`character_id`),
  CONSTRAINT `fk_bcc_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `dim_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcc_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_conditions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `condition_id` int(10) unsigned NOT NULL,
  `instance_no` smallint(5) unsigned NOT NULL DEFAULT 1,
  `location` varchar(120) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `source` varchar(150) DEFAULT NULL,
  `acquired_at` datetime DEFAULT NULL,
  `healed_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bcc_character_condition_instance` (`character_id`,`condition_id`,`instance_no`),
  KEY `idx_bcc_condition` (`condition_id`),
  KEY `idx_bcc_character_active` (`character_id`,`is_active`),
  CONSTRAINT `fk_bcharscond_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcharscond_condition` FOREIGN KEY (`condition_id`) REFERENCES `dim_character_conditions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_docs` (
  `character_id` int(10) unsigned NOT NULL,
  `doc_id` int(10) unsigned NOT NULL,
  `relation_label` varchar(120) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`character_id`,`doc_id`),
  KEY `idx_bcd_doc` (`doc_id`),
  KEY `idx_bcd_character_sort` (`character_id`,`sort_order`),
  CONSTRAINT `fk_bcd_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcd_doc` FOREIGN KEY (`doc_id`) REFERENCES `fact_docs` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_external_links` (
  `character_id` int(10) unsigned NOT NULL,
  `external_link_id` int(10) unsigned NOT NULL,
  `relation_label` varchar(120) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`character_id`,`external_link_id`),
  KEY `idx_bcel_external_link` (`external_link_id`),
  KEY `idx_bcel_character_sort` (`character_id`,`sort_order`),
  CONSTRAINT `fk_bcel_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcel_external_link` FOREIGN KEY (`external_link_id`) REFERENCES `fact_external_links` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_groups` (
  `character_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned NOT NULL,
  `position` varchar(100) NOT NULL DEFAULT '',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`character_id`,`group_id`),
  UNIQUE KEY `uq_char_group` (`character_id`,`group_id`),
  KEY `fk_bcg_group` (`group_id`),
  CONSTRAINT `fk_bcg_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcg_group` FOREIGN KEY (`group_id`) REFERENCES `dim_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_items` (
  `character_id` int(10) unsigned NOT NULL,
  `item_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`character_id`,`item_id`),
  UNIQUE KEY `uq_bci_character_item` (`character_id`,`item_id`),
  KEY `idx_personaje` (`character_id`),
  KEY `idx_objeto` (`item_id`),
  CONSTRAINT `fk_bci_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bci_item` FOREIGN KEY (`item_id`) REFERENCES `fact_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_merits_flaws` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `merit_flaw_id` int(10) unsigned NOT NULL,
  `level` tinyint(2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bcmf_character_merit_flaw` (`character_id`,`merit_flaw_id`),
  KEY `idx_personaje` (`character_id`),
  KEY `idx_mer_y_def` (`merit_flaw_id`),
  CONSTRAINT `fk_bcmf_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcmf_merit_flaw` FOREIGN KEY (`merit_flaw_id`) REFERENCES `dim_merits_flaws` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_misc_systems` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `misc_system_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bcsm_character_misc` (`character_id`,`misc_system_id`),
  KEY `idx_bcsm_misc` (`misc_system_id`),
  KEY `idx_bcsm_character_active` (`character_id`,`is_active`,`sort_order`),
  CONSTRAINT `fk_bcsm_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcsm_misc` FOREIGN KEY (`misc_system_id`) REFERENCES `fact_misc_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_org` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `organization_id` int(10) unsigned NOT NULL,
  `department_id` int(10) unsigned DEFAULT NULL,
  `parent_bridge_id` int(10) unsigned DEFAULT NULL,
  `hierarchy_level` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `position_name` varchar(150) NOT NULL DEFAULT '',
  `position_code` varchar(120) DEFAULT NULL,
  `scope_label` varchar(150) DEFAULT NULL,
  `responsibility` text DEFAULT NULL,
  `is_head` tinyint(1) NOT NULL DEFAULT 0,
  `is_primary` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_char_org_position` (`character_id`,`organization_id`,`department_id`,`position_name`),
  KEY `idx_bco2_org_level` (`organization_id`,`hierarchy_level`,`sort_order`),
  KEY `idx_bco2_department` (`department_id`,`sort_order`),
  KEY `idx_bco2_parent` (`parent_bridge_id`),
  KEY `idx_bco2_character` (`character_id`,`is_active`),
  CONSTRAINT `fk_bco2_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bco2_department` FOREIGN KEY (`department_id`) REFERENCES `dim_organization_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bco2_org` FOREIGN KEY (`organization_id`) REFERENCES `dim_organizations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bco2_parent` FOREIGN KEY (`parent_bridge_id`) REFERENCES `bridge_characters_org` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_bco2_level` CHECK (`hierarchy_level` between 0 and 99)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_organizations` (
  `character_id` int(10) unsigned NOT NULL,
  `organization_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `role` varchar(100) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`character_id`,`organization_id`),
  UNIQUE KEY `uq_char_clan` (`character_id`,`organization_id`),
  KEY `idx_hccb_char_active` (`character_id`,`is_active`),
  KEY `idx_hccb_clan` (`organization_id`),
  CONSTRAINT `fk_bco_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bco_organization` FOREIGN KEY (`organization_id`) REFERENCES `dim_organizations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_powers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `power_kind` enum('dones','disciplinas','rituales') NOT NULL,
  `power_id` int(10) unsigned NOT NULL,
  `power_level` int(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bcp_character_kind_power` (`character_id`,`power_kind`,`power_id`),
  CONSTRAINT `fk_bcp_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_relations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `source_id` int(10) unsigned NOT NULL,
  `target_id` int(10) unsigned NOT NULL,
  `relation_type` varchar(100) NOT NULL,
  `tag` varchar(100) DEFAULT NULL,
  `importance` int(11) DEFAULT 0,
  `description` text DEFAULT NULL,
  `arrows` enum('','to','from','to,from') NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_bcr_source` (`source_id`),
  KEY `fk_bcr_target` (`target_id`),
  CONSTRAINT `fk_bcr_source` FOREIGN KEY (`source_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcr_target` FOREIGN KEY (`target_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_system_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `value_permanent` int(11) NOT NULL DEFAULT 0,
  `value_temporary` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_char_resource` (`character_id`,`resource_id`),
  KEY `idx_bcsr_character` (`character_id`),
  KEY `idx_bcsr_resource` (`resource_id`),
  CONSTRAINT `fk_bcsr_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcsr_resource` FOREIGN KEY (`resource_id`) REFERENCES `dim_systems_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_system_resources_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `old_permanent` int(11) DEFAULT NULL,
  `new_permanent` int(11) DEFAULT NULL,
  `old_temporary` int(11) DEFAULT NULL,
  `new_temporary` int(11) DEFAULT NULL,
  `delta_permanent` int(11) DEFAULT NULL,
  `delta_temporary` int(11) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `source` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bcsrl_character` (`character_id`),
  KEY `idx_bcsrl_resource` (`resource_id`),
  KEY `idx_bcsrl_source_created` (`source`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_traits` (
  `character_id` int(10) unsigned NOT NULL,
  `trait_id` int(10) unsigned NOT NULL,
  `value` tinyint(4) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`character_id`,`trait_id`),
  KEY `idx_fct_trait_id` (`trait_id`),
  CONSTRAINT `fk_bct_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bct_trait` FOREIGN KEY (`trait_id`) REFERENCES `dim_traits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_characters_traits_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `trait_id` int(10) unsigned NOT NULL,
  `old_value` tinyint(4) DEFAULT NULL,
  `new_value` tinyint(4) DEFAULT NULL,
  `delta` smallint(6) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `source` varchar(50) NOT NULL DEFAULT 'backfill',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_fctl_character` (`character_id`),
  KEY `idx_fctl_trait` (`trait_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_character_conditions_traits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `condition_id` int(10) unsigned NOT NULL,
  `trait_id` int(10) unsigned NOT NULL,
  `modifier_value` smallint(6) NOT NULL DEFAULT 0,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bcct_condition_trait` (`condition_id`,`trait_id`),
  KEY `idx_bcct_trait` (`trait_id`),
  CONSTRAINT `fk_bcct_condition` FOREIGN KEY (`condition_id`) REFERENCES `dim_character_conditions` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcct_trait` FOREIGN KEY (`trait_id`) REFERENCES `dim_traits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_forms_applicability` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `form_id` int(10) unsigned NOT NULL,
  `breed_id` int(10) unsigned DEFAULT NULL,
  `tribe_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bfa_form_breed` (`form_id`,`breed_id`),
  UNIQUE KEY `uq_bfa_form_tribe` (`form_id`,`tribe_id`),
  KEY `idx_bfa_breed` (`breed_id`),
  KEY `idx_bfa_tribe` (`tribe_id`),
  CONSTRAINT `fk_bfa_breed` FOREIGN KEY (`breed_id`) REFERENCES `dim_breeds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bfa_form` FOREIGN KEY (`form_id`) REFERENCES `dim_forms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bfa_tribe` FOREIGN KEY (`tribe_id`) REFERENCES `dim_tribes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_forms_traits` (
  `form_id` int(10) unsigned NOT NULL,
  `trait_id` int(10) unsigned NOT NULL,
  `modifier` smallint(6) NOT NULL DEFAULT 0,
  `override_value` smallint(6) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`form_id`,`trait_id`),
  KEY `idx_bft_trait_id` (`trait_id`),
  CONSTRAINT `fk_bft_form` FOREIGN KEY (`form_id`) REFERENCES `dim_forms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bft_trait` FOREIGN KEY (`trait_id`) REFERENCES `dim_traits` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_gifts_availability` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `gift_id` int(10) unsigned NOT NULL,
  `system_id` int(10) unsigned NOT NULL,
  `scope_type` enum('system','race','auspice','tribe','organization') NOT NULL,
  `scope_id` int(10) unsigned NOT NULL,
  `rank_override` varchar(25) DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bga_gift_scope` (`gift_id`,`system_id`,`scope_type`,`scope_id`),
  KEY `idx_bga_gift` (`gift_id`),
  KEY `idx_bga_system` (`system_id`),
  KEY `idx_bga_scope` (`system_id`,`scope_type`,`scope_id`),
  KEY `idx_bga_bibliography` (`bibliography_id`),
  CONSTRAINT `fk_bga_bibliography` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_bga_gift` FOREIGN KEY (`gift_id`) REFERENCES `fact_gifts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bga_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_gifts_relations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `gift_id` int(10) unsigned NOT NULL,
  `related_gift_id` int(10) unsigned NOT NULL,
  `relation_type` enum('mechanics_from','variant_of') NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bgr_source_type` (`gift_id`,`relation_type`),
  KEY `idx_bgr_related_gift` (`related_gift_id`),
  CONSTRAINT `fk_bgr_gift` FOREIGN KEY (`gift_id`) REFERENCES `fact_gifts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bgr_related_gift` FOREIGN KEY (`related_gift_id`) REFERENCES `fact_gifts` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_maneuvers_forms` (
  `maneuver_id` int(10) unsigned NOT NULL,
  `form_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`maneuver_id`,`form_id`),
  KEY `idx_bmf_form_id` (`form_id`),
  CONSTRAINT `fk_bmf_form` FOREIGN KEY (`form_id`) REFERENCES `dim_forms` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bmf_maneuver` FOREIGN KEY (`maneuver_id`) REFERENCES `fact_combat_maneuvers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_maneuvers_systems` (
  `maneuver_id` int(10) unsigned NOT NULL,
  `system_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`maneuver_id`,`system_id`),
  KEY `idx_bms_system_id` (`system_id`),
  CONSTRAINT `fk_bms_maneuver` FOREIGN KEY (`maneuver_id`) REFERENCES `fact_combat_maneuvers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bms_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_misc_systems_energy_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `misc_system_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `energy_value` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_misc_systems_energy_resources_detail_resource` (`misc_system_id`,`resource_id`),
  KEY `idx_bridge_misc_systems_energy_resources_detail` (`misc_system_id`),
  KEY `idx_bridge_misc_systems_energy_resources_resource` (`resource_id`),
  KEY `idx_bridge_misc_systems_energy_resources_active_sort` (`is_active`,`sort_order`),
  CONSTRAINT `fk_bmser_misc_system` FOREIGN KEY (`misc_system_id`) REFERENCES `fact_misc_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bmser_resource` FOREIGN KEY (`resource_id`) REFERENCES `dim_systems_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_organizations_groups` (
  `organization_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`organization_id`,`group_id`),
  UNIQUE KEY `uq_clan_group` (`organization_id`,`group_id`),
  KEY `fk_bog_group` (`group_id`),
  CONSTRAINT `fk_bog_group` FOREIGN KEY (`group_id`) REFERENCES `dim_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bog_organization` FOREIGN KEY (`organization_id`) REFERENCES `dim_organizations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_player_api_credential_scopes` (
  `credential_id` int(10) unsigned NOT NULL,
  `scope` varchar(80) NOT NULL,
  PRIMARY KEY (`credential_id`,`scope`),
  CONSTRAINT `fk_player_api_credential_scopes_credential` FOREIGN KEY (`credential_id`) REFERENCES `fact_player_api_credentials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_season_order_nodes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_key` varchar(80) NOT NULL,
  `order_label` varchar(150) NOT NULL DEFAULT '',
  `position` int(10) unsigned NOT NULL DEFAULT 0,
  `branch_type` varchar(20) NOT NULL DEFAULT 'main',
  `parent_node_id` int(10) unsigned DEFAULT NULL,
  `node_kind` varchar(30) NOT NULL DEFAULT 'season',
  `season_id` int(10) unsigned DEFAULT NULL,
  `episode_start` smallint(5) unsigned DEFAULT NULL,
  `episode_end` smallint(5) unsigned DEFAULT NULL,
  `label` varchar(190) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bson_order_branch_pos` (`order_key`,`is_active`,`branch_type`,`position`,`id`),
  KEY `idx_bson_parent` (`parent_node_id`),
  KEY `idx_bson_season` (`season_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_soundtrack_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `soundtrack_id` int(10) unsigned NOT NULL,
  `object_type` enum('personaje','temporada','episodio') NOT NULL,
  `object_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bsl_triplet` (`soundtrack_id`,`object_type`,`object_id`),
  KEY `idx_bsl_object_lookup` (`object_type`,`object_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_spoiler_character_relations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `layer_id` int(10) unsigned NOT NULL,
  `source_id` int(10) unsigned NOT NULL,
  `target_id` int(10) unsigned NOT NULL,
  `relation_type` varchar(100) NOT NULL,
  `tag` varchar(100) NOT NULL DEFAULT '',
  `importance` int(11) NOT NULL DEFAULT 0,
  `description` text NOT NULL,
  `arrows` enum('','to','from','to,from') NOT NULL DEFAULT '',
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_spoiler_relation_layer` (`layer_id`),
  KEY `idx_spoiler_relation_source` (`source_id`),
  KEY `idx_spoiler_relation_target` (`target_id`),
  KEY `idx_hg_scr_visibility` (`layer_id`,`is_published`),
  CONSTRAINT `fk_spoiler_relation_layer` FOREIGN KEY (`layer_id`) REFERENCES `fact_spoiler_layers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_spoiler_relation_source` FOREIGN KEY (`source_id`) REFERENCES `fact_characters` (`id`),
  CONSTRAINT `fk_spoiler_relation_target` FOREIGN KEY (`target_id`) REFERENCES `fact_characters` (`id`),
  CONSTRAINT `chk_spoiler_relation_distinct_characters` CHECK (`source_id` <> `target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_systems_detail_labels` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_id` int(10) unsigned NOT NULL,
  `label_auspice` varchar(120) NOT NULL DEFAULT '',
  `label_breed` varchar(120) NOT NULL DEFAULT '',
  `label_tribe` varchar(120) NOT NULL DEFAULT '',
  `label_misc` varchar(120) NOT NULL DEFAULT '',
  `label_pack` varchar(120) NOT NULL DEFAULT '',
  `label_clan` varchar(120) NOT NULL DEFAULT '',
  `label_pk_name` varchar(120) NOT NULL DEFAULT '',
  `label_social` varchar(120) NOT NULL DEFAULT '',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_systems_detail_labels_system` (`system_id`),
  KEY `idx_bridge_systems_detail_labels_active` (`is_active`),
  CONSTRAINT `fk_bridge_systems_detail_labels_sys` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_systems_ex_auspices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_id` int(10) unsigned NOT NULL,
  `auspice_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_ex_auspice` (`system_id`,`auspice_id`),
  KEY `idx_bsea_system` (`system_id`),
  KEY `idx_bsea_auspice` (`auspice_id`),
  CONSTRAINT `fk_bsea_auspice` FOREIGN KEY (`auspice_id`) REFERENCES `dim_auspices` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bsea_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_systems_ex_races` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_id` int(10) unsigned NOT NULL,
  `race_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_ex_race` (`system_id`,`race_id`),
  KEY `idx_bser_system` (`system_id`),
  KEY `idx_bser_race` (`race_id`),
  CONSTRAINT `fk_bser_race` FOREIGN KEY (`race_id`) REFERENCES `dim_breeds` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bser_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_systems_ex_tribes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_id` int(10) unsigned NOT NULL,
  `tribe_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_ex_tribe` (`system_id`,`tribe_id`),
  KEY `idx_best_system` (`system_id`),
  KEY `idx_best_tribe` (`tribe_id`),
  CONSTRAINT `fk_best_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_best_tribe` FOREIGN KEY (`tribe_id`) REFERENCES `dim_tribes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_systems_form_icons` (
  `system_id` int(10) unsigned NOT NULL,
  `icon_html` varchar(64) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`system_id`),
  CONSTRAINT `fk_bridge_systems_form_icons_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_systems_resources_to_system` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `system_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_system_resource` (`system_id`,`resource_id`),
  KEY `idx_bridge_system` (`system_id`),
  KEY `idx_bridge_resource` (`resource_id`),
  CONSTRAINT `fk_bridge_sys_res_to_system_sys` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_timeline_events_chapters` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `chapter_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_btech_event_chapter` (`event_id`,`chapter_id`),
  KEY `idx_btech_chapter` (`chapter_id`),
  KEY `idx_btech_event_sort` (`event_id`,`sort_order`),
  CONSTRAINT `fk_btech_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `dim_chapters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_btech_event` FOREIGN KEY (`event_id`) REFERENCES `fact_timeline_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_timeline_events_characters` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `character_id` int(10) unsigned NOT NULL,
  `role_label` varchar(80) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_btec_event_character` (`event_id`,`character_id`),
  KEY `idx_btec_character` (`character_id`),
  KEY `idx_btec_event_sort` (`event_id`,`sort_order`),
  CONSTRAINT `fk_btec_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_btec_event` FOREIGN KEY (`event_id`) REFERENCES `fact_timeline_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_timeline_events_chronicles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `chronicle_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_btecr_event_chronicle` (`event_id`,`chronicle_id`),
  KEY `idx_btecr_chronicle` (`chronicle_id`),
  KEY `idx_btecr_event_sort` (`event_id`,`sort_order`),
  CONSTRAINT `fk_btecr_chronicle` FOREIGN KEY (`chronicle_id`) REFERENCES `dim_chronicles` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_btecr_event` FOREIGN KEY (`event_id`) REFERENCES `fact_timeline_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_timeline_events_realities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `reality_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_bter_event_reality` (`event_id`,`reality_id`),
  KEY `idx_bter_reality` (`reality_id`),
  KEY `idx_bter_event_sort` (`event_id`,`sort_order`),
  CONSTRAINT `fk_bter_event` FOREIGN KEY (`event_id`) REFERENCES `fact_timeline_events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bter_reality` FOREIGN KEY (`reality_id`) REFERENCES `dim_realities` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_timeline_links` (
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `relation_type` enum('capitulo','personaje') NOT NULL,
  `ref_id` int(10) unsigned NOT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `evento_id` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_traits_availability` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `trait_id` int(10) unsigned NOT NULL,
  `system_id` int(10) unsigned NOT NULL,
  `scope_type` varchar(20) NOT NULL,
  `scope_id` int(10) unsigned NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_traits_availability` (`trait_id`,`system_id`,`scope_type`,`scope_id`),
  KEY `idx_bridge_traits_availability_system_scope` (`system_id`,`scope_type`,`scope_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_tribes_breeds` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tribe_id` int(10) unsigned NOT NULL,
  `breed_id` int(10) unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_tribes_breeds` (`tribe_id`,`breed_id`),
  KEY `idx_bridge_tribes_breeds_breed` (`breed_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bridge_tribes_energy_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tribe_id` int(10) unsigned NOT NULL,
  `resource_id` int(10) unsigned NOT NULL,
  `energy_value` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_bridge_tribes_energy_resources_detail_resource` (`tribe_id`,`resource_id`),
  KEY `idx_bridge_tribes_energy_resources_detail` (`tribe_id`),
  KEY `idx_bridge_tribes_energy_resources_resource` (`resource_id`),
  KEY `idx_bridge_tribes_energy_resources_active_sort` (`is_active`,`sort_order`),
  CONSTRAINT `fk_bter_resource` FOREIGN KEY (`resource_id`) REFERENCES `dim_systems_resources` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bter_tribe` FOREIGN KEY (`tribe_id`) REFERENCES `dim_tribes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_archetypes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `willpower_text` longtext NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_archetypes_biblio` (`bibliography_id`),
  CONSTRAINT `fk_dim_archetypes_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_auspices` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `energy_resources_configured` tinyint(1) NOT NULL DEFAULT 0,
  `description` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_auspices_biblio` (`bibliography_id`),
  KEY `idx_dim_auspices_system_id` (`system_id`),
  CONSTRAINT `fk_dim_auspices_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_dim_auspices_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_bibliographies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `sort_order` int(3) NOT NULL,
  `name` varchar(100) NOT NULL,
  `year` int(4) NOT NULL,
  `publisher` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_breeds` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `native_form_id` int(10) unsigned DEFAULT NULL,
  `regen_normal_per_turn` tinyint(3) unsigned DEFAULT NULL,
  `regen_stress_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `regen_in_native_form` tinyint(1) DEFAULT NULL,
  `regen_aggravated_auto` tinyint(1) DEFAULT NULL,
  `form_system_id` int(10) unsigned DEFAULT NULL,
  `energy_resources_configured` tinyint(1) NOT NULL DEFAULT 0,
  `description` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_breeds_biblio` (`bibliography_id`),
  KEY `idx_dim_breeds_system_id` (`system_id`),
  KEY `idx_dim_breeds_form_system_id` (`form_system_id`),
  CONSTRAINT `fk_dim_breeds_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_dim_breeds_form_system` FOREIGN KEY (`form_system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_dim_breeds_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_chapters` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `chapter_number` int(10) NOT NULL,
  `season_id` int(10) unsigned DEFAULT NULL,
  `synopsis` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL DEFAULT '',
  `played_date` date DEFAULT NULL,
  `played_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_chapters_season_id` (`season_id`),
  CONSTRAINT `fk_dim_chapters_season_id` FOREIGN KEY (`season_id`) REFERENCES `dim_seasons` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_character_conditions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT '',
  `description` longtext NOT NULL,
  `max_instances` smallint(5) unsigned DEFAULT 1,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_character_conditions_biblio` (`bibliography_id`),
  FULLTEXT KEY `name` (`name`),
  FULLTEXT KEY `description` (`description`),
  CONSTRAINT `fk_dim_character_conditions_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_character_status` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(60) NOT NULL,
  `label` varchar(100) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(10) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_dcs_label` (`label`),
  UNIQUE KEY `uniq_dcs_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_character_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `kind` varchar(100) NOT NULL,
  `image_url` varchar(600) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL,
  `sort_order` int(2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `id` (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_chronicles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) NOT NULL,
  `sort_order` int(2) NOT NULL DEFAULT 0,
  `name` varchar(100) NOT NULL,
  `image_url` varchar(600) NOT NULL DEFAULT '',
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_datatable_columns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `datatable_id` varchar(100) NOT NULL,
  `datatable_label` varchar(100) NOT NULL,
  `column_index` smallint(5) unsigned NOT NULL,
  `column_label` varchar(100) NOT NULL,
  `visible_default` tinyint(1) NOT NULL DEFAULT 0,
  `is_core` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_datatable_column` (`datatable_id`,`column_index`),
  KEY `idx_datatable_columns_table` (`datatable_id`,`column_index`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_discipline_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_doc_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kind` varchar(100) NOT NULL,
  `sort_order` int(2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_forms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `form` varchar(30) NOT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 999,
  `description` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `silhouette_image_url` varchar(255) DEFAULT NULL,
  `weapons` tinyint(1) NOT NULL,
  `firearms` tinyint(1) NOT NULL,
  `hpregen` int(10) NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_forms_biblio` (`bibliography_id`),
  KEY `idx_dim_forms_system_id` (`system_id`),
  CONSTRAINT `fk_dim_forms_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_dim_forms_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_gift_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(2) NOT NULL,
  `determinant` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_groups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `chronicle_id` int(10) unsigned NOT NULL,
  `totem_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_groups_chronicle_id` (`chronicle_id`),
  KEY `idx_dim_groups_totem_id` (`totem_id`),
  CONSTRAINT `fk_dim_groups_chronicle` FOREIGN KEY (`chronicle_id`) REFERENCES `dim_chronicles` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dim_groups_totem` FOREIGN KEY (`totem_id`) REFERENCES `dim_totems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_item_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `sort_order` int(2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_maps` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `center_lat` decimal(9,6) NOT NULL,
  `center_lng` decimal(9,6) NOT NULL,
  `default_zoom` tinyint(3) unsigned NOT NULL DEFAULT 8,
  `min_zoom` tinyint(3) unsigned DEFAULT 3,
  `max_zoom` tinyint(3) unsigned DEFAULT 19,
  `bounds_sw_lat` decimal(9,6) DEFAULT NULL,
  `bounds_sw_lng` decimal(9,6) DEFAULT NULL,
  `bounds_ne_lat` decimal(9,6) DEFAULT NULL,
  `bounds_ne_lng` decimal(9,6) DEFAULT NULL,
  `default_tile` varchar(120) DEFAULT 'carto-dark',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_map_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `color_hex` char(7) NOT NULL DEFAULT '#95a5a6',
  `icon` varchar(255) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `slug` (`slug`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_menu_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `menu_key` varchar(60) DEFAULT NULL,
  `label` varchar(120) NOT NULL,
  `href` varchar(255) NOT NULL DEFAULT '#',
  `icon` varchar(255) DEFAULT NULL,
  `icon_hover` varchar(255) DEFAULT NULL,
  `item_type` enum('static','dynamic','separator') NOT NULL DEFAULT 'static',
  `dynamic_source` varchar(50) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `target` enum('_self','_blank') NOT NULL DEFAULT '_self',
  `css_class` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_merits_flaws` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `kind` varchar(100) NOT NULL,
  `affiliation` varchar(100) NOT NULL,
  `cost` varchar(3) NOT NULL,
  `description` longtext NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_merits_flaws_biblio` (`bibliography_id`),
  KEY `idx_dim_merits_flaws_system_id` (`system_id`),
  FULLTEXT KEY `descripcion` (`description`,`system_name`),
  FULLTEXT KEY `name` (`name`),
  CONSTRAINT `fk_dim_merits_flaws_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_dim_merits_flaws_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_organizations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `sort_order` int(3) NOT NULL,
  `name` varchar(100) NOT NULL,
  `totem_id` int(10) unsigned DEFAULT NULL,
  `color` varchar(7) DEFAULT '#eeeeee',
  `is_npc` tinyint(1) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_organizations_totem_id` (`totem_id`),
  CONSTRAINT `fk_dim_organizations_totem` FOREIGN KEY (`totem_id`) REFERENCES `dim_totems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_organization_departments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `organization_id` int(10) unsigned NOT NULL,
  `parent_department_id` int(10) unsigned DEFAULT NULL,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `department_type` enum('board','department','unit','delegation','special','territory','other') NOT NULL DEFAULT 'department',
  `hierarchy_level` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `color` varchar(7) DEFAULT '#e2e8f0',
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dim_org_dept_pretty` (`organization_id`,`pretty_id`),
  KEY `idx_dim_org_dept_org_parent` (`organization_id`,`parent_department_id`,`sort_order`),
  KEY `idx_dim_org_dept_level` (`organization_id`,`hierarchy_level`,`sort_order`),
  KEY `fk_dim_org_dept_parent` (`parent_department_id`),
  CONSTRAINT `fk_dim_org_dept_org` FOREIGN KEY (`organization_id`) REFERENCES `dim_organizations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_dim_org_dept_parent` FOREIGN KEY (`parent_department_id`) REFERENCES `dim_organization_departments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_dim_org_dept_level` CHECK (`hierarchy_level` between 0 and 99)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_parties` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_players` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `surname` varchar(100) NOT NULL,
  `show_in_catalog` tinyint(1) NOT NULL DEFAULT 0,
  `picture` varchar(600) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_realities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_name` (`name`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_rite_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `sort_order` int(3) NOT NULL,
  `name` varchar(100) NOT NULL,
  `determinant` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_seasons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `season_kind` enum('temporada','inciso','historia_personal','especial') DEFAULT NULL,
  `chronicle_id` int(10) unsigned DEFAULT NULL,
  `season_number` int(10) NOT NULL,
  `sort_order` int(11) DEFAULT NULL,
  `finished` tinyint(1) DEFAULT 0,
  `description` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_seasons_chronicle_id` (`chronicle_id`),
  CONSTRAINT `fk_dim_seasons_chronicle` FOREIGN KEY (`chronicle_id`) REFERENCES `dim_chronicles` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_soundtracks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `artist` varchar(255) DEFAULT NULL,
  `youtube_url` varchar(255) DEFAULT NULL,
  `context_title` varchar(255) DEFAULT NULL,
  `added_at` date DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_systems` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `sort_order` int(3) NOT NULL,
  `forms` tinyint(1) NOT NULL,
  `description` longtext NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_systems_biblio` (`bibliography_id`),
  CONSTRAINT `fk_dim_systems_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_systems_resources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `kind` varchar(30) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `description` longtext DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_dim_systems_resources_name_kind` (`name`,`kind`),
  KEY `idx_dim_systems_resources_kind_sort` (`kind`,`sort_order`),
  KEY `idx_dim_systems_resources_pretty_id` (`pretty_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_timeline_events_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(80) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `color_hex` char(7) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  UNIQUE KEY `uniq_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_totems` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `totem_type_id` int(3) NOT NULL,
  `cost` int(2) NOT NULL,
  `description` longtext NOT NULL,
  `traits` longtext NOT NULL,
  `prohibited` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_totems_biblio` (`bibliography_id`),
  CONSTRAINT `fk_dim_totems_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_totem_types` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `sort_order` int(3) NOT NULL,
  `name` varchar(100) NOT NULL,
  `determinant` varchar(10) NOT NULL,
  `description` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_traits` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `kind` varchar(100) NOT NULL,
  `classification` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `levels` longtext NOT NULL,
  `posse` longtext NOT NULL,
  `special` longtext NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_traits_biblio` (`bibliography_id`),
  FULLTEXT KEY `descripcion` (`description`),
  FULLTEXT KEY `name` (`name`),
  CONSTRAINT `fk_dim_traits_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_tribes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `patron_totem_id` int(10) unsigned DEFAULT NULL,
  `affiliation` varchar(100) NOT NULL,
  `energy_resources_configured` tinyint(1) NOT NULL DEFAULT 0,
  `description` longtext NOT NULL,
  `powers` longtext NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_dim_tribes_biblio` (`bibliography_id`),
  KEY `idx_dim_tribes_system_id` (`system_id`),
  CONSTRAINT `fk_dim_tribes_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_dim_tribes_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dim_web_configuration` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `config_name` varchar(255) NOT NULL,
  `config_value` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_actions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(80) NOT NULL DEFAULT '',
  `text` longtext NOT NULL,
  `image_url` varchar(600) DEFAULT NULL,
  `attribute_trait_id` int(10) unsigned NOT NULL,
  `skill_trait_id` int(10) unsigned NOT NULL,
  `difficulty_mode` enum('fixed','variable') NOT NULL DEFAULT 'variable',
  `fixed_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `suggested_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `min_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `max_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_fact_actions_pretty_id` (`pretty_id`),
  KEY `idx_fact_actions_category` (`category`),
  KEY `idx_fact_actions_attribute_trait` (`attribute_trait_id`),
  KEY `idx_fact_actions_skill_trait` (`skill_trait_id`),
  KEY `idx_fact_actions_bibliography` (`bibliography_id`),
  CONSTRAINT `fk_fact_actions_attribute_trait` FOREIGN KEY (`attribute_trait_id`) REFERENCES `dim_traits` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fact_actions_bibliography` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_fact_actions_skill_trait` FOREIGN KEY (`skill_trait_id`) REFERENCES `dim_traits` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_admin_posts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author` varchar(30) NOT NULL,
  `title` varchar(50) NOT NULL,
  `posted_at` date NOT NULL,
  `message` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_admin_section_usage_daily` (
  `section_key` varchar(100) NOT NULL,
  `access_date` date NOT NULL,
  `view_count` int(10) unsigned NOT NULL DEFAULT 0,
  `first_seen_at` datetime NOT NULL DEFAULT current_timestamp(),
  `last_seen_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`section_key`,`access_date`),
  KEY `idx_admin_section_usage_date` (`access_date`),
  KEY `idx_admin_section_usage_last_seen` (`last_seen_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_characters` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(50) NOT NULL,
  `alias` varchar(20) NOT NULL,
  `garou_name` varchar(100) NOT NULL,
  `gender` varchar(1) DEFAULT 'f',
  `concept` varchar(50) NOT NULL,
  `chronicle_id` int(10) unsigned NOT NULL,
  `reality_id` int(10) unsigned NOT NULL DEFAULT 1,
  `player_id` int(10) unsigned NOT NULL,
  `character_kind` varchar(3) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `totem_id` int(10) unsigned DEFAULT NULL,
  `status_id` int(10) unsigned DEFAULT NULL,
  `character_type_id` int(10) unsigned NOT NULL,
  `breed_id` int(10) unsigned NOT NULL,
  `auspice_id` int(10) unsigned NOT NULL,
  `tribe_id` int(10) unsigned NOT NULL,
  `nature_id` int(10) unsigned DEFAULT NULL,
  `demeanor_id` int(10) unsigned DEFAULT NULL,
  `birthdate_text` varchar(50) NOT NULL DEFAULT 'Desconocido',
  `rank` varchar(30) NOT NULL DEFAULT '',
  `image_url` varchar(600) NOT NULL,
  `text_color` varchar(100) NOT NULL DEFAULT 'SkyBlue',
  `info_text` longtext NOT NULL DEFAULT '',
  `notes` longtext NOT NULL,
  `is_abandoned` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_characters_system_id` (`system_id`),
  KEY `idx_fact_characters_totem_id` (`totem_id`),
  KEY `idx_fact_characters_reality_id` (`reality_id`),
  KEY `idx_fc_chron_kind_abandoned` (`chronicle_id`,`character_kind`,`is_abandoned`),
  KEY `idx_fc_kind_status_abandoned` (`character_kind`,`is_abandoned`),
  KEY `idx_fc_player_abandoned` (`player_id`,`is_abandoned`),
  KEY `idx_fc_system_kind` (`system_id`,`character_kind`),
  KEY `idx_fc_status_id` (`status_id`),
  FULLTEXT KEY `nombre` (`name`,`info_text`),
  CONSTRAINT `fk_fact_characters_chronicle` FOREIGN KEY (`chronicle_id`) REFERENCES `dim_chronicles` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fact_characters_player` FOREIGN KEY (`player_id`) REFERENCES `dim_players` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fact_characters_reality` FOREIGN KEY (`reality_id`) REFERENCES `dim_realities` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fact_characters_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_fc_status` FOREIGN KEY (`status_id`) REFERENCES `dim_character_status` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Personajes jugadores';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_characters_comments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `nick` varchar(25) NOT NULL,
  `comment_time` time NOT NULL,
  `commented_at` date DEFAULT NULL,
  `message` longtext NOT NULL,
  `ip` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fcc_character_id` (`character_id`),
  CONSTRAINT `fk_fcc_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_characters_deaths` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `killer_character_id` int(10) unsigned DEFAULT NULL,
  `death_timeline_event_id` int(10) unsigned DEFAULT NULL,
  `death_type` enum('accidente','asesinato','catastrofe','suicidio','sacrificio','enfermedad','natural','radiacion','absorcion','destruccion','desconexion','ritual','sobredosis','otros') NOT NULL DEFAULT 'otros',
  `death_date` date DEFAULT NULL,
  `death_description` text DEFAULT NULL,
  `narrative_weight` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_fcd_character_id` (`character_id`),
  KEY `idx_fcd_character_id` (`character_id`),
  KEY `idx_fcd_killer_character_id` (`killer_character_id`),
  KEY `idx_fcd_death_timeline_event_id` (`death_timeline_event_id`),
  CONSTRAINT `fk_fcd_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_fcd_death_timeline_event` FOREIGN KEY (`death_timeline_event_id`) REFERENCES `fact_timeline_events` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_fcd_killer_character` FOREIGN KEY (`killer_character_id`) REFERENCES `fact_characters` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_character_avatar_variants` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `character_id` int(10) unsigned NOT NULL,
  `variant_code` varchar(50) NOT NULL,
  `image_url` varchar(600) NOT NULL DEFAULT '',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_character_variant` (`character_id`,`variant_code`),
  KEY `idx_fcav_variant_code` (`variant_code`),
  CONSTRAINT `fk_fcav_character` FOREIGN KEY (`character_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_combat_maneuvers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `image_url` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `text` longtext NOT NULL,
  `roll` varchar(100) NOT NULL,
  `difficulty` varchar(100) NOT NULL,
  `damage` varchar(100) NOT NULL,
  `actions` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_combat_maneuvers_biblio` (`bibliography_id`),
  KEY `idx_fact_combat_maneuvers_system_id` (`system_id`),
  CONSTRAINT `fk_fact_combat_maneuvers_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_fact_combat_maneuvers_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_content_updates` (
  `entity_type` varchar(50) NOT NULL,
  `entity_id` int(10) unsigned NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`entity_type`,`entity_id`),
  KEY `idx_recent` (`updated_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_csp_posts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `author` varchar(30) NOT NULL,
  `title` varchar(50) NOT NULL,
  `message` longtext NOT NULL,
  `posted_at` varchar(50) DEFAULT NULL,
  `posted_date` date DEFAULT NULL,
  `posted_time` time DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fact_csp_posts_posted_date` (`posted_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_dice_rolls` (
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `roll_name` varchar(150) NOT NULL,
  `dice_pool` int(11) NOT NULL,
  `difficulty` int(11) NOT NULL,
  `roll_results` text NOT NULL,
  `successes` int(11) NOT NULL,
  `botch` tinyint(1) NOT NULL,
  `willpower_spent` tinyint(1) NOT NULL DEFAULT 0,
  `ip` varchar(45) NOT NULL,
  `rolled_at` datetime DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `tirada_nombre` (`roll_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_discipline_powers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `disc` varchar(100) NOT NULL,
  `level` int(2) NOT NULL,
  `description` longtext NOT NULL,
  `system_name` longtext NOT NULL,
  `attribute` varchar(100) NOT NULL,
  `skill` varchar(100) NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_discipline_powers_biblio` (`bibliography_id`),
  CONSTRAINT `fk_fact_discipline_powers_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_docs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `section_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `content` longtext NOT NULL,
  `source` longtext NOT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_docs_biblio` (`bibliography_id`),
  CONSTRAINT `fk_fact_docs_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_external_links` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `url` varchar(700) NOT NULL,
  `kind` varchar(100) NOT NULL DEFAULT '',
  `source_label` varchar(140) NOT NULL DEFAULT '',
  `description` longtext DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fact_external_links_pretty_id` (`pretty_id`),
  KEY `idx_fact_external_links_active_title` (`is_active`,`title`),
  KEY `idx_fact_external_links_kind` (`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_gifts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `image_url` varchar(190) DEFAULT NULL,
  `kind` varchar(50) NOT NULL,
  `gift_group` varchar(55) NOT NULL,
  `rank` varchar(25) NOT NULL,
  `attribute_name` varchar(50) NOT NULL,
  `ability_name` varchar(50) NOT NULL,
  `description` longtext NOT NULL,
  `mechanics_text` longtext NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_gifts_biblio` (`bibliography_id`),
  KEY `idx_fact_gifts_system_id` (`system_id`),
  FULLTEXT KEY `nombre` (`name`,`description`,`mechanics_text`),
  CONSTRAINT `fk_fact_gifts_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_fact_gifts_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_help_pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(160) NOT NULL,
  `nav_label` varchar(80) NOT NULL DEFAULT 'Guía',
  `title` varchar(255) NOT NULL,
  `summary` varchar(500) NOT NULL DEFAULT '',
  `lead` text NOT NULL,
  `meta_description` varchar(255) NOT NULL DEFAULT '',
  `content_html` longtext NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fact_help_pages_slug` (`slug`),
  KEY `idx_fact_help_pages_public` (`is_published`,`sort_order`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `item_type_id` int(10) unsigned NOT NULL,
  `level` int(2) NOT NULL,
  `gnosis` int(2) NOT NULL,
  `skill_name` varchar(50) NOT NULL,
  `damage_type` varchar(12) NOT NULL,
  `metal` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 plata, 2 oro, 3 oro y plata',
  `rating` tinyint(1) NOT NULL,
  `bonus` int(2) NOT NULL,
  `strength_req` int(2) NOT NULL,
  `dexterity_req` int(2) NOT NULL,
  `image_url` varchar(600) NOT NULL,
  `description` longtext DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_items_biblio` (`bibliography_id`),
  FULLTEXT KEY `nombre` (`name`,`description`),
  CONSTRAINT `fk_fact_items_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_map_areas` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `map_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `color_hex` char(7) DEFAULT '#3388ff',
  `geometry` longtext NOT NULL CHECK (json_valid(`geometry`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_area_map` (`map_id`),
  KEY `fk_area_cat` (`category_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_map_pois` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `map_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned NOT NULL,
  `description` text DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `latitude` decimal(9,6) NOT NULL,
  `longitude` decimal(9,6) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `fk_pois_map` (`map_id`),
  KEY `fk_pois_cat` (`category_id`),
  FULLTEXT KEY `ft_pois` (`name`,`description`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_misc_systems` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `kind` varchar(100) NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `energy_resources_configured` tinyint(1) NOT NULL DEFAULT 0,
  `description` longtext NOT NULL,
  `extra_info` longtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_misc_systems_system_id` (`system_id`),
  CONSTRAINT `fk_fact_misc_systems_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_party_members` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `party_id` int(10) unsigned NOT NULL,
  `base_char_id` int(10) unsigned NOT NULL,
  `alias` varchar(255) DEFAULT NULL,
  `m_hp` int(11) NOT NULL,
  `m_rage` int(11) DEFAULT 0,
  `m_gnosis` int(11) DEFAULT 0,
  `m_glamour` int(11) DEFAULT 0,
  `m_mana` int(11) DEFAULT 0,
  `m_blood` int(11) DEFAULT 0,
  `m_wp` int(11) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_fpm_party` (`party_id`),
  KEY `fk_fpm_base_char` (`base_char_id`),
  CONSTRAINT `fk_fpm_base_char` FOREIGN KEY (`base_char_id`) REFERENCES `fact_characters` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_fpm_party` FOREIGN KEY (`party_id`) REFERENCES `dim_parties` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_party_members_changes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `party_member_id` int(10) unsigned NOT NULL,
  `resource` enum('hp','rage','gnosis','blood','glamour','mana','wp') NOT NULL,
  `value` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_fpmc_party_member` (`party_member_id`),
  CONSTRAINT `fk_fpmc_party_member` FOREIGN KEY (`party_member_id`) REFERENCES `fact_party_members` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_player_api_credentials` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `player_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `token_prefix` char(16) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `status` enum('active','revoked') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `revoked_by` varchar(190) DEFAULT NULL,
  `revocation_reason` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_player_api_credentials_prefix` (`token_prefix`),
  KEY `ix_player_api_credentials_player_status` (`player_id`,`status`),
  KEY `ix_player_api_credentials_expiry` (`status`,`expires_at`),
  CONSTRAINT `fk_player_api_credentials_player` FOREIGN KEY (`player_id`) REFERENCES `dim_players` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_power_rolls` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `power_type` enum('gift','rite','maneuver') NOT NULL,
  `power_id` int(10) unsigned NOT NULL,
  `roll_order` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `label` varchar(150) NOT NULL,
  `pool_text` varchar(160) NOT NULL,
  `attribute_trait_id` int(10) unsigned DEFAULT NULL,
  `skill_trait_id` int(10) unsigned DEFAULT NULL,
  `difficulty_mode` enum('fixed','variable','narrator','special') NOT NULL DEFAULT 'narrator',
  `fixed_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `min_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `max_difficulty` tinyint(3) unsigned DEFAULT NULL,
  `rules_note` text DEFAULT NULL,
  `source_excerpt` text DEFAULT NULL,
  `status` enum('detected','verified','manual','not_a_roll') NOT NULL DEFAULT 'detected',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_power_roll` (`power_type`,`power_id`,`roll_order`),
  KEY `idx_power_roll_source` (`power_type`,`power_id`),
  KEY `idx_power_roll_status` (`status`),
  KEY `idx_power_roll_attribute` (`attribute_trait_id`),
  KEY `idx_power_roll_skill` (`skill_trait_id`),
  CONSTRAINT `fk_power_roll_attribute` FOREIGN KEY (`attribute_trait_id`) REFERENCES `dim_traits` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_power_roll_skill` FOREIGN KEY (`skill_trait_id`) REFERENCES `dim_traits` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_pretty_id_aliases` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `table_name` varchar(120) NOT NULL,
  `entity_id` int(10) unsigned NOT NULL,
  `old_pretty_id` varchar(190) NOT NULL,
  `new_pretty_id` varchar(190) NOT NULL,
  `source` varchar(50) NOT NULL DEFAULT 'schema_sanitizer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pretty_alias_lookup` (`table_name`,`old_pretty_id`),
  KEY `idx_pretty_alias_entity` (`table_name`,`entity_id`),
  KEY `idx_pretty_alias_new` (`table_name`,`new_pretty_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_rites` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `image_url` varchar(190) DEFAULT NULL,
  `kind` varchar(100) NOT NULL,
  `level` int(100) NOT NULL,
  `race` varchar(100) NOT NULL,
  `description` longtext NOT NULL,
  `system_text` longtext NOT NULL,
  `system_name` varchar(100) NOT NULL,
  `system_id` int(10) unsigned DEFAULT NULL,
  `bibliography_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fact_rites_biblio` (`bibliography_id`),
  KEY `idx_fact_rites_system_id` (`system_id`),
  CONSTRAINT `fk_fact_rites_biblio` FOREIGN KEY (`bibliography_id`) REFERENCES `dim_bibliographies` (`id`),
  CONSTRAINT `fk_fact_rites_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_spoiler_entity_publication` (
  `entity_kind` varchar(40) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`entity_kind`,`entity_id`),
  CONSTRAINT `chk_spoiler_entity_publication` CHECK (`is_published` in (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_spoiler_entity_publication_history` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `entity_kind` varchar(40) NOT NULL,
  `entity_id` bigint(20) unsigned NOT NULL,
  `action` enum('hide','publish') NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_entity` (`entity_kind`,`entity_id`,`changed_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_spoiler_layers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `entity_kind` varchar(32) NOT NULL DEFAULT 'character',
  `entity_id` int(10) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `content_text` text NOT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_spoiler_layer_character` (`entity_id`),
  KEY `idx_spoiler_layer_public_lookup` (`entity_kind`,`entity_id`,`is_published`,`id`),
  CONSTRAINT `chk_spoiler_layer_entity_kind` CHECK (`entity_kind` in ('character','map','map_poi','map_area','map_category','timeline_event','document','chapter','season','chronicle','item','organization','group','soundtrack','system','resource','breed','auspice','tribe','gift','rite','totem','discipline','trait','merit_flaw','action','maneuver','condition','archetype','form','system_detail','reality'))
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_spoiler_layer_publication_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `layer_id` int(10) unsigned NOT NULL,
  `subject_type` varchar(16) DEFAULT NULL,
  `subject_id` int(10) unsigned DEFAULT NULL,
  `event` varchar(32) NOT NULL,
  `actor` varchar(190) NOT NULL DEFAULT 'admin',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_spoiler_history_layer_time` (`layer_id`,`created_at`,`id`),
  KEY `idx_hg_slh_subject` (`layer_id`,`subject_type`,`subject_id`),
  CONSTRAINT `fk_spoiler_history_layer` FOREIGN KEY (`layer_id`) REFERENCES `fact_spoiler_layers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_spoiler_history_event` CHECK (`event` in ('publish','unpublish','edit_unpublish'))
) ENGINE=InnoDB AUTO_INCREMENT=178 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_spoiler_layer_texts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `layer_id` int(10) unsigned NOT NULL,
  `field_key` varchar(64) NOT NULL,
  `field_label` varchar(190) NOT NULL,
  `content_text` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_published` tinyint(1) NOT NULL DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_spoiler_layer_text_key` (`layer_id`,`field_key`),
  KEY `idx_spoiler_layer_text_order` (`layer_id`,`sort_order`,`id`),
  KEY `idx_hg_slt_visibility` (`layer_id`,`is_published`,`sort_order`,`id`),
  CONSTRAINT `fk_spoiler_layer_text_layer` FOREIGN KEY (`layer_id`) REFERENCES `fact_spoiler_layers` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_timeline_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `pretty_id` varchar(190) DEFAULT NULL,
  `event_date` date NOT NULL,
  `date_precision` enum('day','month','year','approx','unknown') NOT NULL DEFAULT 'day',
  `date_note` varchar(120) DEFAULT NULL,
  `sort_date` date DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_type_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `location` varchar(255) DEFAULT NULL,
  `source` varchar(255) DEFAULT NULL,
  `timeline` varchar(100) DEFAULT NULL COMMENT 'LEGACY: reemplazar por bridge eventos-cronicas',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pretty_id` (`pretty_id`),
  KEY `idx_fte_event_date` (`event_date`),
  KEY `idx_fte_sort_date` (`sort_date`),
  KEY `idx_fte_kind_sort` (`sort_date`),
  KEY `idx_fte_event_type` (`event_type_id`),
  KEY `idx_fte_event_type_sort` (`event_type_id`,`sort_date`),
  KEY `idx_fte_active_sort` (`is_active`,`sort_date`),
  CONSTRAINT `fk_fte_event_type` FOREIGN KEY (`event_type_id`) REFERENCES `dim_timeline_events_types` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_tools_topic_viewer` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `topic_name` varchar(180) NOT NULL,
  `topic_id` int(10) unsigned NOT NULL,
  `topic_url` varchar(255) DEFAULT NULL,
  `topic_description` varchar(500) DEFAULT NULL,
  `chapter_id` int(10) unsigned DEFAULT NULL,
  `link_scope_type` enum('character','group','organization') DEFAULT NULL,
  `link_scope_id` int(10) unsigned DEFAULT NULL,
  `sort_order` int(10) unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_fact_tools_topic_viewer_topic_id` (`topic_id`),
  KEY `idx_fact_tools_topic_viewer_active_sort` (`is_active`,`sort_order`,`topic_name`),
  KEY `idx_fact_tools_topic_viewer_updated` (`updated_at`),
  KEY `idx_fact_tools_topic_viewer_chapter` (`chapter_id`),
  KEY `idx_fact_tools_topic_viewer_scope` (`link_scope_type`,`link_scope_id`),
  CONSTRAINT `fk_fttv_chapter` FOREIGN KEY (`chapter_id`) REFERENCES `dim_chapters` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fact_trait_sets` (
  `system_id` int(10) unsigned NOT NULL,
  `trait_id` int(10) unsigned NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`system_id`,`trait_id`),
  KEY `idx_fts_trait` (`trait_id`),
  CONSTRAINT `fk_fact_trait_sets_system` FOREIGN KEY (`system_id`) REFERENCES `dim_systems` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;


