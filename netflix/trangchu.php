

    <main>
      <div class="banner" onclick="xemTrailer()">
        <img class="banner-anh" src="./assets/banner.jpg" alt="" />
      </div>
      <div class="banner" style="display: none">
        <iframe
          class="banner-anh"
          src="https://www.youtube.com/embed/vGvCnjY_4Tc?si=f1wDQeMXsUGVcwdC"
          title="YouTube video player"
          frameborder="0"
          allow="
            accelerometer;
            autoplay;
            clipboard-write;
            encrypted-media;
            gyroscope;
            picture-in-picture;
            web-share;
          "
          referrerpolicy="strict-origin-when-cross-origin"
          allowfullscreen
        ></iframe>
      </div>
      <?php
        $sqlTheLoai = "select * from the_loai";
        $danhSachTheLoai = mysqli_query($conn, $sqlTheLoai);

        while ($theLoai = mysqli_fetch_array($danhSachTheLoai)) {
          $idTheLoai = $theLoai['id'];
          $sqlPhim = "select *, p.id as phim_id from phim p 
            join dao_dien dd 
            on p.dao_dien_id = dd.id
            join phim_the_loai ptl
            on p.id = ptl.phim_id
            join the_loai tl
            on tl.id = ptl.the_loai_id
            where tl.id = '$idTheLoai' limit 5";
          $danhSachPhim = mysqli_query($conn, $sqlPhim);
          while ($phim = mysqli_fetch_array($danhSachPhim)) {
          }
      ?>
      <div class="danh-sach-the-loai">
        <div class="the-loai">
          <div class="ten-the-loai">
            <h2><?php echo $theLoai['ten_the_loai'] ?></h2>
              <div class="phim">
                <?php 
                  if (!empty($phim['poster'])) {
                    $url = "../Bai_13/" . $phim['poster'];
                  } else {
                    $url = 'Không tìm thấy phim';
                  }
                  
                ?>
                
                <p>
                  <a href="index.php?page_layout=chitietphim&id=<?php echo $phim['id']?>">
                    <img src="<?php  echo $url ?>" alt="" class="phim-poster">
                  </a>
                  <?php echo $phim['ten_phim']?></p>
              </div>
            
          </div>
        </div>
      </div>
      <?php 
        }
      ?>
      <!-- <div class="danh-sach-the-loai">
        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Hoạt hình</h2>
            <div class="danh-sach-phim">
              <div class="phim">
                <img
                  class="phim-poster"
                  onclick="doiBanner(0)"
                  src="./assets/banner.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(1)"
                  src="./assets/zootopia.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(2)"
                  src="./assets/doraemonnguoica.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(3)"
                  src="./assets/doraemontihon.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(4)"
                  src="./assets/doraemonlaudau.jpg"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Phim viễn tưởng</h2>
            <div class="danh-sach-phim">
              <div class="phim">
                <img
                  class="phim-poster"
                  onclick="doiBanner(11)"
                  src="./assets/ironman1.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(12)"
                  src="./assets/endgame.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(13)"
                  src="./assets/doomsday.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(14)"
                  src="./assets/terminator.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(15)"
                  src="./assets/brandnewday.jpg"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Phim hành động</h2>
            <div class="danh-sach-phim">
              <div class="phim">
                <img
                  class="phim-poster"
                  onclick="doiBanner(16)"
                  src="./assets/fast5.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(17)"
                  src="./assets/fast_furious8.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(18)"
                  src="./assets/furious7.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(19)"
                  src="./assets/hobb_shaw.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(22)"
                  src="./assets/thetransporter.jpg"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Phim trinh thám</h2>
            <div class="danh-sach-phim">
              <div class="phim">
                <img
                  class="phim-poster"
                  onclick="doiBanner(20)"
                  src="./assets/sherlock1.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(21)"
                  src="./assets/sherlock3.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(23)"
                  src="./assets/sherlock.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(5)"
                  src="./assets/conan23.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(6)"
                  src="./assets/mecungthanhphoco.jpg"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Anime</h2>
            <div class="danh-sach-phim">
              <div class="phim">
                <img
                  class="phim-poster"
                  onclick="doiBanner(24)"
                  src="./assets/shin.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(2)"
                  src="./assets/doraemonnguoica.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(3)"
                  src="./assets/doraemontihon.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(5)"
                  src="./assets/ngoisao5canh.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(9)"
                  src="./assets/conan.jpg"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Phim được yêu thích</h2>
            <div class="danh-sach-phim">
              <div class="phim">
                <img
                  class="phim-poster"
                  onclick="doiBanner(0)"
                  src="./assets/banner.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(10)"
                  src="./assets/binhdoannguoisat.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(1)"
                  src="./assets/zootopia.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(5)"
                  src="./assets/conan23.jpg"
                />
                <img
                  class="phim-poster"
                  onclick="doiBanner(9)"
                  src="./assets/conan.jpg"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="the-loai">
          <div class="ten-the-loai">
            <h2>Nhân vật</h2>
            <div class="danh-sach-nhan-vat">
              <div class="phim">
                <img class="nhan-vat" src="./assets/banner.jpg" />
                <img class="nhan-vat" src="./assets/sherlock_image.jpg" />
                <img class="nhan-vat" src="./assets/shin_image.jpg" />
                <img class="nhan-vat" src="./assets/zootopia_img.jpg" />
                <img class="nhan-vat" src="./assets/transporter_image.jpg" />
                <img class="nhan-vat" src="./assets/terminator_img.jpg" />
                <img class="nhan-vat" src="./assets/ironman_img.jpg" />
                <img class="nhan-vat" src="./assets/dom.jpg" />
                <img class="nhan-vat" src="./assets/spiderman.jpg" />
                <img class="nhan-vat" src="./assets/vin_diesel.jpg" />
              </div>
            </div>
          </div>
        </div>
      </div> -->
    </main>