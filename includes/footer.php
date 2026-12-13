</main>

<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <p class="footer-text">
                &copy; <?php echo date('Y'); ?> English Learning. Made with <i class="fas fa-heart"
                    style="color: var(--error-500);"></i> for learning.
            </p>
            <div class="footer-links">
                <a href="<?php echo BASE_URL; ?>/public/grammar.php" class="footer-link">Grammar</a>
                <a href="<?php echo BASE_URL; ?>/public/vocabulary.php" class="footer-link">Vocabulary</a>
                <a href="<?php echo BASE_URL; ?>/public/quiz.php" class="footer-link">Quiz</a>
            </div>
        </div>
    </div>
</footer>
</div>

<!-- Scripts -->
<!-- Scroll Progress Indicator -->
<div class="scroll-progress"></div>

<!-- Core Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>const BASE_URL = '<?php echo BASE_URL; ?>';</script>

<!-- Performance Script (Load First for Optimizations) -->
<script src="<?php echo BASE_URL; ?>/assets/js/performance.js"></script>

<!-- Application Scripts -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js?v=<?php echo time(); ?>"></script>
<script src="<?php echo BASE_URL; ?>/assets/js/ai_assistant.js?v=<?php echo time(); ?>"></script>

<?php if (isset($extraScripts))
    echo $extraScripts; ?>
</body>

</html>