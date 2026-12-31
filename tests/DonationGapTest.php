<?php
/** Requirement 5: the minimum gap between donations is enforced when a donation is verified. */
final class DonationGapTest extends BcTestCase
{
    private function scenario(array $donor): array
    {
        $requester = $this->makeUser();
        $donorId = $this->makeUser($donor);
        $other = $this->makeUser();
        $req = $this->makeRequest($requester, ['hospital' => 'MAG Osmani']);
        $this->offer($req, $donorId);
        $this->offer($req, $other);
        return [$requester, $donorId, $other, $req];
    }

    public function testDonorWhoGaveTooRecentlyCannotBeVerified(): void
    {
        [$requester, $donor, , $req] = $this->scenario(['gender' => 'Male']);
        $this->addDonation($donor, 30);

        $res = bc_complete_request(self::$conn, $req, $requester, $donor);
        $this->assertFalse($res['success']);
        $this->assertStringContainsString('90 days', $res['message']);
        $this->assertNotEmpty($res['next_eligible']);
        // nothing changed
        $this->assertSame('Pending', $this->scalar("SELECT status FROM blood_requests WHERE id = $req"));
        $this->assertSame(1, (int)$this->scalar("SELECT COUNT(*) FROM donations"));
        $this->assertSame(0, (int)$this->scalar("SELECT COUNT(*) FROM request_responses WHERE status <> 'Pending'"));
    }

    public function testEligibleDonorIsVerifiedAndHistoryUpdated(): void
    {
        [$requester, $donor, $other, $req] = $this->scenario(['gender' => 'Male']);
        $this->addDonation($donor, 91);

        $res = bc_complete_request(self::$conn, $req, $requester, $donor);
        $this->assertTrue($res['success'], $res['message'] ?? '');
        $this->assertSame('Completed', $this->scalar("SELECT status FROM blood_requests WHERE id = $req"));
        $this->assertSame('Confirmed', $this->scalar("SELECT status FROM request_responses WHERE donor_id = $donor"));
        $this->assertSame('Declined', $this->scalar("SELECT status FROM request_responses WHERE donor_id = $other"));
        $this->assertSame(1, (int)$this->scalar("SELECT COUNT(*) FROM donations WHERE request_id = $req AND user_id = $donor"));
        $this->assertSame($this->scalar("SELECT CURDATE()"), $this->scalar("SELECT last_donation FROM users WHERE id = $donor"));

        // ... and the gap now applies to this donor's next request
        $req2 = $this->makeRequest($requester);
        $this->offer($req2, $donor);
        $this->assertFalse(bc_complete_request(self::$conn, $req2, $requester, $donor)['success']);
    }

    public function testFemaleGapIsLonger(): void
    {
        [$requester, $donor, , $req] = $this->scenario(['gender' => 'Female']);
        $this->addDonation($donor, 100);       // OK for men (90), not for women (120)
        $res = bc_complete_request(self::$conn, $req, $requester, $donor);
        $this->assertFalse($res['success']);
        $this->assertStringContainsString('120 days', $res['message']);
    }

    public function testProfileDateCountsButFutureTyposAreIgnored(): void
    {
        [$requester, $donor, , $req] = $this->scenario(['gender' => 'Male', 'last_donation' => date('Y-m-d', strtotime('-10 days'))]);
        $this->assertFalse(bc_donor_eligibility(self::$conn, $donor)['eligible']);

        self::$conn->query("UPDATE users SET last_donation = CURDATE() + INTERVAL 1 YEAR WHERE id = $donor");
        $this->assertTrue(bc_donor_eligibility(self::$conn, $donor)['eligible']);
        $this->assertTrue(bc_complete_request(self::$conn, $req, $requester, $donor)['success']);
    }

    public function testOnlyTheRequesterCanVerifyAndOnlyOnce(): void
    {
        [$requester, $donor, , $req] = $this->scenario([]);
        $stranger = $this->makeUser();
        $res = bc_complete_request(self::$conn, $req, $stranger, $donor);
        $this->assertFalse($res['success']);
        $this->assertSame(403, $res['status']);

        $this->assertTrue(bc_complete_request(self::$conn, $req, $requester, $donor)['success']);
        $this->assertStringContainsString('already completed', bc_complete_request(self::$conn, $req, $requester, $donor)['message']);
    }

    public function testDonorWithoutAnOfferCannotBeConfirmed(): void
    {
        $requester = $this->makeUser();
        $random = $this->makeUser();
        $req = $this->makeRequest($requester);
        $res = bc_complete_request(self::$conn, $req, $requester, $random);
        $this->assertFalse($res['success']);
        $this->assertSame(0, (int)$this->scalar("SELECT COUNT(*) FROM donations"));
    }


    public function testManualLogRespectsGap(): void
    {
        $id = $this->makeUser();
        $this->assertTrue(bc_log_donation(self::$conn, $id, 'A')['success']);
        $this->assertFalse(bc_log_donation(self::$conn, $id, 'B')['success']);
    }
}
