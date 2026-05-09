    </main>
    <footer class="site-footer">
        <div class="container">
            <div class="footer-inner">
                <div class="footer-brand">
                    <span class="footer-logo"><?= SITE_NAME ?></span>
                    <p class="footer-text"><?= SITE_TAGLINE ?></p>
                </div>
                <nav class="footer-nav">
                    <a href="/">Home</a>
                    <a href="/stars">Stars</a>
                    <a href="/sites">Sites</a>
                </nav>
                <p class="footer-copy">&copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuBtn')?.addEventListener('click', function() {
            document.getElementById('mainNav')?.classList.toggle('open');
        });
    </script>
</body>
</html>
