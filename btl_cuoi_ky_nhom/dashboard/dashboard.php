<?php 
    require_once __DIR__ . '/../includes/auth.php';
    require_once __DIR__ . '/../includes/statistics.php';
    require_once __DIR__ . '/../includes/deadline.php';
    require_once __DIR__ . '/../includes/helpers.php';

    require_login();
    $user_id = $_SESSION['user_id'];
    $status_counts = count_tasks_by_status();
    $overdue = get_overdue_tasks($user_id);
    $upcoming = get_upcoming_tasks($user_id, 3);
?>

<!-- 4 ô đếm trạng thái — CHÈN Ở ĐÂY -->
<div class="stats">
    <div>Chờ xử lý: <?php echo $status_counts['todo']; ?></div>
    <div>Đang làm: <?php echo $status_counts['in_progress']; ?></div>
    <div>Chờ review: <?php echo $status_counts['review']; ?></div>
    <div>Hoàn thành: <?php echo $status_counts['done']; ?></div>
</div>

<h3>Task quá hạn (<?php echo count($overdue); ?>)</h3>
<?php foreach ($overdue as $t): ?>
    <div class="task overdue">
        <?php echo htmlspecialchars($t['title']); ?>
        - <?php echo $t['project_name']; ?>
        - Deadline: <?php echo format_date($t['deadline']); ?>
    </div>
<?php endforeach; ?>

<h3>Task sắp đến hạn (<?php echo count($upcoming); ?>)</h3>
<?php foreach ($upcoming as $t): ?>
    <div class="task upcoming">
        <?php echo htmlspecialchars($t['title']); ?>
        - Deadline: <?php echo format_date($t['deadline']); ?>
    </div>
<?php endforeach; ?>