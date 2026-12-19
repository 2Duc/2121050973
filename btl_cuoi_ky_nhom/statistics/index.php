<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/statistics.php';
require_once __DIR__ . '/../includes/helpers.php';

require_login();

// ?project_id=X (nếu có) — không có thì thống kê tất cả
$project_id = isset($_GET['project_id']) ? (int)$_GET['project_id'] : null;

$status_counts = count_tasks_by_status($project_id);
$overdue_by_user = count_overdue_by_user($project_id);
?>
<h2>Thống kê tiến độ</h2>

<!-- Bảng đếm task theo trạng thái -->
<table>
    <tr><th>Trạng thái</th><th>Số lượng</th></tr>
    <tr><td>Chờ xử lý</td><td><?php echo $status_counts['todo']; ?></td></tr>
    <tr><td>Đang làm</td><td><?php echo $status_counts['in_progress']; ?></td></tr>
    <tr><td>Chờ review</td><td><?php echo $status_counts['review']; ?></td></tr>
    <tr><td>Hoàn thành</td><td><?php echo $status_counts['done']; ?></td></tr>
</table>

<?php if ($project_id): ?>
    <!-- Tiến độ dự án -->
    <h3>Tiến độ dự án</h3>
    <div class="progress-bar">
        <div class="progress" style="width: <?php echo project_progress($project_id); ?>%">
            <?php echo project_progress($project_id); ?>%
        </div>
    </div>

    <!-- Hiệu suất thành viên -->
    <h3>Hiệu suất thành viên</h3>
    <table>
        <tr><th>Thành viên</th><th>Tổng task</th><th>Hoàn thành</th><th>Hiệu suất</th></tr>
        <?php foreach (tasks_per_member($project_id) as $m): ?>
        <tr>
            <td><?php echo htmlspecialchars($m['full_name']); ?></td>
            <td><?php echo $m['total']; ?></td>
            <td><?php echo $m['done']; ?></td>
            <td><?php echo $m['efficiency']; ?>%</td>
        </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>

<!-- Task quá hạn theo người -->
<h3>Task quá hạn theo người</h3>
<table>
    <tr><th>Thành viên</th><th>Số task quá hạn</th></tr>
    <?php foreach ($overdue_by_user as $o): ?>
    <tr>
        <td><?php echo htmlspecialchars($o['full_name']); ?></td>
        <td><?php echo $o['overdue_count']; ?></td>
    </tr>
    <?php endforeach; ?>
</table>