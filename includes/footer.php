<?php
/**
 * includes/footer.php
 * 
 * Closes HTML structure, loads JS, and renders footer.
 * Must be included after all main content.
 */
?>
    </main>

    <footer class="footer">
        <div class="container">
            <p>&copy; <?= date('Y') ?> Smart Student Management System. All rights reserved.</p>
        </div>
    </footer>

    <!-- JavaScript -->
    <script src="<?= $asset_prefix ?? 'assets/' ?>js/app.js" defer></script>
</body>
</html>