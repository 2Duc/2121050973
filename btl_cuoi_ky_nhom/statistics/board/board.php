<?php 
    require_once __DIR__ . '/../../includes/auth.php';
    require_once __DIR__ . '/../../includes/deadline.php';
    require_once __DIR__ . '/../../includes/helpers.php';
    require_once __DIR__ . '/../../connect.php';

    require_login();
    $user_id = $_SESSION['user_id'];

    // Lấy project_id từ GET
    $project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
    if ($project_id <= 0) {
        flash_message('error', 'Dự án không hợp lệ');
        redirect('/projects/');
    }

    // Kiểm tra user có thuộc dự án không (phân quyền)
    global $conn;
    $check = mysqli_query($conn,
        "SELECT * FROM project_members
        WHERE project_id = $project_id AND user_id = $user_id");
    if (mysqli_num_rows($check) == 0) {
        flash_message('error', 'Bạn không thuộc dự án này');
        redirect('/projects/');
    }

    // Query task của project
    $sql = "SELECT t.*, u.full_name AS assignee_name
        FROM tasks t
        LEFT JOIN users u ON u.id = t.assignee_id
        WHERE t.project_id = $project_id
        ORDER BY t.position ASC, t.created_at DESC";

    $result = mysqli_query($conn, $sql);

    $tasks = [];
    while ($row = mysqli_fetch_array($result)) {
        $tasks[] = $row;
    }
    ?>

    <h2>Task Board — Dự án #<?php echo $project_id; ?></h2>

    <?php foreach ($tasks as $t): ?>
        <?php
            $status = check_deadline($t);
            $badge = '';
            if ($status == 'overdue') {
                $badge = '<span class="badge badge-danger">Quá hạn</span>';
            } elseif ($status == 'due_today') {
                $badge = '<span class="badge badge-warning">Hôm nay</span>';
            } elseif ($status == 'upcoming') {
                $badge = '<span class="badge badge-info">Sắp đến hạn</span>';
            }
        ?>    
    <div class="task-card">
        <h4><?php echo htmlspecialchars($t['title']); ?></h4>
        <p>Người giao: <?php echo htmlspecialchars($t['assignee_name'] ?? 'Chưa giao'); ?></p>
        <p>Deadline: <?php echo format_date($t['deadline']); ?> <?php echo $badge; ?></p>
        <p>Trạng thái: <?php echo $t['status']; ?></p>
    </div>
    <?php endforeach; ?>