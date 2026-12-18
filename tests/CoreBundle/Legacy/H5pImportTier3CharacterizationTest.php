<?php

/* For licensing terms, see /license.txt */

declare(strict_types=1);

namespace LiveLMS\Tests\CoreBundle\Legacy;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\TableNotFoundException;
use H5pImportPlugin;
use LiveLMS\CoreBundle\Framework\Container;
use ReflectionMethod;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session as HttpSession;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Characterization tests for H5pImportPlugin::fixTotalTimeInLpItemView(): the learning path item view takes the sum
 * of the time recorded in the H5P results of that user for that view (c_lp_item_view, plugin_h5p_import_results).
 */
final class H5pImportTier3CharacterizationTest extends KernelTestCase
{
    private int $userId;
    private int $otherId;
    private int $courseId;
    private int $contentId;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = self::getContainer();
        Container::setContainer($container);
        Container::setLegacyServices($container);
        $session = new HttpSession(new MockArraySessionStorage());
        Container::setSession($session);
        $request = Request::create('/plugin/H5pImport/start.php');
        $request->setSession($session);
        $request->setLocale('en_US');
        Container::setRequest($request);

        // PostgreSQL DDL participates in the test transaction. Keep all foreign keys active.
        H5pImportPlugin::create()->install();
        [$this->userId, $this->otherId] = array_map('intval', $this->conn()->fetchFirstColumn('SELECT id FROM "user" ORDER BY id LIMIT 2'));
        $this->courseId = (int) $this->conn()->fetchOne('SELECT id FROM course ORDER BY id LIMIT 1');
        $this->contentId = (int) $this->conn()->fetchOne(
            "INSERT INTO plugin_h5p_import (c_id, path, relative_path, created_at, modified_at)
             VALUES (?, 'fixture', 'fixture', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP) RETURNING iid",
            [$this->courseId]
        );
    }

    /**
     * The schema SQL SchemaTool generates includes php_session (PdoSessionHandlerSchemaListener): running it as is fails
     * on create and would delete every session on drop. The statements naming it must be skipped, the others run.
     */
    public function testTheSchemaSqlSkipsThePhpSessionTableOfTheSessionHandler(): void
    {
        $method = new ReflectionMethod(H5pImportPlugin::class, 'executeSchemaSql');
        $plugin = H5pImportPlugin::create();

        // A statement on a table that does not exist fails when it is run, so a skipped one is the proof it was not.
        $method->invoke($plugin, ['DROP TABLE nonexistent_php_session_probe']);
        $this->assertTrue(true, 'The statement naming php_session was not executed');

        $this->expectException(TableNotFoundException::class);
        $method->invoke($plugin, ['DROP TABLE nonexistent_h5p_probe']);
    }

    public function testTheViewTakesTheSumOfTheUsersResultTimesAndTheSumIsReturned(): void
    {
        $view = $this->itemView(5, 'completed');
        $this->insertResult($this->userId, $view, 30);
        $this->insertResult($this->userId, $view, 12);
        $this->insertResult($this->otherId, $view, 1000);
        $otherView = $this->itemView(9, 'completed');
        $this->insertResult($this->userId, $otherView, 500);

        $this->assertSame(42, H5pImportPlugin::fixTotalTimeInLpItemView($view, $this->userId));

        $row = $this->viewRow($view);
        $this->assertSame('42', (string) $row['total_time']);
        $this->assertSame('completed', $row['status'], 'The status is kept when there is time');
        $this->assertSame('9', (string) $this->viewRow($otherView)['total_time'], 'Another view is not touched');
    }

    public function testWithoutAnyTimeTheViewIsResetToNotAttempted(): void
    {
        $view = $this->itemView(77, 'incomplete');
        $this->insertResult($this->otherId, $view, 1000);
        $zero = $this->itemView(78, 'completed');
        $this->insertResult($this->userId, $zero, 0);

        $this->assertSame(0, H5pImportPlugin::fixTotalTimeInLpItemView($view, $this->userId));
        $row = $this->viewRow($view);
        $this->assertSame('0', (string) $row['total_time']);
        $this->assertSame('not attempted', $row['status']);

        $this->assertSame(0, H5pImportPlugin::fixTotalTimeInLpItemView($zero, $this->userId));
        $this->assertSame('not attempted', $this->viewRow($zero)['status']);
    }

    public function testAnUnknownViewReturnsZeroAndWritesNothing(): void
    {
        $view = $this->itemView(5, 'completed');
        $this->insertResult($this->userId, $view, 30);

        $this->assertSame(0, H5pImportPlugin::fixTotalTimeInLpItemView($view + 100000, $this->userId));
        $this->assertSame('5', (string) $this->viewRow($view)['total_time']);
    }

    private function conn(): Connection
    {
        return self::getContainer()->get('doctrine')->getConnection();
    }

    private function itemView(int $totalTime, string $status): int
    {
        return (int) $this->conn()->fetchOne(
            'INSERT INTO c_lp_item_view (lp_item_id, lp_view_id, view_count, start_time, total_time, score, status, core_exit)
             VALUES (NULL, NULL, 1, 0, ?, 0, ?, \'none\') RETURNING iid',
            [$totalTime, $status]
        );
    }

    private function insertResult(int $user, int $view, int $time): void
    {
        $this->conn()->executeStatement(
            "INSERT INTO plugin_h5p_import_results (c_id, session_id, plugin_h5p_import_id, user_id, c_lp_item_view_id, start_time, total_time, score, max_score, created_at, modified_at)
             VALUES (?, NULL, ?, ?, ?, 0, ?, 0, 0, '2030-01-02 03:04:05', '2030-01-02 03:04:05')",
            [$this->courseId, $this->contentId, $user, $view, $time]
        );
    }

    private function viewRow(int $view): array
    {
        return $this->conn()->fetchAssociative('SELECT total_time, status FROM c_lp_item_view WHERE iid = ?', [$view]);
    }
}
