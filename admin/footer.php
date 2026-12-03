    </main>
</div>

<!-- Bootstrap 5 Bundle JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // Tự động đóng thông báo flash message sau 5 giây
    document.addEventListener('DOMContentLoaded', function () {
        const alerts = document.querySelectorAll('.alert-dismissible');
        alerts.forEach(function (alert) {
            setTimeout(function () {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) bsAlert.close();
            }, 5000);
        });
    });

    // Hàm tiện ích xác nhận trước khi thực hiện hành động xóa hoặc thay đổi quan trọng
    function confirmAction(message, url) {
        if (confirm(message || 'Bạn có chắc chắn muốn thực hiện thao tác này không?')) {
            window.location.href = url;
        }
    }
</script>
</body>
</html>

