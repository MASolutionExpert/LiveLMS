#!/bin/bash
set -euo pipefail
export t=$(mktemp -d)
trap 'rm -rf -- "$t"' EXIT
unshare -Urnm bash -euo pipefail <<'INNER'
ip link set lo up
mount --make-rprivate /
export LIVELMS_MANAGED_HTTPS=1 HOME=$t XDG_DATA_HOME=$t/data XDG_CONFIG_HOME=$t/config
mkdir "$t/state"
echo '{"domain":"school.example.org","ip":"95.38.150.233"}' > "$t/config.json"
f=src/CoreBundle/Installer/InstallerDomain.php
sed "s|/etc/livelms/installer-domain.json|$t/config.json|;s|/var/lib/livelms-domain|$t/state|" "$f" > "$t/domain.php"
mount --bind "$t/domain.php" "$f"
echo 'nameserver 127.0.0.1' >"$t/resolv"
mount --bind "$t/resolv" /etc/resolv.conf
python3 - <<'PY' &
import socket,struct
s=socket.socket(socket.AF_INET,socket.SOCK_DGRAM)
s.bind(('127.0.0.1',53))
while True:
 data,addr=s.recvfrom(1024)
 q=data[12:data.index(b'\0',12)+5]
 resp=b'\xc0\x0c'+struct.pack('!HHIH',1,1,300,4)+socket.inet_aton('95.38.150.233') if q[-4:-2]==b'\0\1' else b''
 s.sendto(data[:2]+struct.pack('!HHHHH',0x8180,1,int(bool(resp)),0,0)+q+resp,addr)
PY
dns=$!
php -S 127.0.0.1:8080 -t public >"$t/php.log" 2>&1 & app=$!
sed -e 's/DOMAIN_PLACEHOLDER/school.example.org/g' -e '/^.*tls {$/!b' deploy/caddy/Caddyfile |sed '/^[[:space:]]*on_demand$/a\		issuer internal' |sed '1a\	skip_install_trust' > "$t/Caddyfile"
caddy run --config "$t/Caddyfile" > "$t/caddy.log" 2>&1 & cad=$!
trap 'kill "$dns" "$app" "$cad" 2>/dev/null || true' EXIT
sleep 2
ca=$t/data/caddy/pki/authorities/local/root.crt
php -d curl.cainfo="$ca" -r 'require "vendor/autoload.php"; $result=LiveLMS\CoreBundle\Installer\InstallerDomain::activate("school.example.org"); echo $result,PHP_EOL;exit((int)("ready"!==$result));' || { tail -10 "$t/caddy.log"|cut -c1-220; tail -7 "$t/php.log"|cut -c1-190; exit 1; }
curl --noproxy '*' -fsS --cacert "$ca" --resolve school.example.org:443:127.0.0.1 https://school.example.org/main/install/domain-status.php |grep -Fx livelms-https:school.example.org
test "$(curl --noproxy '*' -s -w '%{http_code}' -o /dev/null http://127.0.0.1:8080/main/install/domain-status.php?domain=other.example.org)" = 403
INNER
