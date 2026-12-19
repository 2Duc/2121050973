<?php 
    $id = $_GET['id'];
    $xoaDuAn = "'DELETE FROM `projects` WHERE id = '$id'";
    mysqli_query($conn, $xoaDuAn);
?>