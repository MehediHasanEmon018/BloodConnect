<?php
// Admin panel data layer: validation + CRUD for users, hospitals and blood requests.
// The admin/*.php pages only render forms and call these; the PHPUnit tests call them directly.
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/account.php';

const BC_ROLES = ['user', 'admin'];
const BC_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
const BC_REQUEST_STATUSES = ['Pending', 'Matched', 'Completed'];
const BC_REQUEST_TYPES = ['Blood Request', 'Blood Available'];

function bc_admin_count_admins(mysqli $conn, ?int $excludeId = null): int {
    $ex = (int)$excludeId;
    return (int)$conn->query("SELECT COUNT(*) FROM users WHERE role = 'admin' AND id <> $ex")->fetch_row()[0];
}

function bc_valid_date(?string $d): bool {
    if (!$d || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return false;
    [$y, $m, $day] = array_map('intval', explode('-', $d));
    return checkdate($m, $day, $y);
}

// ============================================================ users

/**
 * Create ($id = null) or update a user.
 * @return array{0:bool,1:int|string} [ok, user id | error message]
 */
function bc_admin_user_save(mysqli $conn, array $in, ?int $id, int $actorId): array {
    $f = fn($k, $d = '') => trim((string)($in[$k] ?? $d));
    $name = $f('name'); $email = strtolower($f('email')); $phone = $f('phone');
    $bg = $f('blood_group'); $gender = $f('gender'); $dob = $f('dob');
    $division = $f('division'); $district = $f('district');
    $last = $f('last_donation') ?: null;
    $role = $f('role', 'user');
    $avail = !empty($in['available_to_donate']) ? 1 : 0;
    $password = (string)($in['password'] ?? '');

    if ($name === '' || $email === '' || $phone === '')   return [false, 'Name, e-mail and phone are required.'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))        return [false, 'Invalid e-mail address.'];
    if (!in_array($bg, BC_GROUPS, true))                   return [false, 'Choose a valid blood group.'];
    if (!in_array($gender, ['Male', 'Female', 'Other'], true)) return [false, 'Choose a gender.'];
    if (!bc_valid_date($dob))                              return [false, 'Date of birth is required (YYYY-MM-DD).'];
    if ($last !== null && !bc_valid_date($last))           return [false, 'Last donation must be a valid date.'];
    if ($division === '' || $district === '')              return [false, 'Division and district are required.'];
    if (!in_array($role, BC_ROLES, true))                  return [false, 'Invalid role.'];
    if ($id === null && strlen($password) < 8)             return [false, 'A new account needs a password of at least 8 characters.'];
    if ($id !== null && $password !== '' && strlen($password) < 8) return [false, 'Password must be at least 8 characters.'];

    $dup = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
    $checkId = (int)$id;
    $dup->bind_param("si", $email, $checkId);
    $dup->execute();
    if ($dup->get_result()->num_rows > 0) return [false, 'Another account already uses that e-mail.'];
    $dup->close();

    if ($id !== null) {
        $cur = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $cur->bind_param("i", $id);
        $cur->execute();
        $row = $cur->get_result()->fetch_assoc();
        $cur->close();
        if (!$row) return [false, 'User not found.'];
        // never leave the site without an admin, and don't lock yourself out
        if ($row['role'] === 'admin' && $role !== 'admin' && bc_admin_count_admins($conn, $id) === 0) return [false, 'This is the last admin - promote someone else first.'];
        if ($id === $actorId && $role !== 'admin') return [false, 'You cannot remove your own admin role.'];

        $s = $conn->prepare("UPDATE users SET name=?, email=?, phone=?, blood_group=?, gender=?, dob=?, division=?, district=?,
                             last_donation=?, role=?, available_to_donate=? WHERE id=?");
        $s->bind_param("ssssssssssii", $name, $email, $phone, $bg, $gender, $dob, $division, $district, $last, $role, $avail, $id);
        $s->execute();
        $s->close();
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $p = $conn->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $p->bind_param("si", $hash, $id);
            $p->execute();
            $p->close();
        }
        return [true, $id];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $s = $conn->prepare("INSERT INTO users (name, email, phone, password_hash, blood_group, gender, dob, division, district, last_donation, role, available_to_donate)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $s->bind_param("sssssssssssi", $name, $email, $phone, $hash, $bg, $gender, $dob, $division, $district, $last, $role, $avail);
    $s->execute();
    $newId = $s->insert_id;
    $s->close();
    return [true, $newId];
}

/** @return array{0:bool,1:string} */
function bc_admin_user_delete(mysqli $conn, int $id, int $actorId): array {
    if ($id === $actorId) return [false, 'You cannot delete your own account from the admin panel.'];
    $s = $conn->prepare("SELECT email, role FROM users WHERE id = ?");
    $s->bind_param("i", $id);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
    if (!$row) return [false, 'User not found.'];
    if ($row['role'] === 'admin' && bc_admin_count_admins($conn, $id) === 0) {
        return [false, 'This is the last admin.'];
    }
    bc_delete_user($conn, $id);
    return [true, 'User deleted.'];
}

// ============================================================ hospitals

/** @return array{0:bool,1:int|string} */
function bc_admin_hospital_save(mysqli $conn, array $in, ?int $id, int $actorId, ?string $newPhotoPath = null): array {
    $f = fn($k, $d = '') => trim((string)($in[$k] ?? $d));
    $name = $f('name'); $location = $f('location'); $type = $f('type');
    $status = $f('status', 'open'); $label = $f('status_label', 'Open'); $rating = $f('rating');
    $desc = $f('description'); $phone = $f('phone');
    $groups = $in['blood_groups'] ?? [];
    if (is_string($groups)) $groups = explode(',', $groups);
    $groups = array_values(array_intersect(BC_GROUPS, array_map('trim', (array)$groups)));
    $lat = $f('lat') === '' ? null : (float)$f('lat');
    $lng = $f('lng') === '' ? null : (float)$f('lng');

    if ($name === '' || mb_strlen($name) > 150)                 return [false, 'Hospital name is required (max 150 characters).'];
    if (!in_array($type, ['Government', 'Private', ''], true))  return [false, 'Type must be Government or Private.'];
    if (!in_array($status, ['open', 'emergency', 'closed'], true)) return [false, 'Invalid status.'];
    if ($rating !== '' && (!is_numeric($rating) || $rating < 0 || $rating > 5)) return [false, 'Rating must be between 0 and 5.'];
    if (($lat === null) !== ($lng === null))                     return [false, 'Give both latitude and longitude, or neither.'];
    if ($lat !== null && ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180)) return [false, 'Coordinates are out of range.'];
    if ($phone !== '') {
        $digits = preg_replace('/^tel:/i', '', $phone);
        if (!preg_match('/^[+\d\s()-]{3,30}$/', $digits)) return [false, 'Phone may contain only digits, spaces, + ( ) -.'];
        $phone = 'tel:' . $digits;
    }
    $groupStr = implode(',', $groups);

    if ($id !== null) {
        $old = $conn->prepare("SELECT photo FROM hospitals WHERE id = ?");
        $old->bind_param("i", $id);
        $old->execute();
        $oldRow = $old->get_result()->fetch_assoc();
        $old->close();
        if (!$oldRow) return [false, 'Hospital not found.'];
        $photo = $newPhotoPath ?? $oldRow['photo'];
        $s = $conn->prepare("UPDATE hospitals SET name=?, location=?, type=?, status=?, status_label=?, rating=?, description=?, blood_groups=?, phone=?, photo=?, lat=?, lng=? WHERE id=?");
        $s->bind_param("ssssssssssddi", $name, $location, $type, $status, $label, $rating, $desc, $groupStr, $phone, $photo, $lat, $lng, $id);
        $s->execute();
        $s->close();
        if ($newPhotoPath) bc_delete_upload($oldRow['photo']);
        return [true, $id];
    }
    $photo = $newPhotoPath ?? '';
    $s = $conn->prepare("INSERT INTO hospitals (name, location, type, status, status_label, rating, description, blood_groups, phone, photo, lat, lng) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
    $s->bind_param("ssssssssssdd", $name, $location, $type, $status, $label, $rating, $desc, $groupStr, $phone, $photo, $lat, $lng);
    $s->execute();
    $newId = $s->insert_id;
    $s->close();
    return [true, $newId];
}

function bc_admin_hospital_delete(mysqli $conn, int $id, int $actorId): array {
    $s = $conn->prepare("SELECT name, photo FROM hospitals WHERE id = ?");
    $s->bind_param("i", $id);
    $s->execute();
    $row = $s->get_result()->fetch_assoc();
    $s->close();
    if (!$row) return [false, 'Hospital not found.'];
    $d = $conn->prepare("DELETE FROM hospitals WHERE id = ?");   // blood_requests.hospital_id -> NULL (FK)
    $d->bind_param("i", $id);
    $d->execute();
    $d->close();
    bc_delete_upload($row['photo']);
    return [true, 'Hospital deleted. Requests that pointed to it keep the hospital name.'];
}

// ============================================================ blood requests

/** @return array{0:bool,1:int|string} */
function bc_admin_request_save(mysqli $conn, array $in, ?int $id, int $actorId): array {
    $f = fn($k, $d = '') => trim((string)($in[$k] ?? $d));
    $requesterEmail = strtolower($f('requester_email'));
    $type = $f('type', 'Blood Request'); $patient = $f('patient_name'); $bg = $f('blood_group');
    $units = (int)$f('units', '1'); $hospitalId = (int)$f('hospital_id', '0'); $hospital = $f('hospital');
    $location = $f('location'); $phone = $f('phone'); $urgency = $f('urgency', 'Normal');
    $needed = $f('needed_date'); $notes = $f('notes'); $status = $f('status', 'Pending');

    if (!in_array($type, BC_REQUEST_TYPES, true))       return [false, 'Invalid type.'];
    if (!in_array($bg, BC_GROUPS, true))                return [false, 'Choose a valid blood group.'];
    if ($units < 1 || $units > 20)                      return [false, 'Units must be between 1 and 20.'];
    if (!in_array($status, BC_REQUEST_STATUSES, true))  return [false, 'Invalid status.'];
    if (!bc_valid_date($needed))                        return [false, 'Needed date is required (YYYY-MM-DD).'];
    if ($patient === '' || $location === '' || $phone === '') return [false, 'Patient, location and phone are required.'];
    if (!in_array($urgency, ['Normal', 'Urgent', 'Critical', 'Emergency', ''], true)) return [false, 'Invalid urgency.'];

    $hid = null;
    if ($hospitalId > 0) {
        $h = $conn->prepare("SELECT id, name FROM hospitals WHERE id = ?");
        $h->bind_param("i", $hospitalId);
        $h->execute();
        $hr = $h->get_result()->fetch_assoc();
        $h->close();
        if (!$hr) return [false, 'Selected hospital does not exist.'];
        $hid = (int)$hr['id'];
        $hospital = $hr['name'];
    }
    if ($hospital === '') return [false, 'Pick a partner hospital or type a hospital name.'];

    if ($id === null) {
        $u = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $u->bind_param("s", $requesterEmail);
        $u->execute();
        $requesterId = (int)($u->get_result()->fetch_row()[0] ?? 0);
        $u->close();
        if (!$requesterId) return [false, 'No user with that requester e-mail.'];

        $s = $conn->prepare("INSERT INTO blood_requests (requester_id, type, patient_name, blood_group, units, hospital, hospital_id, location, phone, urgency, needed_date, notes, status)
                             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $s->bind_param("isssisissssss", $requesterId, $type, $patient, $bg, $units, $hospital, $hid, $location, $phone, $urgency, $needed, $notes, $status);
        $s->execute();
        $newId = $s->insert_id;
        $s->close();
        return [true, $newId];
    }

    $chk = $conn->prepare("SELECT id FROM blood_requests WHERE id = ?");
    $chk->bind_param("i", $id);
    $chk->execute();
    if ($chk->get_result()->num_rows === 0) return [false, 'Request not found.'];
    $chk->close();

    $s = $conn->prepare("UPDATE blood_requests SET type=?, patient_name=?, blood_group=?, units=?, hospital=?, hospital_id=?, location=?, phone=?, urgency=?, needed_date=?, notes=?, status=? WHERE id=?");
    $s->bind_param("sssisissssssi", $type, $patient, $bg, $units, $hospital, $hid, $location, $phone, $urgency, $needed, $notes, $status, $id);
    $s->execute();
    $s->close();
    return [true, $id];
}

function bc_admin_request_delete(mysqli $conn, int $id, int $actorId): array {
    $d = $conn->prepare("DELETE FROM blood_requests WHERE id = ?");   // responses cascade; donations keep their row (request_id -> NULL)
    $d->bind_param("i", $id);
    $d->execute();
    $ok = $d->affected_rows > 0;
    $d->close();
    if (!$ok) return [false, 'Request not found.'];
    return [true, 'Request deleted.'];
}

