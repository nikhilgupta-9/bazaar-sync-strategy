</main>

<footer class="bs-footer">
    <strong><?= htmlspecialchars(SITE_NAME) ?></strong> · Standalone PHP Shared-Hosting Package (jQuery + AJAX + SSE Real-Time)
</footer>

<script>
    $(function () {
        if (window.BazaarSync) {
            window.BazaarSync.initSelects(document);
        }
        $("#bs-theme-toggle").on("click", function () {
            var cur = document.documentElement.getAttribute("data-theme") === "light" ? "dark" : "light";
            document.documentElement.setAttribute("data-theme", cur);
            try { localStorage.setItem("bazaar_php_theme", cur); } catch (e) {}
        });
    });
</script>
</body>
</html>
