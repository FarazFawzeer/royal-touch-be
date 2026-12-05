{{-- Apply the saved light/dark theme before anything is drawn (prevents a white flash between pages) --}}
<script>
    (function () {
        try {
            var raw = sessionStorage.getItem('__TAPLOX_CONFIG__') || localStorage.getItem('__TAPLOX_CONFIG__');
            var c = raw ? JSON.parse(raw) : {};
            var h = document.documentElement;
            h.setAttribute('data-bs-theme', c.theme === 'dark' ? 'dark' : 'light');
            h.setAttribute('data-sidebar-color', 'dark');
            h.setAttribute('data-topbar-color', 'light');
            h.setAttribute('data-sidebar-size', window.innerWidth <= 1140 ? 'hidden' : ((c.menu && c.menu.size) || 'default'));
            if (raw && !sessionStorage.getItem('__TAPLOX_CONFIG__')) sessionStorage.setItem('__TAPLOX_CONFIG__', raw);
        } catch (e) {}
    })();
</script>
<style>
    html { background: #f3f6f4; }
    html[data-bs-theme="dark"] { background: #0a1513; color-scheme: dark; }
</style>
<!-- Google Font Family link -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11" defer></script>
@yield('css')

@vite([ 'resources/scss/icons.scss', 'resources/scss/style.scss'])

@vite([ 'resources/js/config.js'])