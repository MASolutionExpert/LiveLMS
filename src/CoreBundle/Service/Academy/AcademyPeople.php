<?php

declare(strict_types=1);

namespace LiveLMS\CoreBundle\Service\Academy;

use DateTime;
use DateTimeImmutable;
use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Entity\UserAuthSource;
use LiveLMS\CoreBundle\Repository\Node\UserRepository;
use LiveLMS\CoreBundle\Security\AcademyProfile;
use LiveLMS\CoreBundle\Security\Learner\LearnerAccess;
use LiveLMS\CoreBundle\Security\PasswordPolicyValidator;
use LiveLMS\CoreBundle\Security\TemporaryPasswordPolicy;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

use const FILTER_VALIDATE_EMAIL;
use const PREG_SPLIT_NO_EMPTY;

final readonly class AcademyPeople
{
    public function __construct(
        private UserRepository $users,
        private PasswordPolicyValidator $policy,
        private TemporaryPasswordPolicy $temporary
    ) {}
    public static function belongs(User $user, AccessUrl $portal): bool
    {
        return $user->isActive() && !$user->hasExpiredAt(new DateTimeImmutable()) && $user->getPortals()->exists(static fn ($k, $link) => $link->getUrl()?->getId() === $portal->getId());
    }

    public function make(array $data, ?AcademyProfile $role, User $actor, AccessUrl $portal, #[SensitiveParameter] string $password): User
    {
        [$login,$first,$last,$email,$phone] = $data;
        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9_.@-]{2,79}$/D', $login) || !filter_var($email, FILTER_VALIDATE_EMAIL) || \strlen($email) > 180 || !$first || !$last || mb_strlen($first) > 90 || mb_strlen($last) > 90 || preg_match('/[<>\x00-\x1f]/', $first.$last)) {
            throw new InvalidArgumentException('نام، نام خانوادگی، نام کاربری یا ایمیل معتبر نیست.');
        }
        if ($phone && !($phone = LearnerAccess::normalize($phone))) {
            throw new InvalidArgumentException('شماره موبایل معتبر نیست.');
        }
        if ($this->users->findByUsernameCaseInsensitive($login) || $this->users->findByEmailCaseInsensitive($email)) {
            throw new InvalidArgumentException('نام کاربری یا ایمیل قابل استفاده نیست. برای عضو موجود فقط نام کاربری را وارد کنید.');
        }
        if (\strlen($password) < 12 || \strlen($password) > 128 || $this->policy->validate($password)) {
            throw new InvalidArgumentException('رمز باید دست‌کم ۱۲ نویسه داشته باشد و ضوابط امنیتی سامانه را رعایت کند.');
        }
        $user = $this->users->createUser()->setUsername($login)->setFirstname($first)->setLastname($last)
            ->setEmail($email)->setPhone($phone ?: null)->setPlainPassword($password)->setActive(User::ACTIVE)
            ->setStatus($role ? 5 : 1)->setRoles($role ? ['ROLE_STUDENT', $role->value] : ['ROLE_GLOBAL_ADMIN', 'ROLE_ADMIN'])->setCreator($actor)->setCurrentUrl($portal)
            ->addAuthSourceByAuthentication(UserAuthSource::PLATFORM, $portal)
        ;
        $this->temporary->issue($user);
        if (!$user->getPasswordTemporaryExpiresAt()) {
            $user->markTemporaryPassword(new DateTime('+24 hours'));
        }
        $this->users->updateUser($user);

        return $user;
    }

    public function existing(string $login, AcademyProfile $role, AccessUrl $portal): User
    {
        $user = $this->users->findByUsernameCaseInsensitive(trim($login));
        if (!$user || !self::belongs($user, $portal) || (AcademyProfile::forUser($user) !== $role
            && !(AcademyProfile::Learner === $role && ['ROLE_STUDENT'] === $user->assignedPlatformRoles()))) {
            throw new InvalidArgumentException('حساب فعال با نقش مورد نظر در این سامانه پیدا نشد.');
        }

        return $user;
    }

    public function rows(Request $request): array
    {
        $form = $request->request;
        $rows = [];
        foreach (preg_split('/[\r\n,]+/', $form->getString('members'), -1, PREG_SPLIT_NO_EMPTY) as $login) {
            if ('' !== trim($login)) {
                $rows[] = [trim($login)];
            }
        }
        if (array_filter(array_map(static fn ($k) => trim($form->getString($k)), ['login', 'first', 'last', 'email', 'phone']))) {
            $rows[] = array_map(static fn ($k) => trim($form->getString($k)), ['login', 'first', 'last', 'email', 'phone']);
        }
        $file = $request->files->get('csv');
        if ($file) {
            if (!$file instanceof UploadedFile || !$file->isValid() || 'csv' !== strtolower($file->getClientOriginalExtension()) || $file->getSize() > 262144) {
                throw new InvalidArgumentException('فایل CSV معتبر تا ۲۵۶ کیلوبایت انتخاب کنید.');
            }
            $stream = fopen($file->getPathname(), 'rb');

            try {
                $header = fgetcsv($stream, 0, ',', '"', '');
                if (!$header) {
                    throw new InvalidArgumentException('فایل خالی است.');
                }
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
                if (!\in_array($header, [['username'], ['username', 'first', 'last', 'email', 'phone']], true)) {
                    throw new InvalidArgumentException('عنوان ستون‌های فایل با نمونه یکسان نیست.');
                }
                while (false !== ($line = fgetcsv($stream, 0, ',', '"', ''))) {
                    if ([null] === $line) {
                        continue;
                    }
                    if (\count($line) !== \count($header) || !mb_check_encoding($line, 'UTF-8')) {
                        throw new InvalidArgumentException('تعداد ستون‌ها یا کدگذاری UTF-8 فایل درست نیست.');
                    }
                    $line = array_map('trim', $line);
                    $rows[] = \count($line) > 1 && !array_filter(\array_slice($line, 1)) ? [$line[0]] : $line;
                }
            } finally {
                fclose($stream);
            }
        }
        if (\count($rows) > 100) {
            throw new InvalidArgumentException('در هر نوبت حداکثر ۱۰۰ نفر اضافه کنید.');
        }
        $unique = [];
        foreach ($rows as $row) {
            $key = mb_strtolower($row[0]);
            if ('' === $key || (isset($unique[$key]) && $unique[$key] !== $row)) {
                throw new InvalidArgumentException('نام کاربری خالی یا تکراری با اطلاعات متعارض است.');
            }
            $unique[$key] = $row;
        }

        return array_values($unique);
    }
}
