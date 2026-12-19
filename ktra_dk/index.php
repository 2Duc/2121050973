<?php 
    include 'connect.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        .cho-dau {
            display: flex;
        }
        table td {
            text-align: center;
        }
    </style>
</head>
<body>
    <h1>Bãi đỗ xe</h1>
    <label for="">
        Tìm kiếm
        <input type="text">
        <button>Tìm kiếm</button>
    </label>
    
    <h2>Danh sách chỗ dậu</h2>
    <table border="2" width="100%">
        <tr>
            <th>Khu vực</th>
            <?php 
                $sqlKhuVuc = "SELECT * FROM `khu_vuc_do_xe`";
                $resultKhuVuc = mysqli_query($conn, $sqlKhuVuc);
                while ($rowKhuVuc = mysqli_fetch_assoc($resultKhuVuc)) {

            ?>
                <td colspan="3"><?php echo $rowKhuVuc['khu_vuc'] ?></td>
            <?php
                }
            ?>
        </tr>
        
            <tr>
                <th>Chỗ đỗ</th>
                <?php 
                    $sqlChoDau = "SELECT * FROM `thong_tin_bai_do`";
                    $resultChoDau = mysqli_query($conn, $sqlChoDau);
                    while ($rowChoDau = mysqli_fetch_assoc($resultChoDau)) {
                ?>
                <td>
                    <?php 
                        echo $rowChoDau['cho_do_xe'];
                    ?>
                </td>
                <?php 
                    }
                ?>
            </tr>
            
        
    </table>
</body>
</html>