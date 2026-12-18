/**
 * =========================================================================
 * GÓI PUBLIC: JavaScript Xử lý giao diện người dùng
 * File: public/js/main.js
 * =========================================================================
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Khởi tạo Icons Lucide
    if (typeof lucide !== 'undefined') {
        lucide.createIcons();
    }

    // 2. Tự động ẩn thông báo Flash sau 5 giây
    const alertBox = document.getElementById('flash-alert');
    if (alertBox) {
        setTimeout(() => {
            alertBox.style.transition = 'opacity 0.5s ease';
            alertBox.style.opacity = '0';
            setTimeout(() => alertBox.remove(), 500);
        }, 5000);
    }

    // 3. Đóng dropdown tài khoản người dùng khi click ra ngoài
    document.addEventListener('click', (e) => {
        const container = document.getElementById('user-menu-container');
        if (container && !container.contains(e.target)) {
            closeUserMenu();
        }
    });

    // 4. Phím tắt ESC để đóng dropdown và modal
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeUserMenu();
            const profileModal = document.getElementById('modal-profile');
            if (profileModal && !profileModal.classList.contains('hidden')) {
                toggleModal('modal-profile');
            }
        }
    });
});

/**
 * Ẩn/Hiện Dropdown menu tài khoản người dùng trên Navbar
 */
function toggleUserMenu() {
    const menu = document.getElementById('user-dropdown-menu');
    const chevron = document.getElementById('user-menu-chevron');
    if (!menu) return;
    if (menu.classList.contains('hidden')) {
        menu.classList.remove('hidden');
        if (chevron) chevron.classList.add('rotate-180');
    } else {
        menu.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }
}

function closeUserMenu() {
    const menu = document.getElementById('user-dropdown-menu');
    const chevron = document.getElementById('user-menu-chevron');
    if (menu && !menu.classList.contains('hidden')) {
        menu.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }
}

/**
 * Mở modal xem thông tin nhân viên
 */
function openProfileModal() {
    closeUserMenu();
    toggleModal('modal-profile');
}

/**
 * Ẩn/Hiện Modal popup
 */
function toggleModal(modalId) {
    const modal = document.getElementById(modalId);
    if (!modal) return;
    if (modal.classList.contains('hidden')) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    } else {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

/**
 * Ẩn/Hiện mật khẩu
 */
function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input) return;

    if (input.type === 'password') {
        input.type = 'text';
        if (icon) icon.setAttribute('data-lucide', 'eye-off');
    } else {
        input.type = 'password';
        if (icon) icon.setAttribute('data-lucide', 'eye');
    }
    if (typeof lucide !== 'undefined') lucide.createIcons();
}

/**
 * Điền nhanh thông tin đăng nhập mẫu
 */
function quickFillLogin(username, password) {
    const uInp = document.getElementById('login-username');
    const pInp = document.getElementById('login-password');
    const form = document.getElementById('form-login');
    if (uInp) uInp.value = username;
    if (pInp) pInp.value = password;
    if (form) form.submit();
}

/**
 * Lệnh in hóa đơn
 */
function printInvoice() {
    window.print();
}
