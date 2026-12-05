<?php
// gioi-thieu.php — Trang "Về chúng tôi": Kể câu chuyện thương hiệu AURA STUDIO & hành trình hình thành
require __DIR__ . '/inc/config.php';

$tieuDe = 'Về chúng tôi';
$trang  = 'gioi-thieu';
require __DIR__ . '/inc/header.php';
?>
<main>
  <section class="story-hero">
    <div class="page-container">
      <p class="eyebrow">Câu chuyện thương hiệu · Từ 2024</p>
      <h1 class="story-title">Ít đi để tinh tế hơn.<br>AURA STUDIO ra đời từ một tủ đồ tối giản.</h1>
      <p class="story-lead">
        Chúng tôi không chạy theo những xu hướng sớm nở tối tàn. AURA STUDIO bắt đầu từ một câu hỏi rất giản dị:
        <em>“Tại sao giữa hàng trăm món đồ trong tủ, mỗi sáng chúng ta vẫn chỉ mặc đi mặc lại vài thiết kế quen thuộc?”</em>
      </p>
    </div>
  </section>

  <section class="page-container story-section">
    <div class="story-split">
      <div class="story-media">
        <img src="https://images.unsplash.com/photo-1558769132-cb1aea458c5e?auto=format&fit=crop&w=1000&q=85" alt="Không gian xưởng thiết kế tối giản của AURA STUDIO" width="1000" height="1250" loading="lazy">
      </div>

      <article class="story-prose">
        <p class="eyebrow">Chương 01 · Khởi nguồn</p>
        <h2>Vì sao lại là cái tên AURA?</h2>
        <p>
          Trong tiếng Latinh, <strong>“Aura”</strong> là vầng hào quang tĩnh lặng — thứ khí chất toát ra tự nhiên khi một người mặc lên mình trang phục vừa vặn, thoải mái và đúng với bản sắc của họ, không cần logo phô trương hay chi tiết rườm rà.
        </p>
        <p>
          Mùa thu năm 2024 tại Đà Nẵng, những người sáng lập AURA STUDIO — vốn là những người trẻ yêu thích kiến trúc và thời trang bền vững — đã ngồi lại cùng một xưởng may nhỏ. Mục tiêu đầu tiên không phải bán thật nhiều mẫu, mà là tạo ra <strong>một chiếc áo blazer và một chiếc đầm slip</strong> có đường cắt chuẩn xác đến mức bạn có thể mặc từ buổi họp sáng đến bữa tối cuối tuần.
        </p>

        <p class="eyebrow">Chương 02 · Quá trình kiến tạo</p>
        <h2>Ba nguyên tắc không thỏa hiệp</h2>
        <ul class="story-list">
          <li>
            <strong>Chất liệu biết thở:</strong> Ưu tiên lụa satin, len Merino, cotton poplin và linen tự nhiên để giữ phom dáng bền bỉ sau nhiều năm sử dụng.
          </li>
          <li>
            <strong>Bảng màu vượt thời gian:</strong> Đen tuyền, trắng ngà Ecru, xám đá Warm Stone và nâu đất — mọi món đồ trong tủ đều có thể phối hợp ăn ý với nhau.
          </li>
          <li>
            <strong>May đo có trách nhiệm:</strong> Sản xuất theo lô nhỏ, kiểm soát chặt chẽ từng đường kim mũi chỉ để giảm thiểu tồn kho và lãng phí vải.
          </li>
        </ul>
      </article>
    </div>
  </section>

  <section class="story-values">
    <div class="page-container">
      <div class="collection-heading">
        <div>
          <p class="eyebrow">Hành trình phát triển</p>
          <h2>Từ bản phác thảo đến tủ đồ của bạn</h2>
        </div>
      </div>

      <div class="story-timeline">
        <article class="timeline-card">
          <span class="timeline-step">2024 · Khởi đầu</span>
          <h3>Bản phác thảo đầu tiên</h3>
          <p>Thử nghiệm 14 phom rập khác nhau trên vóc dáng người Việt để tìm ra tỷ lệ vai và độ rủ tự nhiên nhất.</p>
        </article>
        <article class="timeline-card">
          <span class="timeline-step">2025 · Studio</span>
          <h3>Bộ sưu tập Edition No. 01</h3>
          <p>Ra mắt dòng sản phẩm nền tảng gồm Outerwear, Dresses và Knitwear với triết lý mặc bền nhiều mùa.</p>
        </article>
        <article class="timeline-card">
          <span class="timeline-step">2026 · Hiện tại</span>
          <h3>Cửa hàng trực tuyến AURA STUDIO</h3>
          <p>Mang trải nghiệm mua sắm tối giản, minh bạch tồn kho và chăm sóc khách hàng tận tâm đến mọi tỉnh thành.</p>
        </article>
      </div>
    </div>
  </section>

  <section class="page-container">
    <div class="collection-heading">
      <div>
        <p class="eyebrow">Khám phá bộ sưu tập</p>
        <h2>Sẵn sàng cho tủ đồ tối giản của bạn?</h2>
      </div>
      <a class="primary-button" href="danh-sach.php">Xem tất cả sản phẩm ↗</a>
    </div>
  </section>
</main>
<?php require __DIR__ . '/inc/footer.php'; ?>
