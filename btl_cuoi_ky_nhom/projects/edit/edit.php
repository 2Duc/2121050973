<?php 
    $id = $_GET['id'];
    $capNhat = "UPDATE `projects` SET `name`='[value-2]',`description`='[value-3]' WHERE 1";
    $result = mysqli_query($conn, $capNhat);

    if ($result) {
        // code ...
    } else {
        echo 'Cập nhật thất bại';
    }
    
?>