<?php
/** Requirement 4: admin CRUD for users, hospitals and requests (with last-admin guards). */
final class AdminTest extends BcTestCase
{
    private function validUser(array $o = []): array
    {
        return array_merge(['name' => 'New Person', 'email' => 'new' . uniqid() . '@example.com', 'phone' => '01711',
            'blood_group' => 'B+', 'gender' => 'Female', 'dob' => '1999-02-03', 'division' => 'Sylhet', 'district' => 'Sylhet',
            'role' => 'user', 'password' => 'long-password'], $o);
    }

    public function testCreateUpdateAndDeleteUser(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        [$ok, $id] = bc_admin_user_save(self::$conn, $this->validUser(['email' => 'X@Example.com']), null, $admin);
        $this->assertTrue($ok, (string)$id);
        $this->assertSame('x@example.com', $this->scalar("SELECT email FROM users WHERE id = $id"));
        $this->assertTrue(password_verify('long-password', $this->scalar("SELECT password_hash FROM users WHERE id = $id")));

        [$dupOk, $msg] = bc_admin_user_save(self::$conn, $this->validUser(['email' => 'x@example.com']), null, $admin);
        $this->assertFalse($dupOk);
        $this->assertStringContainsString('already', $msg);

        [$ok] = bc_admin_user_save(self::$conn, $this->validUser(['email' => 'x@example.com', 'name' => 'Renamed', 'password' => '']), $id, $admin);
        $this->assertTrue($ok);
        $this->assertSame('Renamed', $this->scalar("SELECT name FROM users WHERE id = $id"));
        $this->assertTrue(password_verify('long-password', $this->scalar("SELECT password_hash FROM users WHERE id = $id")), 'empty password keeps old one');

        $this->assertTrue(bc_admin_user_delete(self::$conn, $id, $admin)[0]);
        $this->assertSame(0, (int)$this->scalar("SELECT COUNT(*) FROM users WHERE id = $id"));
    }

    public function testValidationRejectsBadInput(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        foreach ([['blood_group' => 'Z+'], ['email' => 'nope'], ['dob' => '2020-13-45'], ['password' => 'short'], ['role' => 'root']] as $bad) {
            [$ok] = bc_admin_user_save(self::$conn, $this->validUser($bad), null, $admin);
            $this->assertFalse($ok, json_encode($bad));
        }
    }

    public function testTheLastAdminCannotBeRemoved(): void
    {
        $admin = $this->makeUser(['role' => 'admin', 'email' => 'boss@example.com']);
        $this->assertFalse(bc_admin_user_delete(self::$conn, $admin, $admin)[0], 'cannot delete yourself');
        $demote = $this->validUser(['email' => 'boss@example.com', 'role' => 'user', 'password' => '']);
        $this->assertFalse(bc_admin_user_save(self::$conn, $demote, $admin, $admin)[0], 'cannot demote yourself / the last admin');

        $second = $this->makeUser(['role' => 'admin', 'email' => 'second@example.com']);
        $this->assertTrue(bc_admin_user_save(self::$conn, $demote, $admin, $second)[0], 'fine once another admin does it');
        $this->assertFalse(bc_admin_user_delete(self::$conn, $second, $admin)[0], 'second is now the last admin');
    }

    public function testHospitalCrudNormalisesPhoneAndRejectsScripts(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $data = ['name' => 'New Clinic', 'location' => 'Zindabazar', 'type' => 'Private', 'status' => 'open', 'status_label' => 'Open',
                 'rating' => '4.2', 'phone' => '+880 821-123456', 'blood_groups' => ['A+', 'Q+', 'O-'], 'lat' => '24.9', 'lng' => '91.87'];
        [$ok, $id] = bc_admin_hospital_save(self::$conn, $data, null, $admin);
        $this->assertTrue($ok, (string)$id);
        $row = self::$conn->query("SELECT phone, blood_groups FROM hospitals WHERE id = $id")->fetch_assoc();
        $this->assertSame('tel:+880 821-123456', $row['phone']);
        $this->assertSame('A+,O-', $row['blood_groups'], 'unknown groups dropped');

        $this->assertFalse(bc_admin_hospital_save(self::$conn, array_merge($data, ['phone' => 'javascript:alert(1)']), $id, $admin)[0]);
        $this->assertFalse(bc_admin_hospital_save(self::$conn, array_merge($data, ['lat' => '24.9', 'lng' => '']), $id, $admin)[0]);
        $this->assertFalse(bc_admin_hospital_save(self::$conn, array_merge($data, ['rating' => '9']), $id, $admin)[0]);

        $u = $this->makeUser();
        $req = $this->makeRequest($u, ['hospital_id' => $id, 'hospital' => 'New Clinic']);
        $this->assertTrue(bc_admin_hospital_delete(self::$conn, $id, $admin)[0]);
        $this->assertNull($this->scalar("SELECT hospital_id FROM blood_requests WHERE id = $req"), 'request kept, link cleared');
    }

    public function testRequestCrud(): void
    {
        $admin = $this->makeUser(['role' => 'admin']);
        $this->makeUser(['email' => 'patient-family@example.com']);
        $hid = (int)$this->scalar("SELECT id FROM hospitals ORDER BY id LIMIT 1");
        $in = ['requester_email' => 'patient-family@example.com', 'type' => 'Blood Request', 'patient_name' => 'Rahim', 'blood_group' => 'O-',
               'units' => '2', 'hospital_id' => (string)$hid, 'location' => 'Sylhet', 'phone' => '0170', 'urgency' => 'Urgent',
               'needed_date' => date('Y-m-d'), 'status' => 'Pending'];
        [$ok, $id] = bc_admin_request_save(self::$conn, $in, null, $admin);
        $this->assertTrue($ok, (string)$id);
        $this->assertSame($this->scalar("SELECT name FROM hospitals WHERE id = $hid"), $this->scalar("SELECT hospital FROM blood_requests WHERE id = $id"));

        [$ok] = bc_admin_request_save(self::$conn, array_merge($in, ['status' => 'Matched', 'units' => '3']), $id, $admin);
        $this->assertTrue($ok);
        $this->assertSame('Matched', $this->scalar("SELECT status FROM blood_requests WHERE id = $id"));

        $this->assertFalse(bc_admin_request_save(self::$conn, array_merge($in, ['units' => '0']), $id, $admin)[0]);
        $this->assertFalse(bc_admin_request_save(self::$conn, array_merge($in, ['requester_email' => 'ghost@example.com']), null, $admin)[0]);

        $this->assertTrue(bc_admin_request_delete(self::$conn, $id, $admin)[0]);
        $this->assertFalse(bc_admin_request_delete(self::$conn, $id, $admin)[0]);
    }
}
