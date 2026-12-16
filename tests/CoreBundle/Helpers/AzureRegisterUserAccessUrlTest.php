<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Helpers;

use Doctrine\ORM\EntityManagerInterface;
use LiveLMS\CoreBundle\Entity\AccessUrl;
use LiveLMS\CoreBundle\Entity\AccessUrlRelUser;
use LiveLMS\CoreBundle\Entity\ExtraField;
use LiveLMS\CoreBundle\Entity\ExtraFieldValues;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Entity\UserAuthSource;
use LiveLMS\CoreBundle\Helpers\AccessUrlHelper;
use LiveLMS\CoreBundle\Helpers\AuthenticationConfigHelper;
use LiveLMS\CoreBundle\Helpers\AzureAuthenticatorHelper;
use LiveLMS\CoreBundle\Helpers\LanguageHelper;
use LiveLMS\CoreBundle\Helpers\UserHelper;
use LiveLMS\CoreBundle\Repository\ExtraFieldRepository;
use LiveLMS\CoreBundle\Repository\ExtraFieldValuesRepository;
use LiveLMS\CoreBundle\Repository\LanguageRepository;
use LiveLMS\CoreBundle\Repository\Node\AccessUrlRepository;
use LiveLMS\CoreBundle\Repository\Node\UserRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

/**
 * access_url_rel_user and user_auth_source decide where an account may log in. An Azure
 * login links an existing account found by existing_user_verification_order (BT#23449)
 * and gives it the Azure method only on a URL it already belongs to. On another URL the
 * login is refused before it changes the account.
 */
final class AzureRegisterUserAccessUrlTest extends TestCase
{
    private AccessUrl $url;

    /**
     * @var array<int, ?string> values written to the extra fields
     */
    private array $writes = [];

    protected function setUp(): void
    {
        $this->url = new AccessUrl();
        (new ReflectionProperty(AccessUrl::class, 'id'))->setValue($this->url, 1);
    }

    #[DataProvider('updateUsersProvider')]
    public function testMemberOfTheUrlGetsTheAzureMethod(bool $updateUsers): void
    {
        $user = $this->existingUser();
        $user->setPortal((new AccessUrlRelUser())->setUser($user)->setUrl($this->url));

        $this->register($user, $updateUsers);

        self::assertContains(UserAuthSource::AZURE, $user->getAuthSourcesAuthentications($this->url));
    }

    #[DataProvider('updateUsersProvider')]
    public function testAccountOutsideTheUrlIsRefusedUntouched(bool $updateUsers): void
    {
        $user = $this->existingUser();

        try {
            $this->register($user, $updateUsers);
            self::fail('An Azure login must not reach an account of another URL.');
        } catch (CustomUserMessageAuthenticationException) {
        }

        self::assertSame('jdoe@contoso.com', $user->getUsername());
        self::assertSame([UserAuthSource::PLATFORM], $user->getAuthSourcesAuthentications($this->url));
        self::assertFalse($this->url->hasUser($user));
        self::assertSame([], $this->writes);
    }

    /**
     * One object id belongs to one account: a login matched by e-mail must not copy the
     * object id that another account already holds.
     */
    #[DataProvider('updateUsersProvider')]
    public function testObjectIdHeldByAnotherAccountIsNotCopied(bool $updateUsers): void
    {
        $user = $this->existingUser();
        $user->setPortal((new AccessUrlRelUser())->setUser($user)->setUrl($this->url));

        try {
            $this->register($user, $updateUsers, uidHolders: [9]);
            self::fail('An object id held by another account must not be bound again.');
        } catch (CustomUserMessageAuthenticationException) {
        }

        self::assertSame([], $this->writes);
    }

    /**
     * @return iterable<string, array{bool}>
     */
    public static function updateUsersProvider(): iterable
    {
        yield 'update_users on' => [true];

        yield 'update_users off' => [false];
    }

    private function existingUser(): User
    {
        $user = (new User())
            ->setUsername('jdoe@contoso.com')
            ->setEmail('jdoe@contoso.com')
            ->addAuthSourceByAuthentication(UserAuthSource::PLATFORM, $this->url)
        ;
        (new ReflectionProperty(User::class, 'id'))->setValue($user, 7);

        return $user;
    }

    /**
     * @param array<int, int> $uidHolders accounts that already hold the object id
     */
    private function register(User $existingUser, bool $updateUsers, array $uidHolders = []): void
    {
        $accessUrlRepo = $this->createStub(AccessUrlRepository::class);
        $accessUrlRepo->method('getFirstId')->willReturn(1);
        $accessUrlRepo->method('find')->willReturn($this->url);
        $accessUrlHelper = new AccessUrlHelper($accessUrlRepo, new RequestStack());

        $extraFieldRepo = $this->createStub(ExtraFieldRepository::class);
        $extraFieldRepo->method('findByVariable')->willReturn(new ExtraField());

        $valuesRepo = $this->createStub(ExtraFieldValuesRepository::class);
        $valuesRepo->method('findByVariableAndValue')->willReturnCallback(
            fn (ExtraField $field, int|string|null $value): array => 'object-id' === $value
                ? array_map(function (int $id): ExtraFieldValues {
                    $holder = $this->createStub(ExtraFieldValues::class);
                    $holder->method('getItemId')->willReturn($id);

                    return $holder;
                }, $uidHolders)
                : []
        );
        $valuesRepo->method('updateItemData')->willReturnCallback(
            function (ExtraField $field, User $user, ?string $data): null {
                $this->writes[] = $data;

                return null;
            }
        );

        $userRepo = $this->createStub(UserRepository::class);
        $userRepo->method('findByEmailCaseInsensitive')->willReturn($existingUser);

        $configHelper = new AuthenticationConfigHelper(
            new ParameterBag([
                'authentication' => [
                    'default' => [
                        'oauth2' => [
                            'azure' => [
                                'enabled' => true,
                                'tenant' => 'contoso.com',
                                'provisioning' => false,
                                'update_users' => $updateUsers,
                                'existing_user_verification_order' => '',
                            ],
                        ],
                    ],
                ],
            ]),
            $accessUrlHelper,
        );

        $helper = new AzureAuthenticatorHelper(
            $valuesRepo,
            $extraFieldRepo,
            $userRepo,
            $this->createStub(EntityManagerInterface::class),
            $accessUrlHelper,
            new LanguageHelper(
                $this->createStub(LanguageRepository::class),
                new RequestStack(),
                (new ReflectionClass(UserHelper::class))->newInstanceWithoutConstructor(),
            ),
            $configHelper,
        );

        $helper->registerUser([
            'givenName' => 'J',
            'surname' => 'Doe',
            'mail' => 'jdoe@contoso.com',
            'userPrincipalName' => 'jdoe@contoso.com',
            'mailNickname' => 'jdoe',
            'id' => 'object-id',
            'accountEnabled' => true,
        ]);
    }
}
