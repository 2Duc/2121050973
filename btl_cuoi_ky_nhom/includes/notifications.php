<?php

declare(strict_types=1);

function create_notification(int $userId, string $type, string $message, ?string $link = null): void
{
    global $pdo;

    $allowedTypes = [
        'project_created',
        'project_updated',
        'task_created',
        'task_updated',
        'task_assigned',
        'task_status_changed',
        'comment_added',
        'deadline_warning',
        'added_to_project',
        'role_changed',
    ];

    if (!in_array($type, $allowedTypes, true)) {
        throw new InvalidArgumentException('Loại thông báo không hợp lệ.');
    }


   $statement = $pdo->prepare(
    'INSERT INTO notifications (user_id, type, message, link, is_read)
     VALUES (?, ?, ?, ?, 0)'
);
$statement->execute([$userId, $type, $message, $link]);

    $statement = $pdo->prepare(
        'INSERT INTO notifications (user_id, type, message, link, is_read)
         VALUES (?, ?, ?, ?, 0)'
    );
    $statement->execute([$userId, $type, $message, $link]);

}

function notify_project_members(
    int $projectId,
    string $type,
    string $message,
    ?string $link = null,
    ?int $exceptUserId = null
): void {
    global $pdo;

    $statement = $pdo->prepare(
        'SELECT user_id FROM project_members WHERE project_id = ?'
    );
    $statement->execute([$projectId]);

    foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $memberId) {
        $memberId = (int) $memberId;
        if ($memberId !== $exceptUserId) {
            create_notification($memberId, $type, $message, $link);
        }
    }
}

function count_unread(int $userId): int
{
    global $pdo;

    $statement = $pdo->prepare(
        'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0'
    );
    $statement->execute([$userId]);

    return (int) $statement->fetchColumn();
}
