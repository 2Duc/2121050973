<?php 
    $taoCongViec = "INSERT INTO `tasks`(`project_id`, `title`, `description`, `assignee_id`, `creator_id`, `status`, `priority`, `deadline`, `position`) VALUES ('[value-2]','[value-3]','[value-4]','[value-5]','[value-6]','[value-7]','[value-8]','[value-9]','[value-10]')";
    $result = mysqli_query($conn, $taoCongViec);
?>