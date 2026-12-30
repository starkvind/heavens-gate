<?php
/**
 * Functional MariaDB regressions for spoiler editorial atomicity.
 * This test owns an isolated database supplied by the workflow service.
 */

mysqli_report(MYSQLI_REPORT_OFF);

$host = getenv('HG_SPOILER_TEST_DB_HOST') ?: '127.0.0.1';
$port = (int)(getenv('HG_SPOILER_TEST_DB_PORT') ?: 3306);
$user = getenv('HG_SPOILER_TEST_DB_USER') ?: 'root';
$pass = getenv('HG_SPOILER_TEST_DB_PASSWORD') ?: 'root';
$dbName = getenv('HG_SPOILER_TEST_DB_NAME') ?: 'hg_staging_spoiler_atomicity';
if (getenv('HG_SPOILER_TEST_ENV') !== 'staging' || !preg_match('/^hg_staging_spoiler_[a-z0-9_]{1,30}$/D', $dbName)) {
    fwrite(STDERR, "Explicit isolated staging database required\n"); exit(2);
}

$server = new mysqli($host, $user, $pass, '', $port);
if ($server->connect_errno) {
    fwrite(STDERR, "MariaDB connection failed: {$server->connect_error}\n");
    exit(1);
}

$fail = static function (string $message): void {
    fwrite(STDERR, "FAIL: {$message}\n");
    exit(1);
};
$query = static function (mysqli $link, string $sql) use ($fail): void {
    if (!$link->query($sql)) $fail($link->error . " in {$sql}");
};
$assert = static function (bool $condition, string $message) use ($fail): void {
    if (!$condition) $fail($message);
};
$scalar = static function (mysqli $link, string $sql) use ($fail): string {
    $result = $link->query($sql);
    if (!$result) $fail($link->error . " in {$sql}");
    $row = $result->fetch_row();
    $result->free();
    return (string)($row[0] ?? '');
};

$query($server, "CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
// Only clean the database this process successfully created. Never reset an
// existing staging database or leave fixtures behind after an assertion exits.
register_shutdown_function(static function () use (&$server, &$locker, &$worker, $host, $port, $user, $pass, $dbName): void {
    foreach ([$locker ?? null, $worker ?? null, $server] as $connection) {
        if ($connection instanceof mysqli) { try { $connection->close(); } catch (Throwable $ignored) {} }
    }
    $cleanup = new mysqli($host, $user, $pass, '', $port);
    if (!$cleanup->query("DROP DATABASE `$dbName`")) fwrite(STDERR, "Fixture cleanup failed\n");
    $cleanup->close();
});
$server->select_db($dbName);
$server->set_charset('utf8mb4');

// The global publication gate is part of the migrated schema, including for
// legacy published layers without an explicit editorial decision.
$query($server, <<<'SQL'
CREATE TABLE fact_spoiler_entity_publication (
    entity_kind VARCHAR(40) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (entity_kind, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);


$query($server, <<<'SQL'
CREATE TABLE fact_characters (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(190) NOT NULL,
    alias VARCHAR(190) NOT NULL DEFAULT '',
    image_url VARCHAR(255) NOT NULL DEFAULT '',
    gender VARCHAR(32) NOT NULL DEFAULT '',
    kind VARCHAR(16) NOT NULL DEFAULT 'pnj',
    reality_id INT UNSIGNED NULL DEFAULT NULL,
    chronicle_id INT UNSIGNED NULL DEFAULT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE dim_realities (
    id INT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE dim_chronicles (
    id INT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE fact_content_updates (
    entity_type VARCHAR(32) NOT NULL,
    entity_id INT UNSIGNED NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (entity_type, entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE bridge_characters_relations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    source_id INT UNSIGNED NOT NULL,
    target_id INT UNSIGNED NOT NULL,
    relation_type VARCHAR(100) NOT NULL,
    tag VARCHAR(100) NOT NULL DEFAULT '',
    importance INT NOT NULL DEFAULT 0,
    description TEXT NOT NULL,
    arrows ENUM('', 'to', 'from', 'to,from') NOT NULL DEFAULT '',
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE fact_spoiler_layers (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    entity_kind VARCHAR(32) NOT NULL DEFAULT 'character',
    entity_id INT UNSIGNED NOT NULL,
    title VARCHAR(190) NOT NULL,
    content_text TEXT NOT NULL,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_test_layer_character FOREIGN KEY (entity_id) REFERENCES fact_characters(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE bridge_spoiler_character_relations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    layer_id INT UNSIGNED NOT NULL,
    source_id INT UNSIGNED NOT NULL,
    target_id INT UNSIGNED NOT NULL,
    relation_type VARCHAR(100) NOT NULL,
    tag VARCHAR(100) NOT NULL DEFAULT '',
    importance INT NOT NULL DEFAULT 0,
    description TEXT NOT NULL,
    arrows ENUM('', 'to', 'from', 'to,from') NOT NULL DEFAULT '',
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_test_relation_visibility (layer_id, is_published),
    CONSTRAINT fk_test_relation_layer FOREIGN KEY (layer_id) REFERENCES fact_spoiler_layers(id),
    CONSTRAINT fk_test_relation_source FOREIGN KEY (source_id) REFERENCES fact_characters(id),
    CONSTRAINT fk_test_relation_target FOREIGN KEY (target_id) REFERENCES fact_characters(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE fact_spoiler_layer_texts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    layer_id INT UNSIGNED NOT NULL,
    field_key VARCHAR(64) NOT NULL,
    field_label VARCHAR(190) NOT NULL,
    content_text TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_published TINYINT(1) NOT NULL DEFAULT 0,
    published_at DATETIME NULL DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_test_layer_text_key (layer_id, field_key),
    KEY idx_test_layer_text_order (layer_id, sort_order, id),
    KEY idx_test_layer_text_visibility (layer_id, is_published, sort_order, id),
    CONSTRAINT fk_test_layer_text_layer FOREIGN KEY (layer_id) REFERENCES fact_spoiler_layers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE fact_spoiler_layer_publication_history (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    layer_id INT UNSIGNED NOT NULL,
    subject_type VARCHAR(16) NULL DEFAULT NULL,
    subject_id INT UNSIGNED NULL DEFAULT NULL,
    event VARCHAR(32) NOT NULL,
    actor VARCHAR(190) NOT NULL DEFAULT 'admin',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_test_history_subject (layer_id, subject_type, subject_id),
    CONSTRAINT fk_test_history_layer FOREIGN KEY (layer_id) REFERENCES fact_spoiler_layers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$query($server, "CREATE TABLE fact_spoiler_entity_publication_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, entity_kind VARCHAR(40) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL, action ENUM('hide','publish') NOT NULL,
    actor VARCHAR(190) NOT NULL DEFAULT 'admin', changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$query($server, "CREATE VIEW public_fact_characters AS SELECT c.* FROM fact_characters c
    WHERE NOT EXISTS (SELECT 1 FROM fact_spoiler_entity_publication p WHERE p.entity_kind='character' AND p.entity_id=c.id AND p.is_published=0)");
$query($server, "CREATE VIEW public_bridge_characters_relations AS SELECT r.* FROM bridge_characters_relations r
    JOIN public_fact_characters s ON s.id=r.source_id JOIN public_fact_characters t ON t.id=r.target_id");

$query($server, "INSERT INTO dim_realities (id, name) VALUES (1, 'Mundo Alfa'), (2, 'Mundo Beta')");
$query($server, "INSERT INTO dim_chronicles (id, name) VALUES (1, 'Cronica Uno'), (2, 'Cronica Principal')");
$query($server, "INSERT INTO fact_characters (id, name, alias, kind, reality_id, chronicle_id) VALUES (110, 'Origen', 'Orig', 'pj', 1, 2), (434, 'Alternativo', '', 'pnj', 2, 1), (435, 'Legado', '', 'pnj', NULL, NULL)");
$query($server, "INSERT INTO bridge_characters_relations (source_id, target_id, relation_type, tag, importance, description, arrows) VALUES (110, 435, 'legado', '', 3, 'Relacion publica existente', 'to')");
$query($server, "INSERT INTO fact_spoiler_layers (id, entity_id, title, content_text, is_published, published_at) VALUES (1, 110, 'Original', 'Texto original', 1, CURRENT_TIMESTAMP)");
$query($server, "INSERT INTO fact_spoiler_layer_texts (id, layer_id, field_key, field_label, content_text, sort_order, is_published, published_at) VALUES (1, 1, 'existente', 'Existente', 'Campo existente', 0, 1, CURRENT_TIMESTAMP)");
require_once __DIR__ . '/../../app/domains/spoilers/admin.php';
require_once __DIR__ . '/../../app/domains/spoilers/queries.php';
require_once __DIR__ . '/../../app/domains/characters/detail_queries.php';
require_once __DIR__ . '/../../app/domains/relationships/queries.php';
require_once __DIR__ . '/../../app/http/request_context.php';

$assert(hg_spoilers_admin_schema_ready($server) === true, 'schema probe must accept the migrated schema');
$adminCharacters = hg_spoilers_admin_characters($server);
$adminCharactersById = [];
foreach ($adminCharacters as $adminCharacter) $adminCharactersById[(int)$adminCharacter['id']] = $adminCharacter;
$origenLabel = isset($adminCharactersById[110]) ? hg_spoilers_admin_character_label($adminCharactersById[110]) : '';
$alternativoLabel = isset($adminCharactersById[434]) ? hg_spoilers_admin_character_label($adminCharactersById[434]) : '';
$assert(strpos($origenLabel, 'PJ') !== false && strpos($origenLabel, 'Realidad: Mundo Alfa') !== false && strpos($origenLabel, 'Crónica: Cronica Principal') !== false, 'PJ character label must include reality and chronicle names');
$assert(strpos($alternativoLabel, 'Realidad: Mundo Beta') !== false && strpos($alternativoLabel, 'Crónica: Cronica Uno') !== false, 'character label must include reality and chronicle names');
$assert(isset($adminCharactersById[110]) && hg_spoilers_admin_character_short_label($adminCharactersById[110]) === 'Origen (Orig) (#110)', 'short character label must remain compact for tables');
$assert(isset($adminCharactersById[110]) && hg_spoilers_admin_character_meta_label($adminCharactersById[110]) === 'PJ · Realidad: Mundo Alfa · Crónica: Cronica Principal', 'character meta label must group kind, reality and chronicle');
$initialPublicLayers = hg_spoilers_public_layers($server, 'character', 110);
$assert(
    count($initialPublicLayers) === 1
        && (string)($initialPublicLayers[0]['content_text'] ?? '') === 'Texto original'
        && count($initialPublicLayers[0]['text_fields'] ?? []) === 1
        && (string)($initialPublicLayers[0]['text_fields'][0]['field_key'] ?? '') === 'existente',
    'existing published layer and field lost their visibility'
);
$initialDetailRelations = hg_characters_fetch_relations($server, 110, '');
$assert(count(array_filter($initialDetailRelations, static fn(array $row): bool => (string)($row['relation_type'] ?? '') === 'legado')) === 1, 'legacy public relation disappeared');

// A history failure must roll back both the relation and the withdrawal.
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_history BEFORE INSERT ON fact_spoiler_layer_publication_history
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced history failure'
SQL);
$result = hg_spoilers_admin_add_relation($server, 1, 434, 'ally', '', 1, 'test', 'to');
$assert(empty($result['ok']), 'add_relation must fail when edit_unpublish cannot be recorded');
$assert($scalar($server, 'SELECT COUNT(*) FROM bridge_spoiler_character_relations') === '0', 'failed add_relation left a relation behind');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layers WHERE id = 1') === '1', 'failed add_relation withdrew a published layer');
$query($server, 'DROP TRIGGER fail_spoiler_history');

// A failed edit_unpublish must leave the published text untouched.
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_history BEFORE INSERT ON fact_spoiler_layer_publication_history
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced history failure'
SQL);
$result = hg_spoilers_admin_save_layer($server, 1, 110, 'Nuevo', 'Texto nuevo');
$assert(empty($result['ok']), 'save_layer must fail when edit_unpublish cannot be recorded');
$assert($scalar($server, 'SELECT title FROM fact_spoiler_layers WHERE id = 1') === 'Original', 'failed save_layer changed the title');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layers WHERE id = 1') === '1', 'failed save_layer unpublished the layer');
$query($server, 'DROP TRIGGER fail_spoiler_history');

// A history failure during publication must not expose the layer.
$query($server, 'UPDATE fact_spoiler_layers SET is_published = 0, published_at = NULL WHERE id = 1');
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_history BEFORE INSERT ON fact_spoiler_layer_publication_history
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced history failure'
SQL);
$result = hg_spoilers_admin_publish($server, 1, true);
$assert(empty($result['ok']), 'publish must fail when its history insert fails');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layers WHERE id = 1') === '0', 'failed publish exposed the layer');
$query($server, 'DROP TRIGGER fail_spoiler_history');

// A locked row must serialize publication with concurrent editorial changes.
$locker = new mysqli($host, $user, $pass, $dbName, $port);
$worker = new mysqli($host, $user, $pass, $dbName, $port);
$assert(!$locker->connect_errno && !$worker->connect_errno, 'could not open concurrency connections');
$query($locker, 'START TRANSACTION');
$query($locker, 'SELECT id FROM fact_spoiler_layers WHERE id = 1 FOR UPDATE');
$query($worker, 'SET SESSION innodb_lock_wait_timeout = 1');
$result = hg_spoilers_admin_publish($worker, 1, true);
$assert(empty($result['ok']), 'publish ignored a concurrent editorial lock');
$locker->rollback();
$worker->rollback();

// Successful operations commit before cache invalidation and update all endpoints.
$query($server, "UPDATE fact_spoiler_layers SET is_published = 1, published_at = CURRENT_TIMESTAMP WHERE id = 1");
$result = hg_spoilers_admin_add_relation($server, 1, 434, 'ally', '', 1, 'test', 'to');
$assert(!empty($result['ok']), 'successful add_relation failed');
$assert($scalar($server, 'SELECT COUNT(*) FROM bridge_spoiler_character_relations') === '1', 'successful add_relation was not committed');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layers WHERE id = 1') === '0', 'successful add_relation did not retire the layer');
$assert($scalar($server, 'SELECT is_published FROM bridge_spoiler_character_relations LIMIT 1') === '0', 'new relation must be born hidden');
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'edit_unpublish', 'missing edit_unpublish history');
$assert($scalar($server, "SELECT COUNT(*) FROM fact_content_updates WHERE entity_type = 'character' AND entity_id IN (110, 434)") === '2', 'cache invalidation did not cover both characters');
$relationId = (int)$scalar($server, 'SELECT id FROM bridge_spoiler_character_relations WHERE layer_id = 1 LIMIT 1');
$assert($relationId > 0, 'could not resolve relation identifier');
$assert(count(hg_spoilers_public_character_relations($server, 110, '')) === 0, 'retired layer relation leaked through the profile read model');
$assert(count(hg_spoilers_public_graph_relations($server)) === 0, 'retired layer relation leaked through the graph read model');

// Named text blocks arrive from repeated POST fields, are saved atomically and start hidden.
$postedRequest = hg_request_context_from_query([], [
    'p' => 'talim',
    'text_field_key' => ['resumen', 'consecuencias'],
    'text_field_label' => ['Resumen', 'Consecuencias'],
    'text_field_content' => ['Texto de resumen', 'Texto de consecuencias'],
]);
$postedKeys = $postedRequest['body']['text_field_key'] ?? null;
$postedLabels = $postedRequest['body']['text_field_label'] ?? null;
$postedTexts = $postedRequest['body']['text_field_content'] ?? null;
$assert(is_array($postedKeys) && count($postedKeys) === 2 && ($postedKeys[1] ?? '') === 'consecuencias', 'repeated POST text field keys were not preserved');
$postedFields = [];
if (is_array($postedKeys) && is_array($postedLabels) && is_array($postedTexts)) {
    foreach ($postedKeys as $index => $key) {
        $postedFields[] = [
            'field_key' => $key,
            'field_label' => $postedLabels[$index] ?? '',
            'content_text' => $postedTexts[$index] ?? '',
            'sort_order' => $index,
        ];
    }
}
$assert(count($postedFields) === 2, 'repeated POST text fields could not be assembled');
$result = hg_spoilers_admin_save_layer($server, 1, 110, 'Con campos', '', $postedFields);
$assert(!empty($result['ok']), 'named text fields could not be saved');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1') === '2', 'named text fields were not persisted');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1 AND is_published = 1') === '0', 'new text fields must be born hidden');
$assert(count(hg_spoilers_public_layers($server, 'character', 110)) === 0, 'unpublished layer leaked through the public read model');
$fieldIds = [];
$fieldRows = $server->query('SELECT id FROM fact_spoiler_layer_texts WHERE layer_id = 1 ORDER BY sort_order, id');
if ($fieldRows) while ($fieldRow = $fieldRows->fetch_assoc()) $fieldIds[] = (int)$fieldRow['id'];
$assert(count($fieldIds) === 2, 'could not resolve saved text field identifiers');
$fieldIdOne = $fieldIds[0];
$fieldIdTwo = $fieldIds[1];

// Public reads stay filtered even when a client sends an admin query hint.
$_GET['admin'] = '1';
$_REQUEST['admin'] = '1';
$assert(hg_spoilers_public_layers($server, 'character', 110) === [], 'client admin query parameter leaked hidden content');
unset($_GET['admin'], $_REQUEST['admin']);

// A layer with no published element cannot be published.
$result = hg_spoilers_admin_publish($server, 1, true);
$assert(empty($result['ok']), 'a layer without published content must not be published');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layers WHERE id = 1') === '0', 'rejected publication changed the layer state');

// A failed per-field publication rolls back and never invalidates cache before commit.
$query($server, 'DELETE FROM fact_content_updates');
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_history BEFORE INSERT ON fact_spoiler_layer_publication_history
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced history failure'
SQL);
$result = hg_spoilers_admin_set_text_field_visibility($server, 1, $fieldIdOne, true);
$assert(empty($result['ok']), 'field publication must fail when its history insert fails');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layer_texts WHERE id = ' . $fieldIdOne) === '0', 'failed field publication exposed the field');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_content_updates') === '0', 'failed field publication invalidated public cache before commit');
$query($server, 'DROP TRIGGER fail_spoiler_history');

// Concurrent editorial locks serialize item publication.
$query($locker, 'START TRANSACTION');
$query($locker, 'SELECT id FROM fact_spoiler_layers WHERE id = 1 FOR UPDATE');
$query($worker, 'SET SESSION innodb_lock_wait_timeout = 1');
$result = hg_spoilers_admin_set_text_field_visibility($worker, 1, $fieldIdOne, true);
$assert(empty($result['ok']), 'field publication ignored a concurrent editorial lock');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layer_texts WHERE id = ' . $fieldIdOne) === '0', 'concurrent field publication changed the hidden field');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_content_updates') === '0', 'concurrent failed field publication touched cache');
$locker->rollback();
$worker->rollback();

// Publishing the layer still requires each element to be published explicitly.
$result = hg_spoilers_admin_publish($server, 1, true);
$assert(empty($result['ok']), 'hidden fields must not make a layer publishable');
$result = hg_spoilers_admin_set_text_field_visibility($server, 1, $fieldIdOne, true);
$assert(!empty($result['ok']), 'first field could not be published');
$assert($scalar($server, "SELECT COUNT(*) FROM fact_content_updates WHERE entity_type = 'character' AND entity_id = 110") === '1', 'field publication did not invalidate its owner cache');
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'publish', 'missing field publish history');
$assert($scalar($server, "SELECT subject_type FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'field', 'field history missing subject type');
$assert($scalar($server, "SELECT subject_id FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === (string)$fieldIdOne, 'field history missing subject id');
$result = hg_spoilers_admin_set_text_field_visibility($server, 1, $fieldIdTwo, true);
$assert(!empty($result['ok']), 'second field could not be published');
$assert(count(hg_spoilers_public_layers($server, 'character', 110)) === 0, 'published fields leaked while the layer was hidden');
$result = hg_spoilers_admin_publish($server, 1, true);
$assert(!empty($result['ok']), 'layer with published named fields could not be published');
$publicLayers = hg_spoilers_public_layers($server, 'character', 110);
$assert(count($publicLayers) === 1 && count($publicLayers[0]['text_fields'] ?? []) === 2, 'published named fields were not exposed by the public read model');
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'publish', 'missing layer publish history');
$assert($scalar($server, "SELECT subject_type FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'layer', 'layer history missing subject scope');

// A failed field withdrawal rolls back; a successful one hides only that field.
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_history BEFORE INSERT ON fact_spoiler_layer_publication_history
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced history failure'
SQL);
$result = hg_spoilers_admin_set_text_field_visibility($server, 1, $fieldIdOne, false);
$assert(empty($result['ok']), 'field withdrawal must fail when its history insert fails');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layer_texts WHERE id = ' . $fieldIdOne) === '1', 'failed field withdrawal hid the field');
$query($server, 'DROP TRIGGER fail_spoiler_history');
$result = hg_spoilers_admin_set_text_field_visibility($server, 1, $fieldIdOne, false);
$assert(!empty($result['ok']), 'field could not be hidden');
$publicLayers = hg_spoilers_public_layers($server, 'character', 110);
$assert(count($publicLayers) === 1 && count($publicLayers[0]['text_fields'] ?? []) === 1, 'hidden field leaked or published field disappeared');
$result = hg_spoilers_admin_set_text_field_visibility($server, 1, $fieldIdOne, true);
$assert(!empty($result['ok']), 'field could not be republished');

// The layer gate hides published elements when the layer itself is withdrawn.
$result = hg_spoilers_admin_publish($server, 1, false);
$assert(!empty($result['ok']), 'layer could not be withdrawn');
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'unpublish', 'missing layer unpublish history');
$assert(hg_spoilers_public_layers($server, 'character', 110) === [], 'layer withdrawal left published fields visible');

// Hidden relations never reach profile, API or map read models.
$assert($scalar($server, 'SELECT is_published FROM bridge_spoiler_character_relations WHERE id = ' . $relationId) === '0', 'new relation must be born hidden');
$assert(count(hg_spoilers_public_character_relations($server, 110, '')) === 0, 'hidden relation leaked through profile read model');
$assert(count(hg_spoilers_public_graph_relations($server)) === 0, 'hidden relation leaked through graph read model');
$detailRelations = hg_characters_fetch_relations($server, 110, '');
$assert(count(array_filter($detailRelations, static fn(array $row): bool => (string)($row['relation_type'] ?? '') === 'ally')) === 0, 'hidden relation leaked through character detail read model');
$mapRelations = hg_relationships_fetch_character_relations($server);
$assert(is_array($mapRelations) && count(array_filter($mapRelations, static fn(array $row): bool => (string)($row['relation_type'] ?? '') === 'ally')) === 0, 'hidden relation leaked through map read model');

// Publishing the relation while the layer is hidden still keeps it private.
$query($server, 'DELETE FROM fact_content_updates');
$result = hg_spoilers_admin_set_relation_visibility($server, 1, $relationId, true);
$assert(!empty($result['ok']), 'relation could not be published');
$assert($scalar($server, "SELECT COUNT(*) FROM fact_content_updates WHERE entity_type = 'character' AND entity_id IN (110, 434)") === '2', 'relation publication did not invalidate owner and target caches');
$assert(count(hg_spoilers_public_character_relations($server, 110, '')) === 0, 'published relation leaked while its layer was hidden');
$assert(count(hg_spoilers_public_graph_relations($server)) === 0, 'published relation leaked into the graph while its layer was hidden');
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'publish', 'missing relation publish history');
$assert($scalar($server, "SELECT subject_type FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'relation', 'relation history missing subject type');
$assert($scalar($server, "SELECT subject_id FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === (string)$relationId, 'relation history missing subject id');

// Layer publication makes only its published elements visible.
$result = hg_spoilers_admin_publish($server, 1, true);
$assert(!empty($result['ok']), 'layer with a published relation could not be published');
$publicRelations = hg_spoilers_public_character_relations($server, 110, '');
$assert(count($publicRelations) === 1 && (int)($publicRelations[0]['target_id'] ?? 0) === 434, 'published relation was not exposed by the profile read model');
$publicGraphRelations = hg_spoilers_public_graph_relations($server);
$assert(count($publicGraphRelations) === 1 && (int)($publicGraphRelations[0]['target_id'] ?? 0) === 434, 'published relation was not exposed by the graph read model');
$detailRelations = hg_characters_fetch_relations($server, 110, '');
$assert(count(array_filter($detailRelations, static fn(array $row): bool => (string)($row['relation_type'] ?? '') === 'ally')) === 1, 'published relation was not exposed by the character detail read model');
$mapRelations = hg_relationships_fetch_character_relations($server);
$assert(is_array($mapRelations) && count(array_filter($mapRelations, static fn(array $row): bool => (string)($row['relation_type'] ?? '') === 'ally')) === 1, 'published relation was not exposed by the map read model');

// Unpublishing a published relation hides it without touching other content.
$result = hg_spoilers_admin_set_relation_visibility($server, 1, $relationId, false);
$assert(!empty($result['ok']), 'relation could not be hidden');
$assert(count(hg_spoilers_public_character_relations($server, 110, '')) === 0, 'hidden relation remained in the profile read model');
$assert(count(hg_spoilers_public_graph_relations($server)) === 0, 'hidden relation remained in the graph read model');
$result = hg_spoilers_admin_set_relation_visibility($server, 1, $relationId, true);
$assert(!empty($result['ok']), 'relation could not be republished');

// Editing published content retires the layer and hides all newly saved fields.
$result = hg_spoilers_admin_save_layer($server, 1, 110, 'Editada', '', [
    ['field_key' => 'resumen', 'field_label' => 'Resumen', 'content_text' => 'Texto editado', 'sort_order' => 0],
    ['field_key' => 'consecuencias', 'field_label' => 'Consecuencias', 'content_text' => 'Texto editado 2', 'sort_order' => 1],
]);
$assert(!empty($result['ok']), 'published layer could not be edited');
$assert($scalar($server, 'SELECT is_published FROM fact_spoiler_layers WHERE id = 1') === '0', 'editing a published layer did not retire it');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1 AND is_published = 1') === '0', 'editing a published layer left partial fields visible');
$assert(hg_spoilers_public_layers($server, 'character', 110) === [], 'edited layer content remained publicly visible');
$assert(count(hg_spoilers_public_character_relations($server, 110, '')) === 0, 'edited layer relations remained publicly visible');
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'edit_unpublish', 'editing a published layer must record edit_unpublish');

// Admin surfaces still see both hidden and published editorial content.
$adminLayer = hg_spoilers_admin_get($server, 1);
$adminFields = hg_spoilers_admin_list_text_fields($server, 1);
$adminRelations = hg_spoilers_admin_list_relations($server, 1);
$assert(is_array($adminLayer) && (int)$adminLayer['is_published'] === 0, 'Admin must be able to load hidden layers');
$assert(count($adminFields) === 2 && array_key_exists('is_published', $adminFields[0] ?? []) && (int)$adminFields[0]['is_published'] === 0, 'Admin field listing must include hidden elements and their state');
$assert(count($adminRelations) === 1 && (int)($adminRelations[0]['is_published'] ?? 0) === 1, 'Admin relation listing must include hidden and published state');

// Deleting a layer is atomic and removes all dependent editorial data.
$query($server, 'DELETE FROM fact_content_updates');
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_layer_delete BEFORE DELETE ON fact_spoiler_layers
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced delete failure'
SQL);
$result = hg_spoilers_admin_delete_layer($server, 1);
$assert(empty($result['ok']), 'delete_layer must fail when the final delete fails');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layers WHERE id = 1') === '1', 'failed delete_layer removed the layer');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1') === '2', 'failed delete_layer removed text fields');
$assert($scalar($server, 'SELECT COUNT(*) FROM bridge_spoiler_character_relations WHERE layer_id = 1') === '1', 'failed delete_layer removed relations');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_content_updates') === '0', 'failed delete_layer invalidated public cache before commit');
$query($server, 'DROP TRIGGER fail_spoiler_layer_delete');
$result = hg_spoilers_admin_delete_layer($server, 1);
$assert(!empty($result['ok']), 'delete_layer failed');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layers WHERE id = 1') === '0', 'delete_layer left the layer behind');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1') === '0', 'delete_layer left text fields behind');
$assert($scalar($server, 'SELECT COUNT(*) FROM bridge_spoiler_character_relations WHERE layer_id = 1') === '0', 'delete_layer left relations behind');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_publication_history WHERE layer_id = 1') === '0', 'delete_layer left history behind');
$assert($scalar($server, "SELECT COUNT(*) FROM fact_content_updates WHERE entity_type = 'character' AND entity_id IN (110, 434)") === '2', 'successful delete_layer did not invalidate owner and target caches');

// A missing required column fails closed for public reads and Admin editor mutations.
$query($server, "INSERT INTO fact_spoiler_layers (id, entity_id, title, content_text, is_published, published_at) VALUES (2, 110, 'Respaldo', 'Texto respaldo', 1, CURRENT_TIMESTAMP)");
$query($server, "INSERT INTO bridge_spoiler_character_relations (layer_id, source_id, target_id, relation_type, tag, importance, description, arrows, is_published) VALUES (2, 110, 434, 'respaldo', '', 1, 'respaldo', 'to', 1)");
$assert(count(hg_spoilers_public_layers($server, 'character', 110)) === 1, 'published layer fixture for fail-closed check was not visible');
$assert(count(hg_spoilers_public_character_relations($server, 110, '')) === 1, 'published relation fixture for fail-closed check was not visible');
$query($server, 'RENAME TABLE fact_spoiler_entity_publication TO missing_publication');
$assert(hg_spoilers_public_layers($server, 'character', 110) === [], 'missing publication storage must fail closed');
$query($server, 'RENAME TABLE missing_publication TO fact_spoiler_entity_publication');
$query($server, 'ALTER TABLE fact_spoiler_layer_texts DROP COLUMN is_published');
$assert(hg_spoilers_admin_schema_ready($server) === false, 'Admin schema check must fail when a required column is missing');
$assert(hg_spoilers_public_layers($server, 'character', 110) === [], 'public layer read model must fail closed when a required column is missing');
$query($server, 'ALTER TABLE bridge_spoiler_character_relations DROP COLUMN is_published');
$assert(hg_spoilers_public_character_relations($server, 110, '') === [], 'public relation read model must fail closed when a required column is missing');
$assert(hg_spoilers_public_graph_relations($server) === [], 'public graph read model must fail closed when a required column is missing');

$server->close();
$locker->close();
$worker->close();
fwrite(STDOUT, "PASS: spoiler atomicity functional regressions\n");
