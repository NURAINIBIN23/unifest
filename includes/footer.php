    </main>
    <footer class="site-footer">
        <div class="site-footer__inner">
            <span>&copy; <?= date('Y') ?> UniFest · Faculty of Computing and Informatics, Universiti Malaysia Sabah</span>
            <span class="site-footer__links">
                <a href="index.php">Explore events</a>
                <?php if (!is_logged_in()): ?><a href="register.php">Create account</a><?php endif; ?>
                <?php if (!has_role('admin')): ?>
                    <a href="admin_login.php" class="footer-admin-link">Admin Portal</a>
                <?php endif; ?>
            </span>
        </div>
    </footer>
</body>
</html>
