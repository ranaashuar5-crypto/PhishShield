<?php
$showSidebar = $showSidebar ?? (current_user() !== null);
$basePrefix = $basePrefix ?? '';
?>
<?php if ($showSidebar): ?>
        </main>
        <footer class="app-footer">
            <span>PhishShield educational security platform</span>
            <span>Results are guidance, not a guarantee.</span>
        </footer>
    </div>
<?php else: ?>
    </main>
<?php endif; ?>
<script src="<?= e($basePrefix) ?>assets/js/app.js"></script>
</body>
</html>
