<?php

use App\Console\Commands\RestoreDatabase;

function invokePrivate(RestoreDatabase $cmd, string $method, array $args = []): mixed
{
    $r = new ReflectionClass($cmd);
    $m = $r->getMethod($method);
    $m->setAccessible(true);

    return $m->invoke($cmd, ...$args);
}

it('detects mysql dumps via heuristic', function () {
    $cmd = new RestoreDatabase;
    expect(invokePrivate($cmd, 'looksLikeMysqlDump', ['CREATE TABLE x (id INT) ENGINE=InnoDB;']))->toBeTrue()
        ->and(invokePrivate($cmd, 'looksLikeMysqlDump', ['INSERT INTO x VALUES (1);']))->toBeFalse()
        ->and(invokePrivate($cmd, 'looksLikeMysqlDump', ['SET NAMES utf8mb4;']))->toBeTrue();
});

it('strips mysql session/lock statements', function () {
    $cmd = new RestoreDatabase;
    $in = "SET NAMES utf8mb4;\nLOCK TABLES x WRITE;\nINSERT INTO x VALUES (1);\nUNLOCK TABLES;\n";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('SET NAMES')->not->toContain('LOCK TABLES')->not->toContain('UNLOCK TABLES')
        ->and($out)->toContain('INSERT INTO x VALUES (1)');
});

it('drops engine/charset/collation and auto_increment', function () {
    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE `notes` (\n  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,\n  PRIMARY KEY (`id`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('ENGINE=')->not->toContain('AUTO_INCREMENT')->not->toContain('CHARSET=')->not->toContain('COLLATE=');
});

it('maps mysql types to sqlite types', function () {
    $cmd = new RestoreDatabase;
    $in = 'CREATE TABLE t (a int(11), b varchar(255), c longtext, d datetime, e tinyint(1), f json);';
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->toContain('a INTEGER')->toContain('b TEXT')->toContain('c TEXT')->toContain('d TEXT')->toContain('e INTEGER')->toContain('f TEXT');
});

it('removes ON UPDATE CURRENT_TIMESTAMP and UNSIGNED and COMMENT', function () {
    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE t (a INT UNSIGNED NOT NULL, b TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, c VARCHAR(10) COMMENT 'hi');";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('ON UPDATE CURRENT_TIMESTAMP')->not->toContain('UNSIGNED')->not->toContain('COMMENT');
});

it('skips runtime tables when flag set', function () {
    $cmd = new RestoreDatabase;
    $in = "INSERT INTO sessions VALUES (1);\nINSERT INTO notes VALUES (2);\nINSERT INTO cache VALUES (3);\nINSERT INTO jobs VALUES (4);\nINSERT INTO failed_jobs VALUES (5);\nINSERT INTO events VALUES (6);\nINSERT INTO cache_locks VALUES (7);\nINSERT INTO job_batches VALUES (8);";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in, true]);
    expect($out)->toContain('INSERT INTO notes VALUES (2)')
        ->and($out)->not->toContain('INSERT INTO sessions')->not->toContain('INSERT INTO cache')->not->toContain('INSERT INTO jobs')
        ->and($out)->not->toContain('failed_jobs')->not->toContain('INSERT INTO events')->not->toContain('cache_locks')->not->toContain('job_batches');
});

it('strips KEY and UNIQUE KEY lines from CREATE TABLE but keeps PRIMARY KEY', function () {
    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE `notes` (\n  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,\n  `title` varchar(255) NOT NULL,\n  `user_id` bigint(20) UNSIGNED NOT NULL,\n  PRIMARY KEY (`id`),\n  UNIQUE KEY `notes_title_unique` (`title`),\n  KEY `notes_user_id_index` (`user_id`)\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);
    expect($out)->not->toContain('UNIQUE KEY')->not->toContain('KEY `notes')
        ->and($out)->toContain('PRIMARY KEY');

    // Must execute in SQLite
    $tmpDb = sys_get_temp_dir().'/test-transform-keys.sqlite';
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($out); // throws on syntax error
    expect($pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='notes'")->fetch())->not->toBeFalse();
    unlink($tmpDb);
});

it('imports a full mysql dump into a temp sqlite db end-to-end', function () {
    // A miniature mysqldump-style file covering a real Soul table shape
    $mysqlDump = <<<'SQL'
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` longtext NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT '0',
  `role` varchar(255) NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
LOCK TABLES `users` WRITE;
INSERT INTO `users` VALUES (1,'Fariz','me@fariz.dev','hashed',1,'admin','2026-01-01 00:00:00','2026-01-01 00:00:00');
UNLOCK TABLES;
SQL;

    // Unit tests do not boot the Laravel container (Pest.php binds TestCase to
    // Feature only), so storage_path() is unavailable here — use the OS temp dir.
    $tmpDb = sys_get_temp_dir().'/test-transform.sqlite';
    // PHPUnit records unlink() ENOENT warnings even through @ suppression
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $cmd = new RestoreDatabase;
    $sql = invokePrivate($cmd, 'transformMysqlToSqlite', [$mysqlDump]);
    $pdo->exec($sql);

    $row = $pdo->query('SELECT name, email, is_admin FROM users WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    // tinyint(1) maps to INTEGER, so PDO returns a native int (not string '1')
    expect($row)->toBe(['name' => 'Fariz', 'email' => 'me@fariz.dev', 'is_admin' => 1]);
    @unlink($tmpDb);
});

it('converts mysql-escaped apostrophes into sqlite doubled quotes', function () {
    $cmd = new RestoreDatabase;
    // nowdoc: the backslash in It\'s is literal, exactly as mysqldump writes it
    $in = <<<'SQL'
CREATE TABLE `notes` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO `notes` VALUES (1, 'It\'s a note');
SQL;
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);

    // MySQL \' must become the SQLite '' doubling
    expect($out)->toContain("'It''s a note'");

    $tmpDb = sys_get_temp_dir().'/test-transform-escape-apostrophe.sqlite';
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($out); // throws on syntax error
    $title = $pdo->query('SELECT title FROM notes WHERE id = 1')->fetchColumn();
    expect($title)->toBe("It's a note");
    @unlink($tmpDb);
});

it('collapses mysql-escaped backslashes so sanctum morph maps stay intact', function () {
    $cmd = new RestoreDatabase;
    $in = <<<'SQL'
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO `personal_access_tokens` VALUES (1, 'App\\Models\\User');
SQL;
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);

    // mysqldump doubles every backslash; the SQLite literal must keep only one
    expect($out)->toContain("'App\\Models\\User'")
        ->and($out)->not->toContain('App\\\\Models');

    $tmpDb = sys_get_temp_dir().'/test-transform-escape-backslash.sqlite';
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($out); // throws on syntax error
    $type = $pdo->query('SELECT tokenable_type FROM personal_access_tokens WHERE id = 1')->fetchColumn();
    expect($type)->toBe('App\\Models\\User'); // single backslashes: App\Models\User
    @unlink($tmpDb);
});

it('round-trips mysql-escaped json payloads byte-for-byte', function () {
    // What MySQL actually stored: a Laravel json_encode payload whose embedded
    // quotes and backslashes are escaped at the JSON layer (\" and \\)
    $payload = ['key' => 'val "nested"', 'path' => 'C:\\dir', 'line' => "a\nb"];
    $storedJson = json_encode($payload);
    // What mysqldump writes: every backslash and quote escaped once more,
    // so stored \" becomes \\\" and stored \\ becomes \\\\ in the dump
    $dumpJson = str_replace(['\\', "'"], ['\\\\', "\\'"], $storedJson);

    $cmd = new RestoreDatabase;
    $in = "CREATE TABLE `metadata` (`id` INTEGER NOT NULL, `data` longtext);\n"
        ."INSERT INTO `metadata` VALUES (1, '$dumpJson');";
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);

    $tmpDb = sys_get_temp_dir().'/test-transform-escape-json.sqlite';
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($out); // throws on syntax error
    $data = $pdo->query('SELECT data FROM metadata WHERE id = 1')->fetchColumn();
    expect($data)->toBe($storedJson)
        ->and(json_decode($data, true))->toBe($payload);
    @unlink($tmpDb);
});

it('maps function-style current_timestamp() defaults to the sqlite keyword', function () {
    $cmd = new RestoreDatabase;
    $in = <<<'SQL'
CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
SQL;
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$in]);

    expect($out)->toContain('DEFAULT CURRENT_TIMESTAMP')
        ->and($out)->not->toContain('current_timestamp(')
        ->and($out)->not->toContain('ON UPDATE');

    $tmpDb = sys_get_temp_dir().'/test-transform-current-timestamp.sqlite';
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($out); // throws on syntax error
    $exists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetch();
    expect($exists)->not->toBeFalse();
    @unlink($tmpDb);
});

it('imports a realistic mysqldump containing escaped data end-to-end', function () {
    // Bytes mysqldump would emit for the tricky values
    $title = "Fariz\\'s first note"; // stored: Fariz's first note
    $body = 'line one\nline two\ttabbed'; // stored: real newline + tab
    $storedJson = json_encode(['key' => 'val "q"', 'path' => 'C:\\dir']);
    $dumpJson = str_replace(['\\', "'"], ['\\\\', "\\'"], $storedJson);

    $mysqlDump = <<<SQL
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS `notes`;
CREATE TABLE `notes` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `data` longtext NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `notes_title_unique` (`title`),
  KEY `notes_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
LOCK TABLES `notes` WRITE;
/*!40000 ALTER TABLE `notes` DISABLE KEYS */;
INSERT INTO `notes` VALUES (1,'$title','$body','$dumpJson','2026-01-01 00:00:00');
INSERT INTO `notes` VALUES (2,'Plain note','no escapes','{}','2026-01-02 00:00:00');
/*!40000 ALTER TABLE `notes` ENABLE KEYS */;
UNLOCK TABLES;
SQL;

    $cmd = new RestoreDatabase;
    $out = invokePrivate($cmd, 'transformMysqlToSqlite', [$mysqlDump]);
    expect($out)->not->toContain('UNIQUE KEY')->not->toContain('ENGINE=');

    $tmpDb = sys_get_temp_dir().'/test-transform-realistic.sqlite';
    if (file_exists($tmpDb)) {
        unlink($tmpDb);
    }
    $pdo = new PDO('sqlite:'.$tmpDb);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec($out); // throws on syntax error

    $rows = $pdo->query('SELECT * FROM notes ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
    expect(count($rows))->toBe(2)
        ->and($rows[0]['title'])->toBe("Fariz's first note")
        ->and($rows[0]['body'])->toBe("line one\nline two\ttabbed")
        ->and($rows[0]['data'])->toBe($storedJson)
        ->and(json_decode($rows[0]['data'], true))->toBe(['key' => 'val "q"', 'path' => 'C:\\dir'])
        ->and($rows[1]['title'])->toBe('Plain note');
    @unlink($tmpDb);
});
