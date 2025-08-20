<?php
// Global security headers configuration
function setSecurityHeaders() {
    // CORS Headers
    header('Access-Control-Allow-Origin: ' . $_ENV['APP_URL']);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');
    header('Access-Control-Allow-Credentials: true');
    
    // Security Headers
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Content Security Policy
    $cspDirectives = [
        "default-src 'self'",
        "script-src 'self' 'unsafe-inline' 'unsafe-eval'", // For inline scripts and eval
        "style-src 'self' 'unsafe-inline'", // For inline styles
        "img-src 'self' data: https:", // Allow images from HTTPS sources
        "font-src 'self'",
        "connect-src 'self'",
        "frame-src 'none'",
        "object-src 'none'",
        "base-uri 'self'"
    ];
    
    header('Content-Security-Policy: ' . implode('; ', $cspDirectives));
    
    // HSTS (uncomment in production with SSL)
    // header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    
    // Feature Policy
    header("Feature-Policy: geolocation 'none'; midi 'none'; sync-xhr 'self'; microphone 'none'; camera 'none'; magnetometer 'none'; gyroscope 'none'; speaker 'self'; fullscreen 'self'; payment 'none'");
    
    // Cache Control
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
}

// Apply security headers for all requests
setSecurityHeaders();
