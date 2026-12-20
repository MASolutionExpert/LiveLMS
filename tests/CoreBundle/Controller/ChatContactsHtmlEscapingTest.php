<?php

declare(strict_types=1);

/* For licensing terms, see /license.txt */

namespace LiveLMS\Tests\CoreBundle\Controller;

use Database;
use LiveLMS\CoreBundle\Framework\Container;
use LiveLMS\Tests\LiveLMSTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use UserManager;

/**
 * Regression test for the chat contact list advisory.
 *
 * The server builds the HTML of the contact list and the chat widget injects it as it is, so a
 * user who sets their own name to markup must not reach the screen of the people who list them.
 * The list is built by UserManager::renderCourseContacts(), which takes the user explicitly.
 */
final class ChatContactsHtmlEscapingTest extends KernelTestCase
{
    use LiveLMSTestTrait;

    public function testContactNameIsEscapedInTheContactList(): void
    {
        self::bootKernel();
        Container::setContainer(self::getContainer());

        // The legacy helpers read the user and the language from the session of the current request.
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        self::getContainer()->get('request_stack')->push($request);

        Database::setManager($this->getEntityManager());

        $viewer = $this->createUser('chat_xss_viewer');
        $contact = $this->createUser('chat_xss_contact');
        $contact->setFirstname('<img src=x onerror=alert(1)>');
        $contact->setLastname('Contact"\'<b>');

        $em = $this->getEntityManager();
        $em->persist($contact);
        $course = $this->createCourse('chat contacts');
        $course->addUserAsStudent($viewer)->addUserAsTeacher($contact);
        $em->flush();

        $html = UserManager::renderCourseContacts((int) $viewer->getId(), true);

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html, 'The name is shown, escaped.');
        $this->assertStringNotContainsString('<img src=x onerror', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }
}
