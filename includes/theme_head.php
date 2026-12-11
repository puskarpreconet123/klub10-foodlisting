<script>
(function () {
    var THEME_KEY = 'k10_theme';
    var theme = 'dark';
    try {
        var saved = localStorage.getItem(THEME_KEY);
        if (saved === 'light' || saved === 'dark') {
            theme = saved;
        }
    } catch (e) {}
    document.documentElement.setAttribute('data-theme', theme);
})();
</script>
