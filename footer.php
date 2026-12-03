<footer class="site-footer" id="contact">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-5">
                <div class="brand script">Fast Food</div>
                <p class="mt-2">Burger, pizza và đồ uống làm mới mỗi ngày, giao đến tận tay bạn khi còn nóng.</p>
                <div class="social">
                    <a href="#" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    <a href="#" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    <a href="#" aria-label="TikTok"><i class="bi bi-tiktok"></i></a>
                </div>
            </div>
            <div class="col-lg-3">
                <h4>Hỗ trợ</h4>
                <ul>
                    <li><a href="#">Hướng dẫn đặt hàng</a></li>
                    <li><a href="#">Chính sách giao hàng</a></li>
                    <li><a href="#">Câu hỏi thường gặp</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h4>Liên hệ</h4>
                <ul>
                    <li><i class="bi bi-geo-alt me-2"></i>123 Nguyễn Trãi, Q.1, TP.HCM</li>
                    <li><i class="bi bi-telephone me-2"></i><a href="tel:0901234567">0901 234 567</a></li>
                    <li><i class="bi bi-envelope me-2"></i><a href="mailto:admin@fastfood.com">admin@fastfood.com</a>
                    </li>
                    <li><i class="bi bi-clock me-2"></i>Mở cửa 07:45 – 11:45 mỗi ngày</li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom text-center">&copy; <?= date('Y') ?> Fast Food - Nhóm 1 BE Web</div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Thanh menu đổi nền khi cuộn trang
    const nav = document.getElementById('siteNav');
    const onScroll = () => nav.classList.toggle('scrolled', window.scrollY > 40);
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    
    // Điều khiển thanh danh mục (#catSlider) trượt mượt sang trái/phải khi bấm nút #catPrev hoặc #catNext, đồng thời tự bật/tắt nút khi chạm đầu hoặc cuối danh sách.
    document.addEventListener('DOMContentLoaded', function () {
        // Lấy vùng chứa danh sách danh mục và 2 nút điều hướng trái/phải
        const slider = document.getElementById('catSlider');
        const prevBtn = document.getElementById('catPrev');
        const nextBtn = document.getElementById('catNext');

        // Thoát sớm nếu thiếu phần tử (ví dụ khi số danh mục <= 4 nên không render nút)
        if (!slider || !prevBtn || !nextBtn) return;

        // Cập nhật trạng thái bật/tắt (disabled) của nút trái và nút phải theo vị trí cuộn
        const updateButtons = () => {
            // Đang ở sát mép trái -> khóa nút "Trước"
            prevBtn.disabled = slider.scrollLeft <= 2;

            // Đã cuộn tới sát mép phải -> khóa nút "Tiếp theo"
            nextBtn.disabled = slider.scrollLeft + slider.clientWidth >= slider.scrollWidth - 2;
        };

        // Tính quãng đường trượt cho 1 lần bấm (bằng 1 thẻ danh mục + khoảng cách gap)
        const getStep = () => {
            const slide = slider.querySelector('.cat-slide');
            if (!slide) return slider.clientWidth;
            const gap = parseFloat(getComputedStyle(slider).gap) || 24;
            return slide.offsetWidth + gap;
        };

        // Bấm nút trái -> trượt lùi 1 danh mục mượt mà
        prevBtn.addEventListener('click', () => {
            slider.scrollBy({ left: -getStep(), behavior: 'smooth' });
        });

        // Bấm nút phải -> trượt tới 1 danh mục mượt mà
        nextBtn.addEventListener('click', () => {
            slider.scrollBy({ left: getStep(), behavior: 'smooth' });
        });

        // Đồng bộ trạng thái nút khi người dùng tự cuộn/vuốt hoặc thay đổi kích thước màn hình
        slider.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);

        // Chạy ngay lúc đầu để thiết lập trạng thái nút ban đầu
        updateButtons();
    });

    // Xử lý bấm nút "Thêm" vào giỏ hàng bằng AJAX (Fetch API)
document.addEventListener('click', async function (e) {
    // Tìm nút .btn-add gần nhất được bấm (kể cả khi bấm trúng icon bên trong nút)
    const btn = e.target.closest('.btn-add');
    if (!btn || btn.disabled) return;

    const pid = btn.dataset.pid;
    if (!pid) return;

    // Lưu trạng thái nút ban đầu và khóa tạm để tránh bấm đúp nhiều lần
    const originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Đang thêm...';

    try {
        // Đóng gói dữ liệu gửi lên cart_action.php
        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', pid);
        formData.append('quantity', 1);

        const res = await fetch('cart_action.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            // Cập nhật số lượng trên badge giỏ hàng ở header
            const badge = document.getElementById('cartBadge');
            if (badge) {
                badge.textContent = data.cartCount;
                badge.style.display = data.cartCount > 0 ? '' : 'none';
            }

            // Phản hồi trực quan ngay trên nút trong 1 giây
            btn.innerHTML = '<i class="bi bi-check2"></i> Đã thêm';
            setTimeout(() => {
                btn.innerHTML = originalHTML;
                btn.disabled = false;
            }, 1000);
        } else {
            alert(data.message || 'Không thể thêm món vào giỏ.');
            btn.innerHTML = originalHTML;
            btn.disabled = false;
        }
    } catch (err) {
        console.error(err);
        alert('Lỗi kết nối máy chủ, vui lòng thử lại.');
        btn.innerHTML = originalHTML;
        btn.disabled = false;
    }
});
</script>
</body>

</html>