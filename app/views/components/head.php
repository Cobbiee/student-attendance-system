<?php
/**
 * Performance-Optimized Head Component
 * Includes critical CSS, optimized font loading, and preconnect hints
 * 
 * Usage: include in <head> section of all pages
 * Variables:
 *   $pageTitle - Page title (required)
 *   $extraCss - Array of additional CSS files (optional)
 *   $extraJs - Array of additional JS files for head (optional)
 */

$appName = config('app.name', 'SAMS');
$title = isset($pageTitle) ? "{$pageTitle} - {$appName}" : $appName;
?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= htmlspecialchars($title) ?></title>
    <link rel="icon" type="image/png" href="/assets/images/logo.png">
    
    <!-- DNS Prefetch & Preconnect for faster external resource loading -->
    <link rel="dns-prefetch" href="https://fonts.googleapis.com">
    <link rel="dns-prefetch" href="https://fonts.gstatic.com">
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    
    <!-- Critical CSS - Inline for instant rendering (SAKOLA Theme) -->
    <style>
        /* Critical CSS for instant page render - SAKOLA Design */
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;background:#FAFBFC;min-height:100vh;font-size:14px;color:#1F2937}
        .app-container{display:flex;min-height:100vh}
        .main-content{flex:1;margin-left:260px;padding:32px;background:#FAFBFC}
        .sidebar{width:260px;min-height:100vh;background:linear-gradient(180deg,#1E1B4B 0%,#2D2A5D 100%);position:fixed;left:0;top:0;z-index:100}
        @media(max-width:1024px){.main-content{margin-left:80px;padding:24px}.sidebar{width:80px}}
        @media(max-width:768px){.main-content{margin-left:0;padding:16px;padding-top:80px}.sidebar{transform:translateX(-100%);width:260px}}
        
        /* Loading skeleton */
        .loading-skeleton{background:linear-gradient(90deg,#f0f0f0 25%,#e0e0e0 50%,#f0f0f0 75%);background-size:200% 100%;animation:shimmer 1.5s infinite}
        @keyframes shimmer{0%{background-position:200% 0}100%{background-position:-200% 0}}
        
        /* Instant button feedback */
        .btn{cursor:pointer;user-select:none;-webkit-tap-highlight-color:transparent;border-radius:12px}
        .btn:active{transform:scale(0.98);opacity:0.9}
        a,button{cursor:pointer;-webkit-tap-highlight-color:transparent}
        a:active,button:active{opacity:0.8}
    </style>
    
    <!-- Non-blocking font loading with swap -->
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@500;600;700;800&display=swap"></noscript>
    
    <!-- Font Awesome - deferred loading -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"></noscript>
    
    <!-- Main stylesheets (SAKOLA Theme) -->
    <link rel="stylesheet" href="<?= asset('css/sakola-theme.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sakola-sidebar.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/sakola-components.css') ?>">
    
    <?php if (!empty($extraCss)): ?>
        <?php foreach ($extraCss as $css): ?>
    <link rel="stylesheet" href="<?= str_starts_with($css, 'http') ? $css : asset($css) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <?php if (!empty($extraJs)): ?>
        <?php foreach ($extraJs as $js): ?>
    <script src="<?= str_starts_with($js, 'http') ? $js : asset($js) ?>" defer></script>
        <?php endforeach; ?>
    <?php endif; ?>
