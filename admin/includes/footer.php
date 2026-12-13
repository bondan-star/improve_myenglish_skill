</main>
</div>
</div>

<!-- Modal Backdrop -->
<div class="modal-backdrop"></div>
<!-- Scroll Progress Indicator -->
<div class="scroll-progress"></div>

<!-- Performance Script (Load First for Optimizations) -->
<script src="<?php echo BASE_URL; ?>/assets/js/performance.js"></script>

<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // PDF Menu Toggle
        const pdfToggle = document.getElementById('pdf-toggle');
        const pdfSubmenu = document.getElementById('pdf-submenu');
        const pdfArrow = document.getElementById('pdf-arrow');

        if (pdfToggle && pdfSubmenu) {
            pdfToggle.addEventListener('click', function (e) {
                e.preventDefault();
                const isOpen = pdfSubmenu.style.maxHeight !== '0px' && pdfSubmenu.style.maxHeight !== '';

                if (isOpen) {
                    pdfSubmenu.style.maxHeight = '0';
                    pdfSubmenu.style.opacity = '0';
                    pdfSubmenu.style.marginTop = '0';
                    pdfArrow.style.transform = 'rotate(0deg)';
                } else {
                    pdfSubmenu.style.maxHeight = '250px';
                    pdfSubmenu.style.opacity = '1';
                    pdfSubmenu.style.marginTop = 'var(--spacing-2)';
                    pdfArrow.style.transform = 'rotate(180deg)';
                }
            });
        }

        // Vocabulary Menu Toggle
        const vocabToggle = document.getElementById('vocab-toggle');
        const vocabSubmenu = document.getElementById('vocab-submenu');
        const vocabArrow = document.getElementById('vocab-arrow');

        if (vocabToggle && vocabSubmenu) {
            vocabToggle.addEventListener('click', function (e) {
                e.preventDefault();
                const isOpen = vocabSubmenu.style.maxHeight !== '0px' && vocabSubmenu.style.maxHeight !== '';

                if (isOpen) {
                    vocabSubmenu.style.maxHeight = '0';
                    vocabSubmenu.style.opacity = '0';
                    vocabSubmenu.style.marginTop = '0';
                    vocabArrow.style.transform = 'rotate(0deg)';
                } else {
                    vocabSubmenu.style.maxHeight = '300px';
                    vocabSubmenu.style.opacity = '1';
                    vocabSubmenu.style.marginTop = 'var(--spacing-2)';
                    vocabArrow.style.transform = 'rotate(180deg)';
                }
            });
        }
    });
</script>
<?php if (isset($extraScripts))
    echo $extraScripts; ?>
</body>

</html>