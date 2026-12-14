<?php
  include '../Bai_13/connect.php';

  
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Document</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body style="height: 50000">
    <header>
      <nav class="danh-muc">
        <ul class="danh-sach-muc">
          <li class="muc">
            <a class="lien-ket-muc" href="#!"
              ><img src="./assets/logo.svg" alt="" class="logo"
            /></a>
          </li>
          <li class="muc dang-chon">
            <a class="lien-ket-muc" href="#!">Trang chủ</a>
          </li>
          <li class="muc"><a class="lien-ket-muc" href="index.php?page=nhanvat">Nhân vật</a></li>
          <li class="muc"><a class="lien-ket-muc" href="#!">Series</a></li>
          <li class="muc"><a class="lien-ket-muc" href="#!">Phim</a></li>
          <li class="muc">
            <a class="lien-ket-muc" href="#!">Mới&Phổ biến</a>
          </li>
          <li class="muc">
            <a class="lien-ket-muc" href="#!">Netflix của tôi</a>
          </li>
          <li class="muc">
            <a class="lien-ket-muc" href="#!">Duyệt tìm theo ngôn ngữ</a>
          </li>
        </ul>
      </nav>
      <div class="chuc-nang">
        <div class="tim-kiem"></div>
        <div class="thong-tin">
          <img class="avatar" src="./assets/avatar.jpg" alt="" />
        </div>
      </div>
    </header>

    <?php 
      if (!isset($_GET['page_layout'])) {

      }

      if (isset($_GET['page_layout'])) {
          $page = $_GET['page_layout'];
          switch ($page) {
              case 'trangchu':
                  include 'trangchu.php';
                  break;
              case 'chitietphim':
                  include 'chitietphim.php';
                  break;
          }
      }
    ?>

    <script src="script.js"></script>

    <!-- <footer class="footer">
        <div class="cot">
            <p>Mô tả âm thanh</p>
            <p>Việc làm</p>
            <p>Tùy chọn cookie</p>
            <p>1997-2026 Netflix, Inc</p>
        </div>
        <div class="cot">
            <p>Thẻ quà tặng</p>
            <p>Điều khoản sửa dụng</p>
            <p>Thông tin doanh nghiệp</p>
        </div>
        <div class="cot">
            <p>Trung tâm đa phương tiện</p>
            <p>Quyền riêng tư</p>
            <p>Liên hệ với chúng tôi</p>
        </div>
        <div class="cot">
            <p>Quan hệ với nhà đầu tư</p>
            <p>Thông báo pháp lý</p>
        </div>
    </footer> -->
    <!-- Hiển thị phim từ database -->
    <!-- Làm giao diện dashboard -->
  </body>
</html>
