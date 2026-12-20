<?php

declare(strict_types=1);

function create_notification(int $userId, string $type, string $message, ?string $link = null): void
{
    global $pdo;

    $allowedTypes = [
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
        'INSERT INTO notifications (user_id, type, title, message, link, is_read)
         VALUES (?, ?, ?, ?, ?, 0)'
    );
    $statement->execute([$userId, $type, $message, $link]);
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
