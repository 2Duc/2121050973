<?php

declare(strict_types=1);

function project_role(PDO $pdo, int $userId, int $projectId): ?string
{
    $statement = $pdo->prepare(
        'SELECT role FROM project_members WHERE project_id = ? AND user_id = ? LIMIT 1'
    );
    $statement->execute([$projectId, $userId]);
    $role = $statement->fetchColumn();

    return $role === false ? null : (string) $role;
}

function can_do(int $userId, int $projectId, string $action): bool
{
    global $pdo;

    $role = project_role($pdo, $userId, $projectId);
    if ($role === null) {
        return false;
    }

    if ($role === 'owner') {
        return true;
    }

    if ($role === 'manager') {
        return in_array($action, [
            'view',
            'comment',
            'update_assigned_task',
            'task.create',
            'task.update',
            'task.delete',
            'member.add',
            'member.remove',
        ], true);
    }

    return in_array($action, [
        'view',
        'comment',
        'update_assigned_task',
    ], true);
}
