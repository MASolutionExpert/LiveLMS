<?php

declare(strict_types=1);

// Run from a reviewed, administrator-owned copy. Never source PHP code from the web application as root.
if ('cli' !== \PHP_SAPI || 3 !== $argc || !filter_var($argv[1], \FILTER_VALIDATE_IP, \FILTER_FLAG_IPV4 | \FILTER_FLAG_GLOBAL_RANGE)) {
    exit(1);
}
$host = strtolower($argv[2]);
if (!filter_var($host, \FILTER_VALIDATE_DOMAIN, \FILTER_FLAG_HOSTNAME) || !preg_match('/\A[a-z0-9.-]+\.[a-z]{2,63}\z/', $host) || preg_match('/\.(?:test|invalid|localhost|local|internal|example|onion)\z/', $host)) {
    exit(1);
}
$template = file_get_contents(__DIR__.'/Caddyfile');
if (false === $template || 1 !== substr_count($template, 'DOMAIN_PLACEHOLDER')) {
    exit(1);
}
$proxy = file_get_contents(__DIR__.'/livelms-proxy.conf');
if (false === $proxy || !str_contains($proxy, 'DOMAIN_PLACEHOLDER')) {
    exit(1);
}
$path = '/etc/livelms/installer-domain.json';
if (file_exists('/var/lib/livelms-domain/requested')) {
    fwrite(\STDERR, "Domain already requested. Review the existing binding before changing it.\n");

    exit(1);
}
$apache = tempnam('/etc/livelms', 'apache-');
if (!$apache || !file_put_contents($apache, str_replace('DOMAIN_PLACEHOLDER', $host, $proxy)) || !chmod($apache, 0644) || !rename($apache, '/etc/livelms/livelms-proxy.conf')) {
    exit(1);
}
$site = tempnam('/etc/livelms', 'site-');
if (!$site || !file_put_contents($site, str_replace('DOMAIN_PLACEHOLDER', $host, $template)) || !chmod($site, 0644) || !rename($site, '/etc/livelms/Caddyfile')) {
    exit(1);
}
$temp = tempnam('/etc/livelms', 'domain-');
if (!$temp || !file_put_contents($temp, json_encode(['ip' => $argv[1], 'domain' => $host], \JSON_THROW_ON_ERROR)) || !chmod($temp, 0644) || !rename($temp, $path)) {
    exit(1);
}
