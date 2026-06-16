import $ from 'jquery';
window.$ = window.jQuery = $;

import 'bootstrap';
import { OverlayScrollbars } from 'overlayscrollbars';
import 'admin-lte';

document.addEventListener('DOMContentLoaded', function () {
    const sidebarWrapper = document.querySelector('.sidebar-wrapper');
    const isMobile = window.innerWidth <= 992;

    if (sidebarWrapper && !isMobile) {
        OverlayScrollbars(sidebarWrapper, {
            scrollbars: {
                theme: 'os-theme-light',
                autoHide: 'leave',
                clickScroll: true,
            },
        });
    }
});
