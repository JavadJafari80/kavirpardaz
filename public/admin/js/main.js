document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('sidebar');
    const mainViewport = document.querySelector('.main-viewport');
    const desktopTrigger = document.getElementById('desktop-trigger');
    const mobileTrigger = document.getElementById('mobile-trigger');
    const userDropdown = document.getElementById('user-dropdown');

    // ۱. مدیریت کوچک و بزرگ شدن سایدبار در دسکتاپ
    if (desktopTrigger) {
        desktopTrigger.addEventListener('click', () => {
            sidebar.classList.toggle('collapsed');
            if(mainViewport) mainViewport.classList.toggle('expanded');

            // بستن تمام زیرمنوها هنگام کوچک کردن سایدبار برای دیزاین تمیزتر
            if(sidebar.classList.contains('collapsed')) {
                document.querySelectorAll('.menu-sub').forEach(sub => {
                    sub.classList.remove('show');
                    sub.style.maxHeight = null;
                });
                document.querySelectorAll('.menu-item').forEach(item => item.classList.remove('expanded'));
            }
        });
    }

    // ۲. منوی همبرگری موبایل
    if (mobileTrigger) {
        mobileTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            sidebar.classList.toggle('mobile-open');
        });
    }

    // ۳. انیمیشن آکاردئونی روان زیرمنوها هنگام کلیک کاربر
    const menuTriggers = document.querySelectorAll('.has-children > .menu-link');
    menuTriggers.forEach(trigger => {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();

            if (sidebar.classList.contains('collapsed')) return;

            const parentLi = this.parentElement;
            const subMenu = parentLi.querySelector('.menu-sub');

            if (subMenu) {
                // سیستم آکاردئون تک‌کاناله (بستن بقیه منوها)
                document.querySelectorAll('.has-children').forEach(item => {
                    if (item !== parentLi && item.classList.contains('expanded')) {
                        item.classList.remove('expanded');
                        const openSub = item.querySelector('.menu-sub');
                        if (openSub) {
                            openSub.classList.remove('show');
                            openSub.style.maxHeight = null;
                        }
                    }
                });

                // توگل کردن منوی کلیک شده
                if (parentLi.classList.contains('expanded')) {
                    parentLi.classList.remove('expanded');
                    subMenu.classList.remove('show');
                    subMenu.style.maxHeight = null;
                } else {
                    parentLi.classList.add('expanded');
                    subMenu.classList.add('show');
                    subMenu.style.maxHeight = subMenu.scrollHeight + "px";
                }
            }
        });
    });

    // ۴. باز و بسته شدن دراپ‌داون پروفایل کاربری
    if (userDropdown) {
        const toggleBtn = userDropdown.querySelector('.dropdown-toggle-btn');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                userDropdown.classList.toggle('active');
            });
        }
    }

    // ۵. رویداد کلیک سراسری خارج از المان‌ها برای بستن خودکار
    document.addEventListener('click', (e) => {
        if (userDropdown && !userDropdown.contains(e.target)) {
            userDropdown.classList.remove('active');
        }
        if (window.innerWidth <= 768) {
            if (sidebar && !sidebar.contains(e.target) && mobileTrigger && !mobileTrigger.contains(e.target)) {
                sidebar.classList.remove('mobile-open');
            }
        }
    });

    // 🔴 بخش کد قدیمی setActiveMenuItem و کدهای بعد از آن کاملاً حذف شدند.
});