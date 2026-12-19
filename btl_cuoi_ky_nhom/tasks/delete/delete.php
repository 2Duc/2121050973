<?php 
    $id = $_GET['id'];
    $xoaCongViec = "DELETE FROM `tasks` WHERE `id` = $id";
    mysqli_query($conn, $xoaCongViec);
?>