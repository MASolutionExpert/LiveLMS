<?php

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Controller;

use InvalidArgumentException;
use LiveLMS\CoreBundle\Entity\User;
use LiveLMS\CoreBundle\Security\Learner\LearnerAccess;
use LiveLMS\CoreBundle\Security\Learner\SmsGateway;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LearnerAccessTest extends WebTestCase
{
    use LiveLMSTestTrait;
    private const URL = 'https://sms.example.test/send';
    private const PHONE = '09000000001';
    private LearnerAccess $service;
    private User $student;
    private KernelBrowser $browser;
    private SmsGateway $fake;

    protected function setUp(): void
    {
        $_ENV['LEARNER_SMS_KEY'] = base64_encode(random_bytes(32));
        $_ENV['LEARNER_SMS_ENDPOINTS'] = self::URL;
        $this->browser = self::createClient();
        $this->browser->disableReboot();
        $this->fake = new class implements SmsGateway {
            public array $codes = [];
            public bool $ok = true;
            public function send(string $url, string $key, string $phone, string $code, string $id): bool
            {
                $this->codes[] = $code;

                return $this->ok;
            }
        };
        self::getContainer()->set(SmsGateway::class, $this->fake);
        $this->service = self::getContainer()->get(LearnerAccess::class);
        $this->student = $this->createUser('otp_test_learner');
        $this->student->setPhone(self::PHONE)->setStatus(5)->setRoles(['ROLE_STUDENT']);
        $this->getEntityManager()->flush();
    }

    protected function tearDown(): void
    {
        unset($_ENV['LEARNER_SMS_KEY'],$_ENV['LEARNER_SMS_ENDPOINTS']);
        parent::tearDown();
    }

    private function enable(): void
    {
        $this->service->configure(1, self::URL, bin2hex(random_bytes(24)), true, 0);
        self::assertTrue($this->service->available());
        $line = $this->student->getId().','.self::PHONE;
        self::assertSame(1, $this->service->approve(1, $line."\n".$line));
        self::assertSame(0, $this->service->approve(1, $line));
        self::assertSame([$this->student->getId()], $this->service->approved(0));
    }
    public function testOperatorAndSettings(): void
    {
        $manager = $this->createUser('otp_manager', role: 'ROLE_SESSION_MANAGER');
        $client = $this->browser;
        $client->loginUser($manager);
        $path = '/learner/approvals';
        $client->request('GET', $path);
        self::assertResponseStatusCodeSame(403);
        $client->loginUser($this->createUser('otp_global', role: 'ROLE_GLOBAL_ADMIN'));
        $page = $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        $key = bin2hex(random_bytes(24));
        $data = ['action' => 'settings', 'enabled' => 1, 'operator' => $manager->getId(), 'secret' => $key, 'url' => self::URL];
        $client->request('POST', $path, $data);
        self::assertResponseStatusCodeSame(403);
        $data['_token'] = $page->filter('input[name="_token"]')->attr('value');
        $client->request('POST', $path, $data);
        self::assertResponseStatusCodeSame(303);
        $client->request('GET', $path);
        self::assertStringNotContainsString($key, $client->getResponse()->getContent());
        $client->loginUser($manager);
        $page = $client->request('GET', $path);
        self::assertResponseIsSuccessful();
        $data['_token'] = $page->filter('input[name="_token"]')->attr('value');
        $client->request('POST', $path, $data);
        self::assertResponseStatusCodeSame(403);
        $client->request('POST', $path, ['_token' => $data['_token'], 'action' => 'approve', 'rows' => $this->student->getId().','.self::PHONE]);
        self::assertResponseStatusCodeSame(303);
    }
    public function testLogin(): void
    {
        $this->enable();
        $client = $this->browser;
        $page = $client->request('GET', '/learner/sign-in');
        self::assertResponseIsSuccessful();
        $data = ['phone' => self::PHONE, '_token' => $page->filter('input[name="_token"]')->attr('value')];
        $client->request('POST', '/learner/sign-in', $data);
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->fake->codes);
        $client->request('POST', '/learner/verify', $data + ['code' => $this->fake->codes[0]]);
        self::assertResponseRedirects('/', 303);
        self::assertSame($this->student->getId(), self::getContainer()->get('security.token_storage')->getToken()->getUser()->getId());
    }
    public function testLimitsAndReplay(): void
    {
        $this->enable();
        $s = $this->service;
        $s->issue('09000000002', 'ip', 's');
        self::assertCount(0, $this->fake->codes);
        $s->issue('۰۹۰۰۰۰۰۰۰۰۱', 'ip', 's');
        $code = $this->fake->codes[0];
        self::assertNull($s->verify(self::PHONE, $code, 'ip', 'other'));
        self::assertSame($this->student, $s->verify(self::PHONE, $code, 'ip', 's'));
        self::assertNull($s->verify(self::PHONE, $code, 'ip', 's'));
        $s->issue(self::PHONE, 'ip', 's');
        $s->issue(self::PHONE, 'ip', 's');
        $s->issue(self::PHONE, 'ip', 's');
        self::assertCount(3, $this->fake->codes);
        $s->revoke(1, $this->student->getId());
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[2], 'ip', 's'));
        self::assertSame([], $s->approved(0));
    }
    public function testExpiryAttemptsAndDeliveryFailure(): void
    {
        $this->enable();
        $s = $this->service;
        $s->issue(self::PHONE, 'ip', 's');
        $this->getEntityManager()->getConnection()->executeStatement("UPDATE learner_access_record SET expiry=1 WHERE reference LIKE '%:otp:%'");
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[0], 'ip', 's'));
        $s->issue(self::PHONE, 'ip', 's');
        for ($i = 0; $i < 5; ++$i) {
            self::assertNull($s->verify(self::PHONE, '000000', 'ip', 's'));
        }
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[1], 'ip', 's'));
        $this->fake->ok = false;
        $s->issue(self::PHONE, 'ip', 's');
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[2], 'ip', 's'));
    }
    public function testAccountChangesAndGatewayDisableInvalidateTickets(): void
    {
        $this->enable();
        $s = $this->service;
        $s->issue(self::PHONE, 'ip', 's');
        $this->student->setPhone('09000000003');
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[0], 'ip', 's'));
        $this->student->setPhone(self::PHONE);
        $s->issue(self::PHONE, 'ip', 's');
        $s->configure(1, self::URL, '', false, 0);
        self::assertFalse($s->available());
        $s->configure(1, self::URL, '', true, 0);
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[1], 'ip', 's'));
        $s->issue(self::PHONE, 'ip', 's');
        $this->student->addRole('ROLE_ADMIN');
        self::assertNull($s->verify(self::PHONE, $this->fake->codes[2], 'ip', 's'));
    }
    public function testUnknownNumberAndCsrf(): void
    {
        $this->enable();
        $page = $this->browser->request('GET', '/learner/sign-in');
        $this->browser->request('POST', '/learner/sign-in', ['phone' => self::PHONE]);
        self::assertResponseStatusCodeSame(403);
        $this->browser->request('POST', '/learner/sign-in', ['phone' => '09000000002', '_token' => $page->filter('input[name="_token"]')->attr('value')]);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[role="status"]');
        self::assertCount(0, $this->fake->codes);
    }
    public function testConflictRejectsBatch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->approve(1, $this->student->getId().','.self::PHONE."\n999999,".self::PHONE);
    }
}
