<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Security\Learner;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Entity\UserAuthSource;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AuthenticationConfigHelper;
use LiveLMS\CoreBundle\Security\PasswordRenewalPolicy;
use LiveLMS\CoreBundle\Security\TwoFactor\TwoFactorPolicy;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use const JSON_THROW_ON_ERROR;

final class LearnerAccess
{
    public function __construct(
        private Connection $db,
        private EntityManagerInterface $em,
        private AccessUrlHelper $urls,
        private AuthenticationConfigHelper $auth,
        private TwoFactorPolicy $mfa,
        private PasswordRenewalPolicy $renewal,
        private SmsGateway $gateway,
        #[Autowire('%env(default::LEARNER_SMS_KEY)%')]
        private ?string $master,
        #[Autowire('%env(default::LEARNER_SMS_ENDPOINTS)%')]
        private ?string $endpoints
    ) {}

    public static function normalize(#[SensitiveParameter] string $value): ?string
    {
        $value = strtr(trim($value), array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789')));
        $value = str_replace([' ', '-', '(', ')'], '', $value);

        return preg_match('/^(?:(?:\+|00)?98|0)(9[0-9]{9})$/D', $value, $m) ? '+98'.$m[1] : null;
    }
    public function endpoints(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $this->endpoints ?? '')), static fn ($url) => 1 === preg_match('~^https://[a-z0-9.-]+(?::\d+)?(?:/[\w./-]*)?$~iD', $url)));
    }
    private function key(): string
    {
        $key = base64_decode($this->master ?? '', true);

        return false !== $key && 32 === \strlen($key) ? $key : '';
    }
    private function ref(string $id): string
    {
        return $this->urls->getCurrent()->getId().':'.$id;
    }
    private function get(string $id): array
    {
        $value = $this->db->fetchOne('SELECT payload FROM learner_access_record WHERE reference=? AND (expiry IS NULL OR expiry>?)', [$this->ref($id), time()]);

        return $value ? json_decode($value, true, 512, JSON_THROW_ON_ERROR) : [];
    }
    private function put(string $id, array $value, ?int $ttl = null): void
    {
        $this->db->executeStatement('INSERT INTO learner_access_record(reference,payload,expiry) VALUES (?,?,?) ON CONFLICT(reference) DO UPDATE SET payload=EXCLUDED.payload, expiry=EXCLUDED.expiry', [$this->ref($id), json_encode($value, JSON_THROW_ON_ERROR), null !== $ttl ? time() + $ttl : null]);
    }
    private function remove(string $id): void
    {
        $this->db->delete('learner_access_record', ['reference' => $this->ref($id)]);
    }
    private function locked(callable $fn): mixed
    {
        return $this->db->transactional(function () use ($fn) {
            $this->db->fetchOne('SELECT pg_advisory_xact_lock(55051, ?)', [$this->urls->getCurrent()->getId()]);

            return $fn();
        });
    }
    private function audit(int $actor, string $action, array $ids): void
    {
        $this->put('audit:'.bin2hex(random_bytes(16)), ['actor' => $actor, 'action' => $action, 'users' => $ids, 'at' => time()]);
    }
    public function settings(): array
    {
        $config = $this->get('config');

        return ['url' => $config['url'] ?? '', 'enabled' => !empty($config['enabled']), 'operator' => $config['operator'] ?? 0];
    }
    public function configure(int $actor, string $url, #[SensitiveParameter] string $token, bool $enabled, int $operator): void
    {
        $this->locked(function () use ($actor, $url, $token, $enabled, $operator) {
            if (!$enabled && '' === $token && $this->get('config')) {
                $this->put('config', ['enabled' => false, 'operator' => $operator] + $this->get('config'));
            } else {
                if ('' === $this->key() || !\in_array($url, $this->endpoints(), true)) {
                    throw new InvalidArgumentException();
                }
                $old = $this->get('config');
                if ('' === $token && ($old['url'] ?? null) === $url) {
                    $cipher = $old['cipher'];
                } else {
                    if (!preg_match('/^[!-~]{1,2048}$/D', $token)) {
                        throw new InvalidArgumentException();
                    }
                    $nonce = random_bytes(24);
                    $cipher = base64_encode($nonce.sodium_crypto_secretbox($token, $nonce, $this->key()));
                }
                $this->put('config', compact('url', 'cipher', 'enabled', 'operator'));
            }
            $this->db->executeStatement('DELETE FROM learner_access_record WHERE reference LIKE ?', [$this->ref('otp:%')]);
            $this->audit($actor, 'configure', [$operator]);
        });
    }
    public function available(): bool
    {
        $portal = $this->urls->getCurrent();
        if (!$portal || 1 !== $portal->getActive() || '' === $this->key() || $this->auth->getForcedLoginMethod()) {
            return false;
        }
        $cfg = $this->settings();

        return $cfg['enabled'] && \in_array($cfg['url'], $this->endpoints(), true);
    }
    private function fingerprint(string $phone): string
    {
        return hash_hmac('sha256', $this->ref('phone:'.$phone), $this->key());
    }
    private function learner(int $id, string $fp): ?User
    {
        $user = $this->em->find(User::class, $id);
        $url = $this->urls->getCurrent();
        if (!$user || !$user->isActive() || 5 !== $user->getStatus() || !$user->isStudent() || array_diff($user->getRoles(), ['ROLE_USER', 'ROLE_STUDENT', 'ROLE_LMS_LEARNER'])
            || !$user->getAuthSourceByAuthentication(UserAuthSource::PLATFORM, $url)
            || !$user->getPortals()->exists(static fn ($k, $link) => $link->getUrl()?->getId() === $url->getId())
            || $user->hasExpiredAt(new DateTimeImmutable()) || !$user->isAccountNonExpired() || !$user->isCredentialsNonExpired()
            || $this->mfa->required($user) || $this->mfa->enrolled($user) || $this->renewal->reason($user)) {
            return null;
        }
        $phone = self::normalize((string) $user->getPhone());

        return $phone && hash_equals($fp, $this->fingerprint($phone)) ? $user : null;
    }
    public function approve(int $actor, #[SensitiveParameter] string $rows): int
    {
        if ('' === $this->key() || \strlen($rows) > 32000) {
            throw new InvalidArgumentException();
        }
        $lines = preg_split('/\R/u', trim($rows));
        if (!$lines || \count($lines) > 500) {
            throw new InvalidArgumentException();
        }
        $map = [];
        foreach ($lines as $line) {
            $pair = explode(',', trim($line));
            if (2 !== \count($pair) || !preg_match('/^[1-9]\d{0,8}$/D', trim($pair[0])) || !($phone = self::normalize($pair[1]))) {
                throw new InvalidArgumentException();
            }
            $id = (int) $pair[0];
            $fp = $this->fingerprint($phone);
            if (isset($map[$id]) && $fp !== $map[$id]) {
                throw new InvalidArgumentException();
            }
            $map[$id] = $fp;
        }
        if (\count(array_unique($map)) !== \count($map)) {
            throw new InvalidArgumentException();
        }
        foreach ($map as $id => $fp) {
            if (!$this->learner($id, $fp)) {
                throw new InvalidArgumentException();
            }
        }

        return $this->locked(function () use ($actor, $map) {
            $new = [];
            foreach ($map as $id => $fp) {
                if (($this->get('phone:'.$fp)['id'] ?? $id) !== $id || ($this->get('user:'.$id)['fp'] ?? $fp) !== $fp) {
                    throw new InvalidArgumentException();
                }
                if (!$this->get('user:'.$id)) {
                    $new[] = $id;
                }
            }
            foreach ($new as $id) {
                $fp = $map[$id];
                $this->put('user:'.$id, compact('fp', 'id'));
                $this->put('phone:'.$fp, compact('id'));
            }
            $this->audit($actor, 'approve', $new);

            return \count($new);
        });
    }
    public function approved(int $page): array
    {
        return array_map(static fn ($row) => json_decode($row, true)['id'], $this->db->fetchFirstColumn('SELECT payload FROM learner_access_record WHERE reference LIKE ? ORDER BY reference LIMIT 51 OFFSET ?', [$this->ref('user:%'), 50 * min(100000, max(0, $page))]));
    }
    public function revoke(int $actor, int $id): void
    {
        $this->locked(function () use ($actor, $id) {
            $fp = $this->get('user:'.$id)['fp'] ?? null;
            if ($fp) {
                $this->remove('phone:'.$fp);
                $this->remove('user:'.$id);
                $this->remove('otp:'.$fp);
                $this->audit($actor, 'revoke', [$id]);
            }
        });
    }
    private function limit(string $action, string $fp, string $ip): bool
    {
        $now = time();
        $send = 'send' === $action;
        $rules = ['all' => $send ? 200 : 1000, 'ip:'.hash_hmac('sha256', $ip, $this->key()) => $send ? 15 : 50, 'subject:'.$fp => $send ? 3 : 12];
        foreach ($rules as $name => $max) {
            $id = 'limit:'.$action.':'.$name;
            $recent = array_values(array_filter($this->get($id), static fn ($t) => $t > $now - 600));
            if (\count($recent) >= $max) {
                return false;
            }
            $recent[] = $now;
            $this->put($id, $recent, 600);
        }

        return true;
    }
    public function issue(#[SensitiveParameter] string $input, string $ip, string $session): void
    {
        $phone = self::normalize($input);
        if (!$phone || !$this->available()) {
            return;
        }
        $fp = $this->fingerprint($phone);
        $ticket = $this->locked(function () use ($fp, $session, $ip) {
            $this->db->executeStatement('DELETE FROM learner_access_record WHERE expiry <= ?', [time()]);
            if (!$this->limit('send', $fp, $ip)) {
                return null;
            }
            $id = $this->get('phone:'.$fp)['id'] ?? 0;
            if (!$id || !$this->learner($id, $fp)) {
                return null;
            }
            $config = $this->get('config');
            $bytes = base64_decode($config['cipher']);
            $token = sodium_crypto_secretbox_open(substr($bytes, 24), substr($bytes, 0, 24), $this->key());
            if (!$token || !$config['enabled'] || !\in_array($config['url'], $this->endpoints(), true)) {
                return null;
            }
            $code = (string) random_int(100000, 999999);
            $nonce = bin2hex(random_bytes(16));
            $mac = hash_hmac('sha256', $nonce.$session.$code, $this->key());
            $this->put('otp:'.$fp, compact('nonce', 'mac', 'id') + ['remaining' => 5, 'until' => time() + 120], 120);

            return [$config['url'], $token, $code, $nonce];
        });
        if ($ticket) {
            [$url,$token,$code,$nonce] = $ticket;
            if (!$this->gateway->send($url, $token, $phone, $code, $nonce)) {
                $this->locked(function () use ($nonce, $fp) {
                    if (($this->get('otp:'.$fp)['nonce'] ?? null) === $nonce) {
                        $this->remove('otp:'.$fp);
                    }
                });
            }
        }
    }
    public function verify(#[SensitiveParameter] string $input, #[SensitiveParameter] string $code, string $ip, string $session): ?User
    {
        $phone = self::normalize($input);
        if (!$phone || !$this->available()) {
            return null;
        }
        $fp = $this->fingerprint($phone);

        return $this->locked(function () use ($fp, $code, $session, $ip) {
            if (!$this->limit('verify', $fp, $ip)) {
                return null;
            }
            $id = 'otp:'.$fp;
            $row = $this->get($id);
            if (!$row) {
                return null;
            }
            $this->remove($id);
            $code = strtr(trim($code), array_combine(mb_str_split('۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩'), str_split('01234567890123456789')));
            if (!hash_equals($row['mac'], hash_hmac('sha256', $row['nonce'].$session.$code, $this->key()))) {
                if (--$row['remaining'] > 0) {
                    $this->put($id, $row, $row['until'] - time());
                }

                return null;
            }
            if (!$this->available() || ($this->get('phone:'.$fp)['id'] ?? null) !== $row['id'] || $row['until'] <= time()) {
                return null;
            }

            return $this->learner($row['id'], $fp);
        });
    }
}
