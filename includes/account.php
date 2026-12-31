<?php
// Deleting an account also removes the files it owns (rows go away through ON DELETE CASCADE).
// Used by api/account_delete.php and by the admin panel.

/** @return string[] stored upload paths that belong to this user's rows */
function bc_user_upload_paths(mysqli $conn, int $userId): array {
    $paths = [];
    $queries = [
        "SELECT photo FROM users WHERE id = ?",
        "SELECT cover_image FROM users WHERE id = ?",
        "SELECT image FROM posts WHERE user_id = ? AND image IS NOT NULL",
        "SELECT image FROM messages WHERE (sender_id = ? OR receiver_id = ?) AND image IS NOT NULL",
    ];
    foreach ($queries as $sql) {
        $s = $conn->prepare($sql);
        if (substr_count($sql, '?') === 2) $s->bind_param("ii", $userId, $userId);
        else                                $s->bind_param("i", $userId);
        $s->execute();
        foreach ($s->get_result()->fetch_all(MYSQLI_NUM) as [$p]) if (bc_is_upload_path($p)) $paths[] = $p;
        $s->close();
    }
    return array_values(array_unique($paths));
}

function bc_delete_user(mysqli $conn, int $userId): bool {
    $files = bc_user_upload_paths($conn, $userId);
    $s = $conn->prepare("DELETE FROM users WHERE id = ?");
    $s->bind_param("i", $userId);
    $s->execute();
    $ok = $s->affected_rows > 0;
    $s->close();
    if ($ok) foreach ($files as $f) bc_delete_upload($f);
    return $ok;
}
