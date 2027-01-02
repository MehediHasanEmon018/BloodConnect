<?php
/** Requirement 5: display numbers come from live SQL aggregates. */
final class StatsTest extends BcTestCase
{
    public function testRequestOverviewCountsPendingMatchedCompleted(): void
    {
        $r = $this->makeUser();
        $d = $this->makeUser();
        $this->makeRequest($r);                                    // pending, no offers
        $withOffer = $this->makeRequest($r);
        $this->offer($withOffer, $d);                              // matched (open + offer)
        $declined = $this->makeRequest($r);
        $this->offer($declined, $d, 'Declined');                   // a declined offer doesn't count
        $this->makeRequest($r, ['status' => 'Completed']);

        $this->assertSame(['total' => 4, 'pending' => 2, 'matched' => 1, 'completed' => 1], bc_request_stats(self::$conn));
    }

    public function testInventoryReflectsAvailabilityGapAndOpenRequests(): void
    {
        $fresh = $this->makeUser(['blood_group' => 'A+', 'available_to_donate' => 1, 'gender' => 'Male']);
        $recent = $this->makeUser(['blood_group' => 'A+', 'available_to_donate' => 1, 'gender' => 'Male']);
        $this->addDonation($recent, 10);
        $this->makeUser(['blood_group' => 'B-', 'available_to_donate' => 0]);
        $this->makeUser(['blood_group' => 'O-', 'available_to_donate' => 1, 'gender' => 'Female',
                         'last_donation' => date('Y-m-d', strtotime('-130 days'))]);
        $req = $this->makeUser();
        $this->makeRequest($req, ['blood_group' => 'A+', 'units' => 3]);
        $this->makeRequest($req, ['blood_group' => 'A+', 'units' => 2, 'status' => 'Completed']);
        $this->makeRequest($req, ['blood_group' => 'A+', 'units' => 9, 'type' => 'Blood Available']);

        $inv = bc_inventory(self::$conn);
        $this->assertSame(['available' => 2, 'eligible' => 1, 'open_requests' => 1, 'units_needed' => 3], $inv['A+']);
        $this->assertSame(0, $inv['B-']['available']);
        $this->assertSame(1, $inv['O-']['eligible']);
        $this->assertCount(8, $inv);
    }

    public function testHospitalCardsAndNetworkNumbersAreLive(): void
    {
        $hid = (int)$this->scalar("SELECT id FROM hospitals ORDER BY id LIMIT 1");
        $name = $this->scalar("SELECT name FROM hospitals WHERE id = $hid");
        $u = $this->makeUser(['available_to_donate' => 1]);
        $this->makeRequest($u, ['hospital_id' => $hid, 'hospital' => $name]);
        $done = $this->makeRequest($u, ['hospital_id' => $hid, 'hospital' => $name, 'status' => 'Completed']);
        $this->addDonation($u, 1, $done);

        $card = array_values(array_filter(bc_hospital_cards(self::$conn), fn($c) => $c['id'] === $hid))[0];
        $this->assertSame(1, $card['activeRequests']);
        $this->assertSame(1, $card['donations']);
        $this->assertIsArray($card['bloodGroups']);

        $net = bc_network_stats(self::$conn);
        $this->assertSame(1, $net['active_requests']);
        $this->assertSame(1, $net['completed_requests']);
        $this->assertSame(1, $net['available_donors']);
        $this->assertSame((int)$this->scalar("SELECT COUNT(*) FROM hospitals"), $net['hospitals']);

        // a self-reported donation must not raise the public "successful / verified" numbers
        $this->assertTrue(bc_log_donation(self::$conn, $this->makeUser(), $name)['success']);
        $card = array_values(array_filter(bc_hospital_cards(self::$conn), fn($c) => $c['id'] === $hid))[0];
        $this->assertSame(1, $card['donations']);
        $this->assertSame(1, bc_network_stats(self::$conn)['successful_donations']);

        $home = bc_home_stats(self::$conn);
        $this->assertSame(2, $home['requests']);
        $this->assertSame(1, $home['donations']);
    }

    public function testEmergencySummaryIsLive(): void
    {
        $u = $this->makeUser();
        self::$conn->query("INSERT INTO posts (user_id, post_type, blood_group, location, contact, emergency)
                            VALUES ($u, 'Blood Request', 'A+', 'Sylhet', '0170', 1), ($u, 'Blood Request', 'A+', 'Sylhet', '0170', 0)");
        $this->makeRequest($u, ['status' => 'Completed']);
        $this->assertSame(['active' => 1, 'donors' => 1, 'posts' => 2, 'completed' => 1], bc_emergency_stats(self::$conn));
    }
}
