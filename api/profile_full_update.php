<?php
require_once __DIR__ . '/../includes/auth.php';
header('Content-Type: application/json');
if (!isLoggedIn()) { http_response_code(401); exit(json_encode(["success" => false])); }

$userId = $_SESSION['user_id'];

function f($key, $default = '') {
    return trim($_POST[$key] ?? $default);
}

$name        = f('fullName');
$email       = strtolower(f('email'));
$phone       = f('phone');
$bloodGroup  = f('bloodGroup');
$dob         = f('dob') ?: null;
$gender      = f('gender');
$city        = f('city');       // stored in `division`
$district    = f('district');
$postalCode  = f('postalCode');
$country     = f('country', 'Bangladesh');
$address     = f('address');
$weight      = f('weight');
$lastDonation = f('lastDonation') ?: null;
$availability = f('availability');
$emergencyContact = f('emergencyContact');
$bio         = f('bio');
$facebook    = f('facebook');
$linkedin    = f('linkedin');
$instagram   = f('instagram');
$website     = f('website');

$emailNotif = isset($_POST['emailNotification']) ? 1 : 0;
$smsNotif   = isset($_POST['smsNotification']) ? 1 : 0;
$emergNotif = isset($_POST['emergencyNotification']) ? 1 : 0;
$showEmail  = isset($_POST['showEmail']) ? 1 : 0;
$showPhone  = isset($_POST['showPhone']) ? 1 : 0;
$showLoc    = isset($_POST['showLocation']) ? 1 : 0;
$availableToDonate = isset($_POST['availableToDonate']) ? 1 : 0;


if (!$name || !$email || !$phone) {
    exit(json_encode(["success" => false, "message" => "Name, email and phone are required."]));
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit(json_encode(["success" => false, "message" => "Invalid email address."]));
}

$old = $conn->prepare("SELECT photo, cover_image FROM users WHERE id = ?");
$old->bind_param("i", $userId);
$old->execute();
$oldImages = $old->get_result()->fetch_assoc();
$old->close();

// prevent switching to an email already used by someone else
$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
$stmt->bind_param("si", $email, $userId);
$stmt->execute();
if ($stmt->get_result()->num_rows > 0) {
    exit(json_encode(["success" => false, "message" => "That email is already in use by another account."]));
}

// Images (file upload or base64 data URL): resized, saved under uploads/, only the path is stored.
// Any other value (e.g. the current photo URL sent back unchanged) means "no new image".
[$okP, $profileImage] = bc_image_from_request('profileImage', 'avatars');
if (!$okP) exit(json_encode(["success" => false, "message" => "Profile photo: " . $profileImage]));
[$okC, $coverImage] = bc_image_from_request('coverImage', 'covers');
if (!$okC) {
    bc_delete_upload($profileImage);   // do not leave the new avatar behind
    exit(json_encode(["success" => false, "message" => "Cover image: " . $coverImage]));
}

$sql = "UPDATE users SET name=?, email=?, phone=?, blood_group=?, dob=?, gender=?, division=?, district=?,
        postal_code=?, country=?, address=?, weight=?, last_donation=?, availability=?, emergency_contact=?,
        bio=?, facebook=?, linkedin=?, instagram=?, website=?,
        email_notification=?, sms_notification=?, emergency_notification=?, show_email=?, show_phone=?, show_location=?,
        available_to_donate=?";
$types = "ssssssssssssssssssssiiiiiii";

$params = [
    $name, $email, $phone, $bloodGroup, $dob, $gender, $city, $district,
    $postalCode, $country, $address, $weight, $lastDonation, $availability, $emergencyContact,
    $bio, $facebook, $linkedin, $instagram, $website,
    $emailNotif, $smsNotif, $emergNotif, $showEmail, $showPhone, $showLoc, $availableToDonate
];

if ($profileImage) { $sql .= ", photo=?"; $types .= "s"; $params[] = $profileImage; }
if ($coverImage)   { $sql .= ", cover_image=?"; $types .= "s"; $params[] = $coverImage; }

$sql .= " WHERE id=?";
$types .= "i";
$params[] = $userId;

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);

try {
    $saved = $stmt->execute();
} catch (mysqli_sql_exception $e) {
    $saved = false;               // still remove the new files below
}
if (!$saved) {
    bc_delete_upload($profileImage);
    bc_delete_upload($coverImage);
    http_response_code(500);
    exit(json_encode(["success" => false, "message" => "Update failed: " . $conn->error]));
}
// remove the files the new uploads replaced
if ($profileImage) bc_delete_upload($oldImages['photo'] ?? null);
if ($coverImage)   bc_delete_upload($oldImages['cover_image'] ?? null);

// Keep the donors list in sync with the "Available to Donate" toggle.
// We tag the auto-created listing with a fixed marker description so this
// never touches real posts the user made from Create Post.
$syncMarker = "Available to donate blood. (auto-listed from profile)";

$existing = $conn->prepare("SELECT id FROM posts WHERE user_id = ? AND description = ? LIMIT 1");
$existing->bind_param("is", $userId, $syncMarker);
$existing->execute();
$existingRow = $existing->get_result()->fetch_assoc();

if ($availableToDonate) {

    $locationVal = trim($city . ($city && $district ? ', ' : '') . $district);

    if ($existingRow) {
        $upd = $conn->prepare("UPDATE posts SET blood_group=?, location=?, contact=? WHERE id=?");
        $upd->bind_param("sssi", $bloodGroup, $locationVal, $phone, $existingRow['id']);
        $upd->execute();
    } else {
        $postType = "Blood Available";
        $hospitalVal = "";
        $urgencyVal = "Normal";
        $ins = $conn->prepare("INSERT INTO posts (user_id, post_type, blood_group, hospital, location, contact, urgency, description, emergency) VALUES (?,?,?,?,?,?,?,?,0)");
        $ins->bind_param("isssssss", $userId, $postType, $bloodGroup, $hospitalVal, $locationVal, $phone, $urgencyVal, $syncMarker);
        $ins->execute();
    }

} else if ($existingRow) {
    $del = $conn->prepare("DELETE FROM posts WHERE id = ?");
    $del->bind_param("i", $existingRow['id']);
    $del->execute();
}

echo json_encode(["success" => true]);
