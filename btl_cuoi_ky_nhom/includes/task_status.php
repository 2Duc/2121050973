<?php
    require_once __DIR__ . '/../connect.php';
    require_once __DIR__ . '/helpers.php';

    function change_task_status($task_id, $new_status, $user_id) {
        global $conn;

        $task_id = (int) $task_id;
        $user_id = (int) $user_id;

        // Lấy task hiện tại
        $sql = "SELECT * FROM tasks WHERE id=$task_id";
        $result = mysqli_query($conn, $sql);

        if (mysqli_num_rows($result) == 0) {
            return false;
        }
        $task = mysqli_fetch_assoc($result);

        // Kiểm tra quyền
        $allowed = false;
        if ($task['assignee_id'] == $user_id) {
            $allowed = true;
        } else {
            $r = mysqli_query($conn, "SELECT * FROM project_members
            WHERE project_id = {$task['project_id']}
                AND user_id = $user_id
               AND role IN ('owner','manager')");
            if (mysqli_num_rows($r) > 0) {
                $allowed = true;
            }
        }
        
        if (!$allowed) {
            return false;
        }

        // Kiểm tra new_status hợp lệ
        $valid = ['todo', 'in_progress', 'review', 'done'];
        if (!in_array($new_status, $valid)) {
            return false;
        }

        // Kiểm tra luồng trạng thái hợp lệ
        $old_status = $task['status'];
        $transitions = [
            'todo' => ['in_progress'],
            'in_progress' => ['review', 'todo'],
            'review' => ['done', 'in_progress'],
            'done' => ['review']
        ];

        if (!in_array($new_status, $transitions[$old_status])) {
            return false;
        }

        // Cập nhật trạng thái task
        mysqli_query($conn, 
            "UPDATE tasks SET status = '$new_status', updated_at = NOW()
            WHERE id = $task_id"
        );

        // Ghi log lịch sử trạng thái
        mysqli_query($conn,
            "INSERT INTO task_status_history
            (task_id, changed_by, old_status, new_status, changed_at)
            VALUES ($task_id, $user_id, '$old_status', '$new_status', NOW())"
        );

        // Tạo thông báo cho creator + manager (trừ chính user vừa đổi)
        $recipients = [];

        if ($task['creator_id'] != $user_id) {
            $recipients[] = $task['creator_id'];
        }

        $r = mysqli_query($conn,
            "SELECT user_id FROM project_members
            WHERE project_id = {$task['project_id']}
            AND role IN ('owner','manager')"
        );

        while ($row = mysqli_fetch_array($r)) {
            if ($row['user_id'] != $user_id && !in_array($row['user_id'], $recipients)) {
                $recipients[] = $row['user_id'];
            }
        }

        // Lấy tên user đổi trạng thái
        $r = mysqli_query($conn, "SELECT full_name FROM users WHERE id = $user_id");
        $u = mysqli_fetch_array($r);
        $changer = $u['full_name'];

        $msg = "Task {$task['title']} đã chuyển sang $new_status bởi $changer";
        $link = "task/detail/?id=$task_id";

        foreach ($recipients as $uid) {
            $msg_esc = mysqli_real_escape_string($conn, $msg);
            mysqli_query($conn,
            "INSERT INTO notifications (user_id, type, message, link, is_read, created_at)
             VALUES ($uid, 'task_status_changed', '$msg_esc', '$link', 0, NOW())");
        }

        // Nếu done -> thông báo thêm "đã hoàn thành"
        if ($new_status == 'done') {
            $msg2 = "Task {$task['title']} đã hoàn thành";
            $msg2_esc = mysqli_real_escape_string($conn, $msg2);
            foreach ($recipients as $uid) {
                mysqli_query($conn,
                "INSERT INTO notifications (user_id, type, message, link, is_read, created_at)
                 VALUES ($uid, 'task_status_changed', '$msg2_esc', '$link', 0, NOW())");
            }
        }

        // Ghi activity_logs
        mysqli_query($conn,
            "INSERT INTO activity_logs (user_id, project_id, task_id, action, description, created_at)
            VALUES ($user_id, {$task['project_id']}, $task_id, 'update_status',
            'Đổi trạng thái task', NOW())");
        return true;
    }
?>