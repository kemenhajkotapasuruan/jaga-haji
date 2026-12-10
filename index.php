<?php

/**
 * Root front controller agar aplikasi JAGA HAJI dapat diakses langsung melalui:
 * - http://localhost/mitigasi (Laragon / XAMPP subdirectory)
 * - https://domain-anda.com (Shared Hosting cPanel / DirectAdmin public_html)
 * sekaligus tetap kompatibel penuh dengan document root standar public/ (Laragon VirtualHost / VPS).
 */
require __DIR__ . '/public/index.php';
