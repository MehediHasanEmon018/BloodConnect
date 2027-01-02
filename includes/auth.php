<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/uploads.php';

// log out sessions that were opened before the last password change
bc_session_check($conn);

// CSRF: every state-changing request (POST/PUT/PATCH/DELETE) must carry the session token
// (sent automatically by assets/js/security.js, or the hidden field in admin forms).
if (PHP_SAPI !== 'cli') bc_csrf_enforce();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Redirect to login if not authenticated. Call at the top of any protected page.
function requireLogin() {
    if (!isLoggedIn()) {
        $inAdmin = strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/admin/') !== false;
        header("Location: " . ($inAdmin ? '../' : '') . "Login.php");
        exit;
    }
}

// Is the logged-in user an admin? (read from the database, so a demotion applies immediately)
function isAdmin(): bool {
    global $conn;
    static $admin = null;
    if (!isLoggedIn()) return false;
    if ($admin === null) {
        $s = $conn->prepare("SELECT role FROM users WHERE id = ?");
        $s->bind_param("i", $_SESSION['user_id']);
        $s->execute();
        $admin = ($s->get_result()->fetch_row()[0] ?? '') === 'admin';
        $s->close();
        $_SESSION['role'] = $admin ? 'admin' : 'user';
    }
    return $admin;
}

function requireAdmin(): void {
    requireLogin();
    if (!isAdmin()) {
        http_response_code(403);
        exit('<!doctype html><meta charset="utf-8"><title>Forbidden</title><p style="font-family:sans-serif">Admins only. <a href="../home.php">Back to the site</a></p>');
    }
}

// Fetch the full current user row (without password_hash), or null.
// photo / cover_image are returned as browser-ready URLs (media.php for uploaded files).
function getCurrentUser($conn) {
    if (!isLoggedIn()) return null;
    $stmt = $conn->prepare("SELECT id, name, email, phone, blood_group, gender, dob, division, district,
        last_donation, photo, available_to_donate, cover_image, postal_code, country, address, weight,
        availability, emergency_contact, bio, facebook, linkedin, instagram, website,
        email_notification, sms_notification, emergency_notification,
        show_email, show_phone, show_location, reliability, role, created_at
        FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    if ($user) {
        $user['photo']       = bc_media_url($user['photo'], 'images/user.png');
        $user['cover_image'] = bc_media_url($user['cover_image'], '');
    }
    return $user;
}

// Escape output for safe HTML rendering (fixes the XSS issue in donor/post rendering).
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
