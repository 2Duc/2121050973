<?php
    require_once __DIR__ . '/../connect.php';

    // Đếm task theo trạng thái
    function count_tasks_by_status($project_id = null) {
        global $conn;

        $where = '';
        if ($project_id != null) {
            $where = "WHERE project_id = $project_id";
        }

        $sql = "SELECT status, COUNT(*) AS total
                FROM tasks
                $where
                GROUP BY status";

        $result = mysqli_query($conn, $sql);

        // Mảng mặc định — trạng thái không có task vẫn hiển thị 0
        $counts = [
            'todo'        => 0,
            'in_progress' => 0,
            'review'      => 0,
            'done'        => 0
        ];

        while ($row = mysqli_fetch_array($result)) {
            $counts[$row['status']] = (int)$row['total'];
        }
        return $counts;
    }

    // Tiến độ dự án
    function project_progress($project_id) {
        global $conn;

        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) AS done
                FROM tasks
                WHERE project_id = $project_id";

        $result = mysqli_query($conn, $sql);
        $row = mysqli_fetch_array($result);

        $total = (int)$row['total'];
        $done  = (int)$row['done'];

        if ($total == 0) {
            return 0;
        }
        return round($done / $total * 100, 1);
    }

    // Thống kê task theo từng thành viên trong dự án
    function tasks_per_member($project_id) {
        global $conn;

        $sql = "SELECT u.id, u.full_name,
                    COUNT(t.id) AS total,
                    SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) AS done
                FROM project_members pm
                JOIN users u ON u.id = pm.user_id
                LEFT JOIN tasks t ON t.assignee_id = u.id
                                AND t.project_id = pm.project_id
                WHERE pm.project_id = $project_id
                GROUP BY u.id, u.full_name
                ORDER BY done DESC";

        $result = mysqli_query($conn, $sql);
        $members = [];
        while ($row = mysqli_fetch_array($result)) {
            $total = (int)$row['total'];
            $done  = (int)$row['done'];
            $row['efficiency'] = ($total > 0) ? round($done / $total * 100, 1) : 0;
            $members[] = $row;
        }
        return $members;
    }

    // Đếm task quá hạn theo từng người
    function count_overdue_by_user($project_id = null) {
        global $conn;

        $where = "WHERE t.deadline < CURDATE()
                    AND t.status != 'done'";
        if ($project_id != null) {
            $where .= " AND t.project_id = $project_id";
        }

        $sql = "SELECT u.id, u.full_name, COUNT(t.id) AS overdue_count
                FROM tasks t
                JOIN users u ON u.id = t.assignee_id
                $where
                GROUP BY u.id, u.full_name
                ORDER BY overdue_count DESC";

        $result = mysqli_query($conn, $sql);
        $data = [];
        while ($row = mysqli_fetch_array($result)) {
            $data[] = $row;
        }
        return $data;
    }

?>