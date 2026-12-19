# Managed HTTPS in the installation wizard

This optional profile targets a dedicated IPv4 server running Apache with mod_php on port 8080, the application at /srv/livelms and Caddy 2 on ports 80 and 443. Other installations keep their existing web server setup. Only the server owner can approve a hostname. The unauthenticated installer cannot edit proxy configuration, run privileged commands or select a different hostname. HTTPS does not authenticate the installer operator. Restrict access during installation and use the installer lock after provisioning.

## Prepare a dedicated host

Point one direct A record at the public server address. Use a public DNS name (ASCII or punycode), no CDN proxy, CNAME or AAAA. Confirm inbound TCP 80/443, DNS resolution and outbound ACME access. Reserve loopback access to trusted processes. Set TRUSTED_PROXIES to 127.0.0.1. Existing sites, different application roots, private networks and external load balancers need a separately reviewed configuration.

Back up the active Caddyfile and Apache settings outside the document root. Review the three files in deploy/caddy. Copy them as root-owned, read-only files to /usr/local/lib/livelms-domain, keeping the names. Create /etc/livelms owned by root with mode 0755 and /var/lib/livelms-domain owned by www-data with mode 0700. Run the following as administrator with your own IPv4 address and domain in the two shell variables.

    php -n /usr/local/lib/livelms-domain/approve-domain.php "$PUBLIC_IPV4" "$DOMAIN"
    caddy validate --config /etc/livelms/Caddyfile
    install -m 0644 /etc/livelms/livelms-proxy.conf /etc/apache2/conf-available/livelms-proxy.conf
    a2enconf livelms-proxy
    apachectl -t && systemctl reload apache2
    install -m 0644 /etc/livelms/Caddyfile /etc/caddy/Caddyfile
    systemctl reload caddy

Never replace a shared Caddyfile with this dedicated profile. Stop on any error and restore the saved files if validation or reload fails. The server owner must review existing state before reassigning an active hostname.

## Wizard

On step 2 enter only the approved domain. Use the DNS and HTTPS button. No database or administrator credentials are needed. The wizard checks the exact name and DNS answers, records a request outside the web root and connects to loopback with the domain as TLS server name. Caddy asks the local permission endpoint before issuing. PHP checks the public certificate chain, hostname and the local proxy response. The installer redirects to the HTTPS address only after these checks. A pending result can be retried after 30 seconds. Check Caddy logs, public DNS, CAA and firewall rules first.

The wizard restarts on the HTTPS origin with the site URL fixed. The previous IP entry redirects rather than forwarding POST bodies. Keep Caddy storage, the permission endpoint, approved configuration and binding state across updates. Caddy manages renewal. Back up these files securely with the server configuration. Restore prior web server configs and disable the managed profile to roll back. Never expose a partially installed site for recovery.

Run the InstallerDomainTest PHPUnit suite and bash tests/scripts/installer-domain.sh on Linux with user namespaces, Python 3, PHP curl and Caddy available. The integration test runs local DNS and an isolated CA with no public network, production certificate or database access.
