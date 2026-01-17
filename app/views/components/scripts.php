<?php
/**
 * Performance-Optimized Footer Scripts Component
 * Includes deferred JavaScript loading and initialization
 * 
 * Usage: include at end of <body> section of all pages
 * Variables:
 *   $extraScripts - Array of additional script files (optional)
 *   $inlineScript - Inline JavaScript to execute (optional)
 */
?>
    <!-- Core Scripts - Deferred for performance -->
    <script src="<?= asset('js/sidebar.js') ?>" defer></script>
    <script src="<?= asset('js/navbar.js') ?>" defer></script>
    
    <?php if (!empty($extraScripts)): ?>
        <?php foreach ($extraScripts as $script): ?>
    <script src="<?= str_starts_with($script, 'http') ? $script : asset($script) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (!empty($inlineScript)): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?= $inlineScript ?>
        });
    </script>
    <?php endif; ?>
    
    <!-- Performance Enhancement Script -->
    <script>
        // Instant click feedback
        document.addEventListener('click', function(e) {
            const btn = e.target.closest('.btn, button, a[href]');
            if (btn && !btn.classList.contains('disabled') && !btn.disabled) {
                // Add visual feedback immediately
                btn.style.transform = 'scale(0.97)';
                btn.style.opacity = '0.85';
                
                // Reset after short delay
                requestAnimationFrame(function() {
                    setTimeout(function() {
                        btn.style.transform = '';
                        btn.style.opacity = '';
                    }, 100);
                });
            }
        }, { passive: true });
        
        // Preload linked pages on hover for faster navigation
        let preloadedLinks = new Set();
        document.addEventListener('mouseover', function(e) {
            const link = e.target.closest('a[href^="/"], a[href^="./"]');
            if (link && !preloadedLinks.has(link.href) && link.href.endsWith('.php')) {
                preloadedLinks.add(link.href);
                const preload = document.createElement('link');
                preload.rel = 'prefetch';
                preload.href = link.href;
                document.head.appendChild(preload);
            }
        }, { passive: true });
        
        // Remove console logs in production for better performance
        if (window.location.hostname !== 'localhost') {
            console.log = function() {};
        }
    </script>
