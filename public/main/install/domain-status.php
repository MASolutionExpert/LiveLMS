<?php

declare(strict_types=1);

use LiveLMS\CoreBundle\Installer\InstallerDomain;

require_once __DIR__.'/../../../vendor/autoload.php';

header('Cache-Control: no-store');
header('Content-Type: text/plain');
http_response_code(403);
if ('127.0.0.1' !== ($_SERVER['REMOTE_ADDR'] ?? null) || 'GET' !== ($_SERVER['REQUEST_METHOD'] ?? null)) {
    exit;
}
$requested = InstallerDomain::state('requested', InstallerDomain::configuration());
if (!$requested) {
    exit;
}
// Caddy asks over loopback. A proxied public request must never authorize issuance.
if ('127.0.0.1:8080' === ($_SERVER['HTTP_HOST'] ?? '') && !isset($_SERVER['HTTP_X_FORWARDED_FOR']) && $requested === ($_GET['domain'] ?? null)) {
    http_response_code(204);
} elseif (InstallerDomain::proxied($_SERVER, $requested)) {
    http_response_code(200);
    echo 'livelms-https:'.$requested;
}
