<?php
/**
 * Website Penerbit EduSupport — www.cvedusupport.com
 * Semua alamat diarahkan ke file ini oleh .htaccess.
 */
require __DIR__ . '/app/bootstrap.php';

$path = current_path();
if ($path === 'admin' || strpos($path, 'admin/') === 0) {
    require APP . '/routes_admin.php';
    route_admin($path);
} else {
    require APP . '/routes_public.php';
    route_public($path);
}
