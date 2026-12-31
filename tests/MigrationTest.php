<?php
/** Requirement 2: one idempotent installer, no manual ALTER TABLE. */
final class MigrationTest extends BcTestCase
{
    private function migrate(mysqli $c): array
    {
        $log = [];
        $res = bc_migrate($c, function ($lvl, $msg) use (&$log) { $log[] = [$lvl, $msg]; }, ['image_seconds' => 30]);
        return [$res, $log];
    }

    public function testFreshSchemaHasEveryTableAndColumnTheCodeUses(): void
    {
        $c = self::$conn;
        foreach (array_keys(bc_schema()) as $table) {
            $this->assertTrue(bc_db_table_exists($c, $table), "table $table");
        }
        $users = bc_db_columns($c, 'users');
        foreach (['available_to_donate', 'role', 'photo', 'cover_image'] as $col) {
            $this->assertArrayHasKey($col, $users);
        }
        $this->assertArrayHasKey('type', bc_db_columns($c, 'blood_requests'));
        $this->assertSame('varchar', $users['photo']['type'], 'images are stored as paths, not base64');
    }

    public function testRunningTheMigrationAgainChangesNothing(): void
    {
        [$res, $log] = $this->migrate(self::$conn);
        $this->assertTrue($res['ok']);
        $this->assertFalse($res['pending']);
        $changes = array_filter($log, fn($l) => in_array($l[0], ['add', 'fix', 'err'], true));
        $this->assertSame([], array_values($changes), 'second run must be a no-op');
    }

    public function testLegacyDatabaseIsUpgradedInPlaceKeepingData(): void
    {
        $name = 'bloodconnect_test_legacy';
        $c = new mysqli(DB_HOST, DB_USER, DB_PASS);
        $c->set_charset('utf8mb4');
        $c->query("DROP DATABASE IF EXISTS `$name`");
        $c->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
        $c->select_db($name);
        try {
            $c->multi_query(file_get_contents(__DIR__ . '/fixtures/legacy_schema.sql'));
            while ($c->more_results() && $c->next_result()) { /* drain */ }

            $png = 'data:image/png;base64,' . base64_encode($this->pngBytes(900, 700));
            $c->query("ALTER TABLE users MODIFY photo LONGTEXT");   // how old installs stored base64 photos
            $s = $c->prepare("INSERT INTO users (name,email,phone,password_hash,blood_group,gender,dob,division,district,photo)
                              VALUES ('Old','old@example.com','1','x','O+','Female','1990-01-01','Sylhet','Sylhet',?)");
            $s->bind_param('s', $png);
            $s->execute();
            $uid = $s->insert_id;
            $c->query("INSERT INTO messages (sender_id, receiver_id, message, image) VALUES ($uid, $uid, 'hi', '" . $c->real_escape_string($png) . "')");
            $c->query("INSERT INTO blood_requests (requester_id, patient_name, blood_group, hospital, location, phone, needed_date)
                       VALUES ($uid, 'P', 'O+', 'H', 'L', '1', CURDATE())");

            $this->assertArrayNotHasKey('available_to_donate', bc_db_columns($c, 'users'));
            $this->assertFalse(bc_db_table_exists($c, 'password_resets'));

            [$res] = $this->migrate($c);
            $this->assertTrue($res['ok']);
            $this->assertFalse($res['pending']);

            $this->assertArrayHasKey('available_to_donate', bc_db_columns($c, 'users'));
            $this->assertArrayHasKey('type', bc_db_columns($c, 'blood_requests'));
            $this->assertTrue(bc_db_table_exists($c, 'password_resets'));
            $this->assertTrue(bc_db_table_exists($c, 'rate_limits'));
            $this->assertSame('Blood Request', $c->query("SELECT type FROM blood_requests")->fetch_row()[0]);

            // base64 moved to a file, column shrunk to a path
            $photo = $c->query("SELECT photo FROM users WHERE id = $uid")->fetch_row()[0];
            $this->assertTrue(bc_is_upload_path($photo), "got $photo");
            $this->assertFileExists(bc_upload_abs($photo));
            $this->assertSame('varchar', bc_db_columns($c, 'users')['photo']['type']);
            $img = $c->query("SELECT image FROM messages")->fetch_row()[0];
            $this->assertStringStartsWith('uploads/chat/', $img);
            $this->assertSame('Old', $c->query("SELECT name FROM users WHERE id = $uid")->fetch_row()[0], 'data kept');

            [$res2, $log2] = $this->migrate($c);
            $this->assertSame([], array_values(array_filter($log2, fn($l) => in_array($l[0], ['add', 'fix', 'err'], true))));
        } finally {
            $c->query("DROP DATABASE IF EXISTS `$name`");
            $c->close();
        }
    }
}
