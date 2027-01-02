<?php
use PHPUnit\Framework\TestCase;

abstract class BcTestCase extends TestCase
{
    public static mysqli $conn;

    protected function setUp(): void
    {
        $c = self::$conn;
        $c->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['rate_limits', 'password_resets', 'messages', 'emergency_responses', 'donations',
                  'request_responses', 'blood_requests', 'post_likes', 'post_comments', 'posts', 'users'] as $t) {
            $c->query("DELETE FROM `$t`");
        }
        $c->query('SET FOREIGN_KEY_CHECKS = 1');
        $_SESSION = [];
        $_POST = [];
        $_FILES = [];
    }

    /** Insert a user and return its id. */
    protected function makeUser(array $o = []): int
    {
        static $n = 0;
        $n++;
        $u = array_merge([
            'name' => "User $n", 'email' => "user$n." . uniqid() . '@example.com', 'phone' => '0170000000' . $n,
            'password' => 'secret-pass', 'blood_group' => 'A+', 'gender' => 'Male', 'dob' => '1995-05-05',
            'division' => 'Sylhet', 'district' => 'Sylhet', 'last_donation' => null, 'role' => 'user',
            'available_to_donate' => 0, 'photo' => 'images/user.png',
        ], $o);
        $hash = password_hash($u['password'], PASSWORD_DEFAULT);
        $s = self::$conn->prepare("INSERT INTO users (name, email, phone, password_hash, blood_group, gender, dob, division, district, last_donation, role, available_to_donate, photo)
                                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $s->bind_param('sssssssssssis', $u['name'], $u['email'], $u['phone'], $hash, $u['blood_group'], $u['gender'], $u['dob'],
            $u['division'], $u['district'], $u['last_donation'], $u['role'], $u['available_to_donate'], $u['photo']);
        $s->execute();
        return $s->insert_id;
    }

    protected function makeRequest(int $requesterId, array $o = []): int
    {
        $r = array_merge(['type' => 'Blood Request', 'blood_group' => 'A+', 'units' => 1, 'hospital' => 'Test Hospital',
                          'hospital_id' => null, 'status' => 'Pending'], $o);
        $s = self::$conn->prepare("INSERT INTO blood_requests (requester_id, type, patient_name, blood_group, units, hospital, hospital_id, location, phone, needed_date, status)
                                   VALUES (?, ?, 'Patient', ?, ?, ?, ?, 'Sylhet', '0170', CURDATE(), ?)");
        $s->bind_param('ississs', $requesterId, $r['type'], $r['blood_group'], $r['units'], $r['hospital'], $r['hospital_id'], $r['status']);
        $s->execute();
        return $s->insert_id;
    }

    protected function offer(int $requestId, int $donorId, string $status = 'Pending'): void
    {
        $s = self::$conn->prepare("INSERT INTO request_responses (request_id, donor_id, status) VALUES (?,?,?)");
        $s->bind_param('iis', $requestId, $donorId, $status);
        $s->execute();
    }

    protected function addDonation(int $userId, int $daysAgo, ?int $requestId = null): void
    {
        $s = self::$conn->prepare("INSERT INTO donations (user_id, request_id, hospital, blood_group, donation_date, status, verified)
                                   VALUES (?, ?, 'H', 'A+', CURDATE() - INTERVAL ? DAY, 'Completed', ?)");
        $verified = $requestId === null ? 0 : 1;   // confirmed by a requester
        $s->bind_param('iiii', $userId, $requestId, $daysAgo, $verified);
        $s->execute();
    }

    protected function scalar(string $sql)
    {
        return self::$conn->query($sql)->fetch_row()[0] ?? null;
    }

    protected function pngBytes(int $w, int $h, bool $transparent = false): string
    {
        $im = imagecreatetruecolor($w, $h);
        if ($transparent) {
            imagesavealpha($im, true);
            imagealphablending($im, false);
            imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
            imagefilledrectangle($im, 10, 10, (int)($w / 2), (int)($h / 2), imagecolorallocatealpha($im, 200, 0, 0, 0));
        } else {
            imagefill($im, 0, 0, imagecolorallocate($im, 220, 30, 30));
        }
        ob_start();
        imagepng($im);
        return ob_get_clean();
    }
}
