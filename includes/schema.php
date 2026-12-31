<?php
// ============================================================================
// BloodConnect database schema - the SINGLE source of truth.
// install.php and the PHPUnit tests call bc_migrate(), which brings any
// database (empty, old, half-migrated) up to this definition without ever
// dropping data. Change the schema ONLY here and bump BC_SCHEMA_VERSION.
// ============================================================================
require_once __DIR__ . '/uploads.php';

const BC_SCHEMA_VERSION = 3;   // install.lock remembers it; bump when bc_schema() changes

function bc_schema(): array {
    // Order matters: referenced tables come first.
    return [

      'users' => [
        'columns' => [
          'id'                     => 'INT NOT NULL AUTO_INCREMENT',
          'name'                   => 'VARCHAR(120) NOT NULL',
          'email'                  => 'VARCHAR(150) NOT NULL',
          'phone'                  => 'VARCHAR(30) NOT NULL',
          'password_hash'          => 'VARCHAR(255) NOT NULL',
          'blood_group'            => 'VARCHAR(5) NOT NULL',
          'gender'                 => 'VARCHAR(20) NOT NULL',
          'dob'                    => 'DATE NOT NULL',
          'division'               => 'VARCHAR(80) NOT NULL',
          'district'               => 'VARCHAR(80) NOT NULL',
          'last_donation'          => 'DATE NULL',
          'photo'                  => "VARCHAR(255) NULL DEFAULT 'images/user.png'",   // path only (uploads/avatars/...)
          'available_to_donate'    => 'TINYINT(1) NOT NULL DEFAULT 0',
          'role'                   => "VARCHAR(20) NOT NULL DEFAULT 'user'",           // 'user' | 'admin'
          'cover_image'            => 'VARCHAR(255) NULL',                             // path only (uploads/covers/...)
          'postal_code'            => "VARCHAR(20) DEFAULT ''",
          'country'                => "VARCHAR(80) DEFAULT 'Bangladesh'",
          'address'                => "VARCHAR(255) DEFAULT ''",
          'weight'                 => "VARCHAR(10) DEFAULT ''",
          'availability'           => "VARCHAR(50) DEFAULT ''",
          'emergency_contact'      => "VARCHAR(30) DEFAULT ''",
          'bio'                    => 'TEXT NULL',
          'facebook'               => "VARCHAR(150) DEFAULT ''",
          'linkedin'               => "VARCHAR(150) DEFAULT ''",
          'instagram'              => "VARCHAR(150) DEFAULT ''",
          'website'                => "VARCHAR(150) DEFAULT ''",
          'email_notification'     => 'TINYINT(1) DEFAULT 1',
          'sms_notification'       => 'TINYINT(1) DEFAULT 1',
          'emergency_notification' => 'TINYINT(1) DEFAULT 1',
          'show_email'             => 'TINYINT(1) DEFAULT 1',
          'show_phone'             => 'TINYINT(1) DEFAULT 1',
          'show_location'          => 'TINYINT(1) DEFAULT 1',
          'reliability'            => "VARCHAR(10) DEFAULT '98%'",
          'created_at'             => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => ['email' => 'UNIQUE KEY `email` (`email`)'],
        'fks'     => [],
      ],

      'posts' => [
        'columns' => [
          'id'            => 'INT NOT NULL AUTO_INCREMENT',
          'user_id'       => 'INT NOT NULL',
          'post_type'     => 'VARCHAR(30) NOT NULL',
          'blood_group'   => 'VARCHAR(5) NOT NULL',
          'hospital'      => "VARCHAR(150) DEFAULT ''",
          'location'      => "VARCHAR(150) DEFAULT ''",
          'contact'       => "VARCHAR(30) DEFAULT ''",
          'urgency'       => "VARCHAR(30) DEFAULT ''",
          'required_date' => 'DATE NULL',
          'description'   => 'TEXT NULL',
          'image'         => 'VARCHAR(255) NULL',                      // path only (uploads/posts/...)
          'emergency'     => 'TINYINT(1) DEFAULT 0',
          'likes'         => 'INT DEFAULT 0',
          'created_at'    => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [],
        'fks'     => [['user_id', 'users(id)', 'CASCADE']],
      ],

      'post_comments' => [
        'columns' => [
          'id'         => 'INT NOT NULL AUTO_INCREMENT',
          'post_id'    => 'INT NOT NULL',
          'user_id'    => 'INT NOT NULL',
          'comment'    => 'TEXT NOT NULL',
          'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [],
        'fks'     => [['post_id', 'posts(id)', 'CASCADE'], ['user_id', 'users(id)', 'CASCADE']],
      ],

      'post_likes' => [
        'columns' => [
          'post_id' => 'INT NOT NULL',
          'user_id' => 'INT NOT NULL',
        ],
        'primary' => 'post_id, user_id',
        'indexes' => [],
        'fks'     => [['post_id', 'posts(id)', 'CASCADE'], ['user_id', 'users(id)', 'CASCADE']],
      ],

      'hospitals' => [
        'columns' => [
          'id'           => 'INT NOT NULL AUTO_INCREMENT',
          'name'         => 'VARCHAR(150) NOT NULL',
          'location'     => "VARCHAR(150) DEFAULT ''",
          'type'         => "VARCHAR(30) DEFAULT ''",
          'status'       => "VARCHAR(30) DEFAULT 'open'",
          'status_label' => "VARCHAR(50) DEFAULT 'Open'",
          'rating'       => "VARCHAR(10) DEFAULT ''",
          'description'  => 'TEXT NULL',
          'blood_groups' => "VARCHAR(100) DEFAULT ''",
          'phone'        => "VARCHAR(50) DEFAULT ''",
          'photo'        => "VARCHAR(255) DEFAULT ''",
          'lat'          => 'DECIMAL(10,7) DEFAULT NULL',
          'lng'          => 'DECIMAL(10,7) DEFAULT NULL',
          'created_at'   => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [],
        'fks'     => [],
      ],

      'blood_requests' => [
        'columns' => [
          'id'           => 'INT NOT NULL AUTO_INCREMENT',
          'requester_id' => 'INT NOT NULL',
          'type'         => "VARCHAR(30) NOT NULL DEFAULT 'Blood Request'",   // 'Blood Request' | 'Blood Available'
          'patient_name' => 'VARCHAR(120) NOT NULL',
          'blood_group'  => 'VARCHAR(5) NOT NULL',
          'units'        => 'INT NOT NULL DEFAULT 1',
          'hospital'     => 'VARCHAR(150) NOT NULL',
          'hospital_id'  => 'INT NULL',
          'location'     => 'VARCHAR(150) NOT NULL',
          'phone'        => 'VARCHAR(30) NOT NULL',
          'urgency'      => "VARCHAR(30) DEFAULT 'Normal'",
          'needed_date'  => 'DATE NOT NULL',
          'notes'        => 'TEXT NULL',
          'status'       => "ENUM('Pending','Matched','Completed') DEFAULT 'Pending'",
          'created_at'   => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [],
        'fks'     => [['requester_id', 'users(id)', 'CASCADE'], ['hospital_id', 'hospitals(id)', 'SET NULL']],
      ],

      'request_responses' => [
        'columns' => [
          'id'         => 'INT NOT NULL AUTO_INCREMENT',
          'request_id' => 'INT NOT NULL',
          'donor_id'   => 'INT NOT NULL',
          'status'     => "ENUM('Pending','Confirmed','Declined') DEFAULT 'Pending'",
          'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => ['unique_response' => 'UNIQUE KEY `unique_response` (`request_id`, `donor_id`)'],
        'fks'     => [['request_id', 'blood_requests(id)', 'CASCADE'], ['donor_id', 'users(id)', 'CASCADE']],
      ],

      'donations' => [
        'columns' => [
          'id'            => 'INT NOT NULL AUTO_INCREMENT',
          'user_id'       => 'INT NOT NULL',
          'request_id'    => 'INT NULL',
          'hospital'      => 'VARCHAR(150) NOT NULL',
          'blood_group'   => 'VARCHAR(5) NOT NULL',
          'donation_date' => 'DATE NOT NULL',
          'status'        => "VARCHAR(30) DEFAULT 'Completed'",
          'verified'      => 'TINYINT(1) NOT NULL DEFAULT 0',   // 1 = confirmed by a requester
          'created_at'    => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [],
        'fks'     => [['user_id', 'users(id)', 'CASCADE'], ['request_id', 'blood_requests(id)', 'SET NULL']],
      ],

      'emergency_responses' => [
        'columns' => [
          'id'           => 'INT NOT NULL AUTO_INCREMENT',
          'post_id'      => 'INT NOT NULL',
          'responder_id' => 'INT NOT NULL',
          'message'      => "VARCHAR(255) DEFAULT ''",
          'created_at'   => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [],
        'fks'     => [['post_id', 'posts(id)', 'CASCADE'], ['responder_id', 'users(id)', 'CASCADE']],
      ],

      'messages' => [
        'columns' => [
          'id'          => 'INT NOT NULL AUTO_INCREMENT',
          'sender_id'   => 'INT NOT NULL',
          'receiver_id' => 'INT NOT NULL',
          'message'     => 'TEXT NULL',
          'image'       => 'VARCHAR(255) NULL',                        // path only (uploads/chat/...)
          'is_read'     => 'TINYINT(1) DEFAULT 0',
          'created_at'  => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => ['idx_messages_image' => 'KEY `idx_messages_image` (`image`(191))'],   // media.php access check
        'fks'     => [['sender_id', 'users(id)', 'CASCADE'], ['receiver_id', 'users(id)', 'CASCADE']],
      ],

      // One-time password reset tokens. Only the SHA-256 hash is stored; the raw
      // token exists only inside the e-mailed link.
      'password_resets' => [
        'columns' => [
          'id'         => 'INT NOT NULL AUTO_INCREMENT',
          'user_id'    => 'INT NOT NULL',
          'token_hash' => 'CHAR(64) NOT NULL',
          'expires_at' => 'DATETIME NOT NULL',
          'used_at'    => 'DATETIME NULL',
          'created_at' => 'DATETIME DEFAULT CURRENT_TIMESTAMP',
        ],
        'primary' => 'id',
        'indexes' => [
          'uq_password_resets_token' => 'UNIQUE KEY `uq_password_resets_token` (`token_hash`)',
          'idx_password_resets_user' => 'KEY `idx_password_resets_user` (`user_id`)',
          'idx_password_resets_exp'  => 'KEY `idx_password_resets_exp` (`expires_at`)',
        ],
        'fks'     => [['user_id', 'users(id)', 'CASCADE']],
      ],

      // Fixed-window counters for login / registration / request endpoints.
      'rate_limits' => [
        'columns' => [
          'bucket'   => 'VARCHAR(191) NOT NULL',
          'hits'     => 'INT NOT NULL DEFAULT 0',
          'reset_at' => 'DATETIME NOT NULL',
        ],
        'primary' => 'bucket',
        'indexes' => ['idx_rate_limits_reset' => 'KEY `idx_rate_limits_reset` (`reset_at`)'],
        'fks'     => [],
      ],
    ];
}

function bc_partner_hospitals_seed(): array {
    return [
        ['Sylhet MAG Osmani Medical College Hospital', 'Kajolshah, Sylhet', 'Government', 'emergency', 'Emergency', '4.6', 'The largest government hospital in Sylhet with a dedicated emergency blood bank and trauma center.', 'A+,B+,O+,AB+', 'tel:+880821-713736', 'samples/somc.jpg', 24.9004000, 91.8687000],
        ['Mount Adora Hospital', 'Amberkhana, Sylhet', 'Private', 'open', 'Open 24/7', '4.7', 'Leading private hospital in Sylhet offering advanced diagnostics, surgery, and blood transfusion services.', 'O+,O-,A+,B-', 'tel:+880821-711750', 'samples/adora.png', 24.8996000, 91.8710000],
        ['North East Medical College Hospital', 'Toltikor, Sylhet', 'Private', 'open', 'Available', '4.5', 'Teaching hospital with a growing blood donation program and 24-hour emergency services.', 'A+,AB-,O+,B+', 'tel:+880821-761020', 'samples/nemc.webp', 24.8811000, 91.8493000],
        ['Ibn Sina Hospital, Sylhet', 'Subid Bazar, Sylhet', 'Private', 'open', 'Open', '4.6', 'Modern private hospital with ICU, surgical care, and an on-site blood bank for patients and donors.', 'A-,AB+,O+,B+', 'tel:+880821-2871644', 'samples/ibn.jpg', 24.8935000, 91.8630000],
        ['Combined Military Hospital (CMH) Sylhet', 'Sylhet Cantonment, Sylhet', 'Government', 'open', 'Open 24/7', '4.8', 'Military hospital serving both armed forces personnel and civilians, with a well-equipped blood bank and trauma unit.', 'A+,B+,O+,O-', 'tel:+880821-716317', 'samples/cmh.jfif', 24.9382901, 91.9790164],
    ];
}

// ---------------------------------------------------------------- helpers
function bc_db_q(mysqli $c, string $sql) {
    $r = $c->query($sql);
    if ($r === false) throw new RuntimeException($c->error . "\nSQL: " . substr($sql, 0, 300));
    return $r;
}
function bc_db_table_exists(mysqli $c, string $t): bool {
    $s = $c->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->bind_param('s', $t); $s->execute();
    $has = $s->get_result()->num_rows > 0; $s->close();
    return $has;
}
/** @return array<string,array{type:string,len:?int}> */
function bc_db_columns(mysqli $c, string $t): array {
    $s = $c->prepare('SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->bind_param('s', $t); $s->execute();
    $out = [];
    foreach ($s->get_result()->fetch_all(MYSQLI_NUM) as [$n, $d, $l]) $out[strtolower($n)] = ['type' => strtolower($d), 'len' => $l === null ? null : (int)$l];
    $s->close();
    return $out;
}
function bc_db_indexes(mysqli $c, string $t): array {
    $s = $c->prepare('SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $s->bind_param('s', $t); $s->execute();
    $out = [];
    foreach ($s->get_result()->fetch_all(MYSQLI_NUM) as [$n]) $out[strtolower($n)] = true;
    $s->close();
    return $out;
}
function bc_db_fk_columns(mysqli $c, string $t): array {
    $s = $c->prepare('SELECT COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND REFERENCED_TABLE_NAME IS NOT NULL');
    $s->bind_param('s', $t); $s->execute();
    $out = [];
    foreach ($s->get_result()->fetch_all(MYSQLI_NUM) as [$n]) $out[strtolower($n)] = true;
    $s->close();
    return $out;
}
function bc_db_ref(string $ref): string {
    return preg_replace('/^(\w+)\((\w+)\)$/', '`$1`(`$2`)', $ref);
}
function bc_text_types(): array { return ['tinytext', 'text', 'mediumtext', 'longtext']; }

/**
 * Bring the connected database up to bc_schema(). Idempotent and non-destructive.
 *
 * @param callable $note  function(string $level, string $msg) - level: ok|add|fix|warn|err
 * @param array    $opts  image_seconds (float, default 20), admin_emails (string[])
 * @return array{ok:bool, pending:bool}  pending = run again (image migration not finished)
 */
function bc_migrate(mysqli $conn, callable $note, array $opts = []): array {
    $schema  = bc_schema();
    $fatal   = false;
    $pending = false;

    // ---- 1. tables and missing columns ---------------------------------
    foreach ($schema as $table => $def) {
        try {
            if (!bc_db_table_exists($conn, $table)) {
                $lines = [];
                foreach ($def['columns'] as $col => $cdef) $lines[] = "`$col` $cdef";
                $pk = implode(', ', array_map(fn($c) => '`' . trim($c) . '`', explode(',', $def['primary'])));
                $lines[] = "PRIMARY KEY ($pk)";
                foreach ($def['indexes'] as $isql) $lines[] = $isql;
                foreach ($def['fks'] as [$col, $ref, $on]) {
                    $lines[] = "CONSTRAINT `fk_{$table}_{$col}` FOREIGN KEY (`$col`) REFERENCES " . bc_db_ref($ref) . " ON DELETE $on";
                }
                bc_db_q($conn, "CREATE TABLE `$table` (\n  " . implode(",\n  ", $lines) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                $note('add', "Created table `$table`.");
                continue;
            }

            $have = bc_db_columns($conn, $table);
            $prev = null;
            foreach ($def['columns'] as $col => $cdef) {
                if (!isset($have[strtolower($col)])) {
                    $pos = $prev ? " AFTER `$prev`" : ' FIRST';
                    bc_db_q($conn, "ALTER TABLE `$table` ADD COLUMN `$col` $cdef$pos");
                    $note('add', "Added column `$table`.`$col`.");
                    if ($table === 'users' && $col === 'available_to_donate') {
                        // restore the toggle for donors whose auto-listing post already exists
                        $marker = $conn->real_escape_string('Available to donate blood. (auto-listed from profile)');
                        bc_db_q($conn, "UPDATE users u SET u.available_to_donate = 1
                                        WHERE EXISTS (SELECT 1 FROM posts p WHERE p.user_id = u.id AND p.description = '$marker')");
                        $note('fix', 'Backfilled users.available_to_donate from existing auto-listed donor posts.');
                    }
                    if ($table === 'donations' && $col === 'verified') {
                        bc_db_q($conn, "UPDATE donations SET verified = 1 WHERE request_id IS NOT NULL");
                        $note('fix', 'Marked existing request donations as verified.');
                    }
                }
                $prev = $col;
            }
        } catch (Throwable $e) {
            $note('err', "Table `$table`: " . $e->getMessage());
            $fatal = true;
        }
    }
    if ($fatal) return ['ok' => false, 'pending' => true];

    // ---- 2. data: base64 images inside the DB -> files ------------------
    try {
        $deadline = microtime(true) + (float)($opts['image_seconds'] ?? 20);
        if (bc_migrate_legacy_images($conn, $note, $deadline) > 0) $pending = true;
    } catch (Throwable $e) {
        $note('err', 'Image migration: ' . $e->getMessage());
        $fatal = true;
    }

    // ---- 3. column types (text <-> varchar), indexes, foreign keys ------
    foreach ($schema as $table => $def) {
        try {
            $have = bc_db_columns($conn, $table);
            foreach ($def['columns'] as $col => $cdef) {
                $cur = $have[strtolower($col)] ?? null;
                if (!$cur) continue;
                preg_match('/^(\w+)(?:\((\d+)\))?/', strtolower($cdef), $m);
                $want = $m[1]; $wantLen = isset($m[2]) ? (int)$m[2] : null;

                $curIsText  = in_array($cur['type'], bc_text_types(), true);
                $wantIsText = in_array($want, bc_text_types(), true);

                if (in_array($want, ['varchar', 'char'], true) && $curIsText) {
                    // shrink TEXT -> VARCHAR only when every value already fits
                    $too = (int)bc_db_q($conn, "SELECT COUNT(*) FROM `$table` WHERE CHAR_LENGTH(`$col`) > $wantLen")->fetch_row()[0];
                    if ($too > 0) {
                        $note('warn', "`$table`.`$col` still has $too value(s) longer than $wantLen chars - kept as {$cur['type']} for now.");
                        $pending = true;
                        continue;
                    }
                    bc_db_q($conn, "ALTER TABLE `$table` MODIFY COLUMN `$col` $cdef");
                    $note('fix', "Changed `$table`.`$col` from {$cur['type']} to " . strtoupper($want) . "($wantLen) (paths only now).");
                } elseif ($wantIsText && in_array($cur['type'], ['varchar', 'char'], true)) {
                    bc_db_q($conn, "ALTER TABLE `$table` MODIFY COLUMN `$col` $cdef");
                    $note('fix', "Widened `$table`.`$col` to " . strtoupper($want) . '.');
                } elseif (in_array($want, ['varchar', 'char'], true) && $cur['type'] === $want && $wantLen && $cur['len'] !== null && $cur['len'] < $wantLen) {
                    bc_db_q($conn, "ALTER TABLE `$table` MODIFY COLUMN `$col` $cdef");
                    $note('fix', "Widened `$table`.`$col` to $want($wantLen).");
                }
            }

            $idx = bc_db_indexes($conn, $table);
            foreach ($def['indexes'] as $name => $isql) {
                if (isset($idx[strtolower($name)])) continue;
                try {
                    bc_db_q($conn, "ALTER TABLE `$table` ADD $isql");
                    $note('add', "Added index `$name` on `$table`.");
                } catch (Throwable $e) {
                    $note('warn', "Could not add index `$name` on `$table`: " . $e->getMessage());
                }
            }

            $fkc = bc_db_fk_columns($conn, $table);
            foreach ($def['fks'] as [$col, $ref, $on]) {
                if (isset($fkc[strtolower($col)])) continue;
                try {
                    bc_db_q($conn, "ALTER TABLE `$table` ADD CONSTRAINT `fk_{$table}_{$col}` FOREIGN KEY (`$col`) REFERENCES " . bc_db_ref($ref) . " ON DELETE $on");
                    $note('add', "Added foreign key `$table`.`$col` -> $ref.");
                } catch (Throwable $e) {
                    $note('warn', "Could not add foreign key `$table`.`$col` (orphan rows?): " . $e->getMessage());
                }
            }
            $note('ok', "Table `$table` is up to date.");
        } catch (Throwable $e) {
            $note('err', "Table `$table`: " . $e->getMessage());
            $fatal = true;
        }
    }

    // ---- 4. seed partner hospitals (only into an empty table) -----------
    try {
        $count = (int)bc_db_q($conn, 'SELECT COUNT(*) FROM hospitals')->fetch_row()[0];
        if ($count === 0) {
            $s = $conn->prepare('INSERT INTO hospitals (name, location, type, status, status_label, rating, description, blood_groups, phone, photo, lat, lng) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            foreach (bc_partner_hospitals_seed() as $h) {
                $s->bind_param('ssssssssssdd', ...$h);
                $s->execute();
            }
            $s->close();
            $note('add', 'Seeded ' . count(bc_partner_hospitals_seed()) . ' partner hospitals.');
        } else {
            $note('ok', "Hospitals already present ($count rows) - seed skipped.");
        }
    } catch (Throwable $e) {
        $note('err', 'Hospital seed: ' . $e->getMessage());
        $fatal = true;
    }

    // ---- 5. admin accounts ----------------------------------------------
    try {
        foreach (($opts['admin_emails'] ?? []) as $email) {
            $email = strtolower(trim($email));
            if ($email === '') continue;
            $s = $conn->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
            $s->bind_param('s', $email);
            $s->execute();
            $hit = $s->affected_rows; $s->close();
            $exists = $conn->query("SELECT 1 FROM users WHERE email = '" . $conn->real_escape_string($email) . "'")->num_rows > 0;
            if ($hit > 0)        $note('fix', "Promoted $email to admin.");
            elseif (!$exists)    $note('warn', "Admin e-mail $email has no account yet - register it, then run install.php again.");
        }
        $admins = (int)bc_db_q($conn, "SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetch_row()[0];
        if ($admins === 0) {
            $note('warn', 'No admin account yet. Put your e-mail in BC_ADMIN_EMAILS (config/app.php) and open install.php again, '
                        . 'or run: php install.php --admin=you@example.com');
        } else {
            $note('ok', "$admins admin account(s).");
        }
    } catch (Throwable $e) {
        $note('warn', 'Admin setup: ' . $e->getMessage());
    }

    return ['ok' => !$fatal, 'pending' => $pending];
}
