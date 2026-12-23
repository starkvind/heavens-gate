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
$dbName = getenv('HG_SPOILER_TEST_DB_NAME') ?: 'hg_spoiler_test';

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

$query($server, "DROP DATABASE IF EXISTS `{$dbName}`");
$query($server, "CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$server->select_db($dbName);

$query($server, <<<'SQL'
CREATE TABLE fact_characters (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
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
    PRIMARY KEY (id),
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
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_test_layer_text_key (layer_id, field_key),
    KEY idx_test_layer_text_order (layer_id, sort_order, id),
    CONSTRAINT fk_test_layer_text_layer FOREIGN KEY (layer_id) REFERENCES fact_spoiler_layers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
$query($server, <<<'SQL'
CREATE TABLE fact_spoiler_layer_publication_history (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    layer_id INT UNSIGNED NOT NULL,
    event VARCHAR(32) NOT NULL,
    actor VARCHAR(190) NOT NULL DEFAULT 'admin',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_test_history_layer FOREIGN KEY (layer_id) REFERENCES fact_spoiler_layers(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);

$query($server, "INSERT INTO fact_characters (id, name) VALUES (110, 'Origen'), (434, 'Alternativo')");
$query($server, "INSERT INTO fact_spoiler_layers (id, entity_id, title, content_text, is_published) VALUES (1, 110, 'Original', 'Texto original', 1)");
require_once __DIR__ . '/../../app/domains/spoilers/admin.php';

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
$assert($scalar($server, "SELECT event FROM fact_spoiler_layer_publication_history ORDER BY id DESC LIMIT 1") === 'edit_unpublish', 'missing edit_unpublish history');
$assert($scalar($server, "SELECT COUNT(*) FROM fact_content_updates WHERE entity_type = 'character' AND entity_id IN (110, 434)") === '2', 'cache invalidation did not cover both characters');

// Named text blocks are saved atomically and remain hidden until publication.
$result = hg_spoilers_admin_save_layer($server, 1, 110, 'Con campos', '', [
    ['field_key' => 'resumen', 'field_label' => 'Resumen', 'content_text' => 'Texto de resumen', 'sort_order' => 0],
    ['field_key' => 'consecuencias', 'field_label' => 'Consecuencias', 'content_text' => 'Texto de consecuencias', 'sort_order' => 1],
]);
$assert(!empty($result['ok']), 'named text fields could not be saved');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1') === '2', 'named text fields were not persisted');
require_once __DIR__ . '/../../app/domains/spoilers/queries.php';
$assert(count(hg_spoilers_public_layers($server, 'character', 110)) === 0, 'unpublished layer leaked through the public read model');
$result = hg_spoilers_admin_publish($server, 1, true);
$assert(!empty($result['ok']), 'layer with named text fields could not be published');
$publicLayers = hg_spoilers_public_layers($server, 'character', 110);
$assert(count($publicLayers) === 1 && count($publicLayers[0]['text_fields'] ?? []) === 2, 'published named fields were not exposed by the public read model');

// Deleting a layer is atomic and removes all dependent editorial data.
$query($server, <<<'SQL'
CREATE TRIGGER fail_spoiler_layer_delete BEFORE DELETE ON fact_spoiler_layers
FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced delete failure'
SQL);
$result = hg_spoilers_admin_delete_layer($server, 1);
$assert(empty($result['ok']), 'delete_layer must fail when the final delete fails');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layers WHERE id = 1') === '1', 'failed delete_layer removed the layer');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1') === '2', 'failed delete_layer removed text fields');
$assert($scalar($server, 'SELECT COUNT(*) FROM bridge_spoiler_character_relations WHERE layer_id = 1') === '1', 'failed delete_layer removed relations');
$query($server, 'DROP TRIGGER fail_spoiler_layer_delete');
$result = hg_spoilers_admin_delete_layer($server, 1);
$assert(!empty($result['ok']), 'delete_layer failed');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layers WHERE id = 1') === '0', 'delete_layer left the layer behind');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_texts WHERE layer_id = 1') === '0', 'delete_layer left text fields behind');
$assert($scalar($server, 'SELECT COUNT(*) FROM bridge_spoiler_character_relations WHERE layer_id = 1') === '0', 'delete_layer left relations behind');
$assert($scalar($server, 'SELECT COUNT(*) FROM fact_spoiler_layer_publication_history WHERE layer_id = 1') === '0', 'delete_layer left history behind');

$server->close();
$locker->close();
$worker->close();
fwrite(STDOUT, "PASS: spoiler atomicity functional regressions\n");
