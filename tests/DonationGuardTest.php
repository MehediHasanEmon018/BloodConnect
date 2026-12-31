<?php
/** The ways around the minimum donation gap stay closed. */
final class DonationGuardTest extends BcTestCase
{
    public function testDonorInsideTheGapCannotOffer(): void
    {
        $req = $this->makeRequest($this->makeUser());
        $donor = $this->makeUser();
        $this->addDonation($donor, 10);

        $this->assertFalse(bc_offer_donation(self::$conn, $req, $donor)['success']);
        $this->assertSame(0, (int)$this->scalar("SELECT COUNT(*) FROM request_responses"));

        $fresh = $this->makeUser();
        $this->assertTrue(bc_offer_donation(self::$conn, $req, $fresh)['success']);
    }

    public function testGapBoundaryIsExact(): void
    {
        $tooSoon = $this->makeUser();
        $this->addDonation($tooSoon, 89);
        $onTheDay = $this->makeUser();
        $this->addDonation($onTheDay, 90);

        $this->assertFalse(bc_donor_eligibility(self::$conn, $tooSoon)['eligible']);
        $this->assertTrue(bc_donor_eligibility(self::$conn, $onTheDay)['eligible']);
    }

    public function testVerifiedDonationSurvivesDeletingItsRequest(): void
    {
        $requester = $this->makeUser();
        $donor = $this->makeUser();
        $req = $this->makeRequest($requester);
        $this->offer($req, $donor);
        $this->assertTrue(bc_complete_request(self::$conn, $req, $requester, $donor)['success']);
        $id = (int)$this->scalar("SELECT id FROM donations WHERE user_id = $donor");

        bc_admin_request_delete(self::$conn, $req, $requester);

        $this->assertFalse(bc_delete_donation(self::$conn, $id, $donor));
        self::$conn->query("UPDATE users SET last_donation = NULL WHERE id = $donor");
        $this->assertFalse(bc_donor_eligibility(self::$conn, $donor)['eligible']);
    }

    public function testSelfReportedDonationCanStillBeDeleted(): void
    {
        $user = $this->makeUser();
        $res = bc_log_donation(self::$conn, $user, 'A');
        $this->assertTrue(bc_delete_donation(self::$conn, $res['id'], $user));
    }

    public function testSecondVerifierWaitsForTheDonorLock(): void
    {
        $requester = $this->makeUser();
        $donor = $this->makeUser();
        $req = $this->makeRequest($requester);
        $this->offer($req, $donor);
        $db = $this->scalar('SELECT DATABASE()');

        // another connection is busy verifying the same donor
        $other = new mysqli(DB_HOST, DB_USER, DB_PASS, $db);
        $other->begin_transaction();
        bc_lock_donor($other, $donor);

        self::$conn->query('SET SESSION innodb_lock_wait_timeout = 1');
        try {
            $res = bc_complete_request(self::$conn, $req, $requester, $donor);
        } finally {
            $other->rollback();
            $other->close();
            self::$conn->query('SET SESSION innodb_lock_wait_timeout = 50');
        }
        $this->assertFalse($res['success']);
        $this->assertSame(0, (int)$this->scalar('SELECT COUNT(*) FROM donations'));
    }
}
