<?php
require_once __DIR__.'/PortalNotices.php';

function bl_notifications_db_now(mysqli $conn): string {
    return $conn->query("SELECT DATE_FORMAT(NOW(),'%Y-%m-%d %H:%i:%s')")->fetch_row()[0];
}
function bl_notifications_total(mysqli $conn, string $role, int $id): int {
    bl_notice_reminders($conn,$role,$id);
    return (int)$conn->execute_query(
        'SELECT COUNT(*)'.bl_notice_scope($role).' AND n.read_at IS NULL', [$id]
    )->fetch_row()[0];
}
