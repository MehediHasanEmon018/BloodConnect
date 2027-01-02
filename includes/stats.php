<?php
// Live aggregate numbers shown on the site (replaces the old hard-coded display values).

/** Request overview: total / pending / matched / completed.
 *  Matched = still open but at least one donor has offered. Pending = open with no offers yet. */
function bc_request_stats(mysqli $conn): array {
    $row = $conn->query(
        "SELECT COUNT(*) AS total,
                SUM(CASE WHEN br.status = 'Completed' THEN 1 ELSE 0 END) AS completed,
                SUM(CASE WHEN br.status <> 'Completed' AND (
                        br.status = 'Matched' OR EXISTS (
                            SELECT 1 FROM request_responses rr
                            WHERE rr.request_id = br.id AND rr.status <> 'Declined'))
                    THEN 1 ELSE 0 END) AS matched
         FROM blood_requests br"
    )->fetch_assoc();

    $total     = (int)$row['total'];
    $completed = (int)$row['completed'];
    $matched   = (int)$row['matched'];
    return [
        'total'     => $total,
        'pending'   => $total - $completed - $matched,
        'matched'   => $matched,
        'completed' => $completed,
    ];
}

/** Network-wide counters for the Hospitals page and the stats API. */
function bc_network_stats(mysqli $conn): array {
    $one = function (string $sql) use ($conn): int {
        $r = $conn->query($sql);
        return $r ? (int)$r->fetch_row()[0] : 0;
    };
    return [
        'hospitals'            => $one("SELECT COUNT(*) FROM hospitals"),
        'active_requests'      => $one("SELECT COUNT(*) FROM blood_requests WHERE status <> 'Completed'"),
        'completed_requests'   => $one("SELECT COUNT(*) FROM blood_requests WHERE status = 'Completed'"),
        'registered_donors'    => $one("SELECT COUNT(*) FROM users"),
        'available_donors'     => $one("SELECT COUNT(*) FROM users WHERE available_to_donate = 1"),
        'successful_donations' => $one("SELECT COUNT(*) FROM donations WHERE status = 'Completed' AND verified = 1"),
    ];
}

/** Summary boxes on emergency-requests.php (counted in SQL, not from the capped post list). */
function bc_emergency_stats(mysqli $conn): array {
    $one = fn(string $sql): int => (int)$conn->query($sql)->fetch_row()[0];
    return [
        'active'    => $one("SELECT COUNT(*) FROM posts WHERE emergency = 1"),
        'donors'    => $one("SELECT COUNT(*) FROM users"),
        'posts'     => $one("SELECT COUNT(*) FROM posts"),
        'completed' => $one("SELECT COUNT(*) FROM blood_requests WHERE status = 'Completed'"),
    ];
}

/** The four headline numbers on index.php / home.php. */
function bc_home_stats(mysqli $conn): array {
    $one = function (string $sql) use ($conn): int {
        $r = $conn->query($sql);
        return $r ? (int)$r->fetch_row()[0] : 0;
    };
    return [
        'users'         => $one("SELECT COUNT(*) FROM users"),
        'requests'      => $one("SELECT COUNT(*) FROM blood_requests"),
        'donations'     => $one("SELECT COUNT(*) FROM donations WHERE status = 'Completed' AND verified = 1"),
        'hospitalCount' => $one("SELECT COUNT(*) FROM hospitals"),
    ];
}

const BC_BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

/**
 * Live "blood inventory" per group, straight from SQL aggregates:
 *  - available: donors who switched "Available to donate" on
 *  - eligible:  of those, how many are past the minimum donation gap today
 *               (same rule as includes/donation_rules.php: 90 days male, 120 otherwise)
 *  - open_requests / units_needed: open "Blood Request" rows for that group
 * @return array<string, array{available:int, eligible:int, open_requests:int, units_needed:int}>
 */
function bc_inventory(mysqli $conn): array {
    require_once __DIR__ . '/donation_rules.php';
    $out = [];
    foreach (BC_BLOOD_GROUPS as $g) $out[$g] = ['available' => 0, 'eligible' => 0, 'open_requests' => 0, 'units_needed' => 0];

    $male = (int)DONATION_GAP_DAYS_MALE;
    $other = (int)DONATION_GAP_DAYS_FEMALE;
    $donors = $conn->query(
        "SELECT x.blood_group,
                COUNT(*) AS available,
                SUM(CASE WHEN x.last_date IS NULL
                           OR x.last_date <= CURDATE() - INTERVAL (CASE WHEN x.gender = 'Male' THEN $male ELSE $other END) DAY
                         THEN 1 ELSE 0 END) AS eligible
         FROM (
             SELECT u.blood_group, u.gender,
                    NULLIF(GREATEST(
                        COALESCE(CASE WHEN u.last_donation <= CURDATE() THEN u.last_donation END, '1000-01-01'),
                        COALESCE(d.last_done, '1000-01-01')
                    ), '1000-01-01') AS last_date
             FROM users u
             LEFT JOIN (SELECT user_id, MAX(donation_date) AS last_done
                        FROM donations WHERE status = 'Completed' AND donation_date <= CURDATE()
                        GROUP BY user_id) d ON d.user_id = u.id
             WHERE u.available_to_donate = 1
         ) x
         GROUP BY x.blood_group"
    );
    while ($donors && ($r = $donors->fetch_assoc())) {
        if (!isset($out[$r['blood_group']])) continue;
        $out[$r['blood_group']]['available'] = (int)$r['available'];
        $out[$r['blood_group']]['eligible']  = (int)$r['eligible'];
    }

    $req = $conn->query(
        "SELECT blood_group, COUNT(*) AS n, COALESCE(SUM(units), 0) AS units
         FROM blood_requests
         WHERE status <> 'Completed' AND type = 'Blood Request'
         GROUP BY blood_group"
    );
    while ($req && ($r = $req->fetch_assoc())) {
        if (!isset($out[$r['blood_group']])) continue;
        $out[$r['blood_group']]['open_requests'] = (int)$r['n'];
        $out[$r['blood_group']]['units_needed']  = (int)$r['units'];
    }
    return $out;
}

/**
 * Partner hospitals from the database with live per-hospital numbers
 * (requests are matched by hospital_id, or by name for older free-text rows).
 */
function bc_hospital_cards(mysqli $conn): array {
    require_once __DIR__ . '/uploads.php';
    $rows = $conn->query(
        "SELECT h.*,
            (SELECT COUNT(*) FROM blood_requests br
              WHERE br.status <> 'Completed' AND (br.hospital_id = h.id OR (br.hospital_id IS NULL AND br.hospital = h.name))) AS active_requests,
            (SELECT COUNT(*) FROM donations d LEFT JOIN blood_requests br ON br.id = d.request_id
              WHERE d.status = 'Completed' AND d.verified = 1 AND (br.hospital_id = h.id OR d.hospital = h.name)) AS donations
         FROM hospitals h ORDER BY h.name ASC"
    );
    $out = [];
    while ($rows && ($h = $rows->fetch_assoc())) {
        $out[] = [
            'id'             => (int)$h['id'],
            'name'           => $h['name'],
            'location'       => $h['location'],
            'type'           => $h['type'],
            'status'         => preg_replace('/[^a-z0-9_-]/i', '', (string)$h['status']) ?: 'open',
            'statusLabel'    => $h['status_label'],
            'rating'         => $h['rating'],
            'desc'           => (string)$h['description'],
            'bloodGroups'    => array_values(array_filter(array_map('trim', explode(',', (string)$h['blood_groups'])))),
            'phone'          => $h['phone'],
            'photo'          => bc_media_url($h['photo'], 'images/user.png'),
            'lat'            => $h['lat'] !== null ? (float)$h['lat'] : null,
            'lng'            => $h['lng'] !== null ? (float)$h['lng'] : null,
            'activeRequests' => (int)$h['active_requests'],
            'donations'      => (int)$h['donations'],
        ];
    }
    return $out;
}
