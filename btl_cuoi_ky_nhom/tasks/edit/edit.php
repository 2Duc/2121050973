<?php 
    $id = $_GET['id'];
    $suaCongViec = "UPDATE `tasks` SET `title`='[value-3]',`description`='[value-4]',`priority`='[value-8]',`deadline`='[value-9]',`position`='[value-10]' WHERE `id`=$id";
    $result = mysqli_query($conn, $suaCongViec);
    if ($result) {
        # code...
    } else {
        echo 'Cập nhật công việc thất bại';
    }
    
?>