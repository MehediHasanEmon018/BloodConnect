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
        $ins = $conn->prepare("INSERT INTO donations (user_id, request_id, hospital, blood_group, donation_date, status) VALUES (?,?,?,?,CURDATE(),'Completed')");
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

/** Self-reported donation: saved only if the minimum gap has passed. */
function bc_log_donation(mysqli $conn, int $userId, string $hospital): array {
    $elig = bc_donor_eligibility($conn, $userId);
    if (!$elig['eligible']) return ['success' => false, 'message' => $elig['message']];

    $s = $conn->prepare("INSERT INTO donations (user_id, hospital, blood_group, donation_date, status)
                         SELECT id, ?, blood_group, CURDATE(), 'Completed' FROM users WHERE id = ?");
    $s->bind_param("si", $hospital, $userId);
    $s->execute();
    return ['success' => true, 'id' => $s->insert_id];
}
