<?php
    require_once __DIR__ . '/../connect.php';

    // Lấy danh sách task quá hạn của user (assignee hoặc owner/manager)

    function get_overdue_tasks($user_id) {
        global $conn;

        $sql = "SELECT t.*, p.name AS project_name, u.full_name AS assignee_name
            FROM tasks t
            JOIN projects p ON p.id = t.project_id
            LEFT JOIN users u ON u.id = t.assignee_id
            WHERE t.deadline IS NOT NULL
              AND t.deadline < CURDATE()
              AND t.status != 'done'
              AND (t.assignee_id = $user_id
                   OR $user_id IN (
                        SELECT user_id FROM project_members
                        WHERE project_id = t.project_id
                          AND role IN ('owner','manager')
                   ))
            ORDER BY t.deadline ASC";
        
        $result = mysqli_query($conn, $sql);
        $tasks = [];
        while ($row = mysqli_fetch_array($result)) {
            $tasks[] = $row;
        }
        return $tasks;
    }

    // Lấy danh sách task sắp đến hạn
    function get_upcoming_tasks($user_id, $days = 3) {
        global $conn;

        $sql = "SELECT t.*, p.name AS project_name, u.full_name AS assignee_name
            FROM tasks t
            JOIN projects p ON p.id = t.project_id
            LEFT JOIN users u ON u.id = t.assignee_id
            WHERE t.deadline IS NOT NULL
              AND t.deadline BETWEEN CURDATE()
                                 AND DATE_ADD(CURDATE(), INTERVAL $days DAY)
              AND t.status != 'done'
              AND (t.assignee_id = $user_id
                   OR $user_id IN (
                        SELECT user_id FROM project_members
                        WHERE project_id = t.project_id
                          AND role IN ('owner','manager')
                   ))
            ORDER BY t.deadline ASC";

        $result = mysqli_query($conn, $sql);
        $tasks = [];
        while ($row = mysqli_fetch_array($result)) {
            $tasks[] = $row;
        }
        return $tasks;
    }

    // Kiểm tra trạng thái deadline của 1 task
    function check_deadline($task) {
        if ($task['deadline'] == null || $task['deadline'] == '') {
            return 'no_deadline';
        }
        if ($task['status'] == 'done') {
            return 'done';
        }

        $today = date('y-m-d');
        $deadline = $task['deadline'];
        $diff = (strtotime($deadline) - strtotime($today)) / 86400;

        if ($diff < 0) {
            return 'overdue';
        } elseif ($diff == 0) {
            return 'due_today';
        } elseif ($diff <= 3) {
            return 'upcoming';
        }
        return 'normal';
        
    }
?>
