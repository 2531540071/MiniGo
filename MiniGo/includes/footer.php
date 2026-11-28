<footer class="site-footer" id="lien-he">
    <div class="site-width footer-grid">
        <div class="footer-brand-block">
            <a class="footer-brand" href="index.php"><img src="images/logo.png" alt=""><strong>Mini<span>Go</span></strong></a>
            <p>Một điểm đến nhỏ cho những nhu cầu lớn mỗi ngày. Khám phá và mua sắm theo cách thật dễ dàng.</p>
            <div class="footer-tag"><?= icon('sparkle') ?> Nhanh chóng · Tiện lợi · Đa dạng</div>
        </div>
        <div>
            <h3>Khám phá MiniGo</h3>
            <a href="index.php">Trang chủ</a>
            <a href="categories.php">Danh mục sản phẩm</a>
            <a href="catalog.php">Tất cả sản phẩm</a>
            <a href="catalog.php?sale=1">Sản phẩm khuyến mãi</a>
        </div>
        <div>
            <h3>Mua sắm</h3>
            <a href="cart.php">Giỏ hàng của bạn</a>
            <a href="login.php">Tài khoản</a>
        </div>
        <div>
            <h3>Thông tin cửa hàng</h3>
            <p>Vui lòng liên hệ cửa hàng để xác nhận thông tin sản phẩm và đơn hàng.</p>
        </div>
    </div>
    <div class="site-width footer-bottom"><span>© <?= date('Y') ?> MiniGo. Mua sắm thật dễ dàng.</span></div>
</footer>
<script>
'use strict';
document.documentElement.classList.add('js-enabled');

const toast = document.querySelector('[data-toast]');
let toastTimer;
function showToast(message, isError = false) {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.toggle('error', isError);
    toast.classList.add('visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('visible'), 3500);
}

document.querySelectorAll('[data-quantity-control]').forEach((control) => {
    const input = control.querySelector('input[type="number"]');
    control.querySelectorAll('[data-step]').forEach((button) => {
        button.addEventListener('click', () => {
            if (!input || input.disabled) return;
            const min = Number(input.min || 1);
            const max = Number(input.max || 99);
            input.value = String(Math.max(min, Math.min(max, (Number(input.value) || min) + Number(button.dataset.step))));
            input.dispatchEvent(new Event('change', {bubbles: true}));
        });
    });
});

document.querySelectorAll('[data-add-to-cart]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        // "Mua ngay" giữ luồng POST thông thường để chuyển đến trang đặt hàng.
        if (event.submitter && event.submitter.name === 'buy_now') return;
        event.preventDefault();
        const button = event.submitter || form.querySelector('button[type="submit"]');
        if (button) button.disabled = true;
        try {
            const response = await fetch(form.getAttribute('action') || window.location.href, {
                method: 'POST',
                body: new FormData(form),
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (typeof result.count === 'number') {
                document.querySelectorAll('[data-cart-count]').forEach((badge) => { badge.textContent = result.count; badge.hidden = result.count === 0; });
                const cartLink = document.querySelector('.cart-action');
                if (cartLink) cartLink.setAttribute('aria-label', `Giỏ hàng, ${result.count} sản phẩm`);
            }
            if (!result.ok) showToast(result.message || 'Không thể cập nhật giỏ hàng.', true);
        } catch (error) {
            showToast('Không thể kết nối. Vui lòng kiểm tra giỏ hàng và thử lại.', true);
        } finally {
            if (button) button.disabled = false;
        }
    });
});

document.querySelectorAll('[data-auto-submit]').forEach((select) => {
    select.addEventListener('change', () => select.form.requestSubmit());
});
if (window.matchMedia('(max-width: 700px)').matches) {
    const filters = document.querySelector('.filter-panel details');
    if (filters) filters.open = false;
}

document.querySelectorAll('[data-admin-order]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const status = form.querySelector('select[name="status"]');
        if (status && status.value === 'cancelled' && !window.confirm('Hủy đơn hàng và hoàn lại tồn kho? Thao tác này không thể hoàn tác trên giao diện.')) event.preventDefault();
    });
});

// Các nút mũi tên và chấm chuyển ảnh giới thiệu, giữ ảnh đầu giống mẫu.
document.querySelectorAll('[data-hero-carousel]').forEach((hero) => {
    const slides = [...hero.querySelectorAll('[data-hero-slide]')];
    const dots = [...hero.querySelectorAll('[data-hero-dot]')];
    if (!slides.length) return;
    let active = 0;
    function show(index) {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => { slide.hidden = i !== active; });
        dots.forEach((dot, i) => { dot.classList.toggle('active', i === active); dot.setAttribute('aria-current', i === active ? 'true' : 'false'); });
    }
    hero.querySelector('[data-hero-prev]')?.addEventListener('click', () => show(active - 1));
    hero.querySelector('[data-hero-next]')?.addEventListener('click', () => show(active + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => show(i)));
});

document.querySelectorAll('[data-filter-form]').forEach((form) => {
    const range = form.querySelector('[data-price-range]');
    const output = form.querySelector('[data-price-output]');
    if (range && output) range.addEventListener('input', () => { output.textContent = new Intl.NumberFormat('vi-VN').format(Number(range.value)) + 'đ'; });
    form.querySelectorAll('[data-filter-control]').forEach((control) => control.addEventListener('change', () => form.requestSubmit()));
});
document.querySelectorAll('[data-cart-quantity]').forEach((input) => {
    input.addEventListener('change', () => { if (input.reportValidity()) input.form.requestSubmit(); });
});

</script>
</body>
</html>
