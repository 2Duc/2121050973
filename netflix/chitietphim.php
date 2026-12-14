<?php
    $id = $_GET['id'];
    $sql = "SELECT * FROM phim where id = '$id'";
    $phim = mysqli_fetch_assoc(mysqli_query($conn, $sql));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
</head>
<body>
    <h1><?php echo $phim['ten_phim'] ?></h1>
    <?php 
        if (!empty($phim['poster'])) {
             $url = "../Bai_13.php" . $phim['phim'];
        } else {
             $url = 'Không tìm thấy phim';
        }
    ?>
</body>
</html>