<?php
// Minimum gap between two donations. Edit these numbers if your blood bank uses other rules.
define('DONATION_GAP_DAYS_MALE',   90);    // 3 months
define('DONATION_GAP_DAYS_FEMALE', 120);   // 4 months (also used for "Other")

function bc_donation_gap_days(?string $gender): int {
    return strcasecmp(trim((string)$gender), 'Male') === 0 ? DONATION_GAP_DAYS_MALE : DONATION_GAP_DAYS_FEMALE;
}

/**
 * Can this user donate again today?
 * The last donation is the later of: the date they entered on their profile,
 * and their latest completed donation recorded on the site.
 *
 * @return array{eligible:bool, message:string, last_donation:?string, next_eligible:?string, gap_days:int}
 */
function bc_donor_eligibility(mysqli $conn, int $donorId): array {
    $s = $conn->prepare("SELECT name, gender, last_donation FROM users WHERE id = ?");
    $s->bind_param("i", $donorId);
    $s->execute();
    $u = $s->get_result()->fetch_assoc();
    $s->close();

    if (!$u) {
        return ['eligible' => false, 'message' => 'Donor account not found.', 'last_donation' => null, 'next_eligible' => null, 'gap_days' => 0];
    }

    $d = $conn->prepare("SELECT MAX(donation_date) FROM donations WHERE user_id = ? AND status = 'Completed'");
    $d->bind_param("i", $donorId);
    $d->execute();
    $recorded = $d->get_result()->fetch_row()[0];
    $d->close();

    $todayStr = $conn->query("SELECT CURDATE()")->fetch_row()[0];
    $today    = new DateTimeImmutable($todayStr);

    // ignore empty / zero / future dates (a typo like next year must not lock someone out)
    $valid = function ($v) use ($todayStr) {
        return ($v && $v !== '0000-00-00' && $v <= $todayStr) ? $v : null;
    };
    $candidates = array_filter([$valid($u['last_donation']), $valid($recorded)]);
    $last = $candidates ? max($candidates) : null;
    $gap  = bc_donation_gap_days($u['gender']);

    if (!$last) {
        return ['eligible' => true, 'message' => '', 'last_donation' => null, 'next_eligible' => null, 'gap_days' => $gap];
    }

    $next = (new DateTimeImmutable($last))->modify("+$gap days");
    if ($today >= $next) {
        return ['eligible' => true, 'message' => '', 'last_donation' => $last, 'next_eligible' => $next->format('Y-m-d'), 'gap_days' => $gap];
    }

    return [
        'eligible'      => false,
        'message'       => $u['name'] . " last donated on " . (new DateTimeImmutable($last))->format('d M Y') . ". A donor must wait " . $gap
                         . " days between donations, so they can donate again from " . $next->format('d M Y') . ".",
        'last_donation' => $last,
        'next_eligible' => $next->format('Y-m-d'),
        'gap_days'      => $gap,
    ];
}


/**
 * Verify a donation: the requester confirms one donor on their own request.
 * Enforces ownership, the "already completed" check and the minimum donation gap,
 * then confirms the donor, declines the others, completes the request and records the donation.
 * Used by api/request_complete.php and by the PHPUnit tests.
 *
 * @return array{success:bool, message?:string, status?:int, next_eligible?:?string}
 */
function bc_complete_request(mysqli $conn, int $requestId, int $requesterId, int $donorId): array {
    $conn->begin_transaction();
    try {
        // lock the request row so two clicks / two tabs can't complete it twice
        $req = $conn->prepare("SELECT requester_id, hospital, blood_group, status FROM blood_requests WHERE id = ? FOR UPDATE");
        $req->bind_param("i", $requestId);
        $req->execute();
        $request = $req->get_result()->fetch_assoc();
        $req->close();

        if (!$request) { $conn->rollback(); return ['success' => false, 'message' => "Request not found."]; }
        if ((int)$request['requester_id'] !== $requesterId) { $conn->rollback(); return ['success' => false, 'message' => "Not your request.", 'status' => 403]; }
        if ($request['status'] === 'Completed') { $conn->rollback(); return ['success' => false, 'message' => "This request is already completed."]; }

        // Lock the donor too: two requesters verifying the same donor at the same moment
        // must not both pass the gap check. Keep this before any non-locking SELECT.
        bc_lock_donor($conn, $donorId);

        // Minimum donation gap: refuse to verify a donation from someone who donated too recently.
        $elig = bc_donor_eligibility($conn, $donorId);
        if (!$elig['eligible']) {
            $conn->rollback();
            return ['success' => false, 'message' => $elig['message'], 'next_eligible' => $elig['next_eligible']];
        }

        // Confirm the chosen donor's response, decline the rest.
        $confirm = $conn->prepare("UPDATE request_responses SET status='Confirmed' WHERE request_id=? AND donor_id=?");
        $confirm->bind_param("ii", $requestId, $donorId);
        $confirm->execute();
        $touched = $confirm->affected_rows;
        $confirm->close();
        if ($touched === 0) {
            $conn->rollback();
            return ['success' => false, 'message' => "That donor has no active offer on this request."];
        }

        $decline = $conn->prepare("UPDATE request_responses SET status='Declined' WHERE request_id=? AND donor_id!=?");
        $decline->bind_param("ii", $requestId, $donorId);
        $decline->execute();
        $decline->close();

        $updateReq = $conn->prepare("UPDATE blood_requests SET status='Completed' WHERE id=?");
        $updateReq->bind_param("i", $requestId);
        $updateReq->execute();
        $updateReq->close();

        // This is the single source of truth for "Successful Donations".
        // verified = 1: confirmed by a requester, so the donor can never delete it (even if the request is removed).
        $ins = $conn->prepare("INSERT INTO donations (user_id, request_id, hospital, blood_group, donation_date, status, verified) VALUES (?,?,?,?,CURDATE(),'Completed',1)");
        $ins->bind_param("iiss", $donorId, $requestId, $request['hospital'], $request['blood_group']);
        $ins->execute();
        $ins->close();

        // keep the donor's profile in sync so the gap also applies to their next request
        $lastUp = $conn->prepare("UPDATE users SET last_donation = CURDATE() WHERE id = ?");
        $lastUp->bind_param("i", $donorId);
        $lastUp->execute();
        $lastUp->close();

        $conn->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('[BloodConnect] request_complete failed: ' . $e->getMessage());
        return ['success' => false, 'message' => "Could not complete this request. Please try again.", 'status' => 500];
    }
}

/** Row lock on the donor, held until the current transaction ends. */
function bc_lock_donor(mysqli $conn, int $donorId): void {
    $s = $conn->prepare("SELECT id FROM users WHERE id = ? FOR UPDATE");
    $s->bind_param("i", $donorId);
    $s->execute();
    $s->get_result()->free();
    $s->close();
}

/** Self-reported donation: saved only if the minimum gap has passed. */
function bc_log_donation(mysqli $conn, int $userId, string $hospital): array {
    $conn->begin_transaction();
    try {
        bc_lock_donor($conn, $userId);   // a double click must not log two donations
        $elig = bc_donor_eligibility($conn, $userId);
        if (!$elig['eligible']) {
            $conn->rollback();
            return ['success' => false, 'message' => $elig['message']];
        }

        $s = $conn->prepare("INSERT INTO donations (user_id, hospital, blood_group, donation_date, status)
                             SELECT id, ?, blood_group, CURDATE(), 'Completed' FROM users WHERE id = ?");
        $s->bind_param("si", $hospital, $userId);
        $s->execute();
        $id = $s->insert_id;
        $s->close();
        $conn->commit();
        return ['success' => true, 'id' => $id];
    } catch (Throwable $e) {
        $conn->rollback();
        error_log('[BloodConnect] log donation failed: ' . $e->getMessage());
        return ['success' => false, 'message' => "Could not save the donation. Please try again."];
    }
}

/** Only self-reported rows can be deleted; verified donations stay (they drive the gap). */
function bc_delete_donation(mysqli $conn, int $donationId, int $userId): bool {
    $s = $conn->prepare("DELETE FROM donations WHERE id = ? AND user_id = ? AND request_id IS NULL AND verified = 0");
    $s->bind_param("ii", $donationId, $userId);
    $s->execute();
    return $s->affected_rows > 0;
}

/** Offer to donate. A donor still inside the minimum gap is told so straight away. */
function bc_offer_donation(mysqli $conn, int $requestId, int $donorId): array {
    $req = $conn->prepare("SELECT requester_id, status FROM blood_requests WHERE id = ?");
    $req->bind_param("i", $requestId);
    $req->execute();
    $row = $req->get_result()->fetch_assoc();
    $req->close();

    if (!$row) return ['success' => false, 'message' => "Request not found."];
    if ((int)$row['requester_id'] === $donorId) return ['success' => false, 'message' => "You cannot offer on your own request."];
    if ($row['status'] === 'Completed') return ['success' => false, 'message' => "This request is no longer open."];

    $elig = bc_donor_eligibility($conn, $donorId);
    if (!$elig['eligible']) {
        return ['success' => false, 'message' => "You donated recently. You can offer again from "
              . (new DateTimeImmutable($elig['next_eligible']))->format('d M Y') . "."];
    }

    $s = $conn->prepare("INSERT INTO request_responses (request_id, donor_id, status) VALUES (?,?,'Pending')
                         ON DUPLICATE KEY UPDATE status='Pending'");
    $s->bind_param("ii", $requestId, $donorId);
    $s->execute();
    $s->close();
    return ['success' => true];
}
