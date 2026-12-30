<?php
/** Router for the disposable loopback HTTP fixture; never a deployed entry point. */
if (PHP_SAPI !== 'cli-server' || getenv('HG_SPOILER_TEST_ENV') !== 'staging'
    || !preg_match('/^hg_staging_spoiler_[a-z0-9_]{1,30}$/D', (string)getenv('HG_SPOILER_TEST_DB_NAME'))
    || !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)) {
    http_response_code(404); exit;
}
$dbName = (string)getenv('HG_SPOILER_TEST_DB_NAME');
$link = new mysqli(getenv('HG_SPOILER_TEST_DB_HOST') ?: '127.0.0.1',
    getenv('HG_SPOILER_TEST_DB_USER') ?: 'root',
    getenv('HG_SPOILER_TEST_DB_PASSWORD') === false ? 'root' : getenv('HG_SPOILER_TEST_DB_PASSWORD'),
    $dbName, (int)(getenv('HG_SPOILER_TEST_DB_PORT') ?: 3306));
$link->set_charset('utf8mb4');
foreach (['MYSQL_HOST'=>getenv('HG_SPOILER_TEST_DB_HOST') ?: '127.0.0.1',
          'MYSQL_USER'=>getenv('HG_SPOILER_TEST_DB_USER') ?: 'root',
          'MYSQL_PWD'=>getenv('HG_SPOILER_TEST_DB_PASSWORD') ?: '', 'MYSQL_BDD'=>$dbName] as $key=>$value) define($key,$value);
// Route through the real front controller, not through individual controllers.
require dirname(__DIR__,3) . '/index.php';
