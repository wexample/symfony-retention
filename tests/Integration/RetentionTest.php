<?php

namespace Wexample\SymfonyRetention\Tests\Integration;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Wexample\SymfonyRetention\Class\RetentionResult;
use Wexample\SymfonyRetention\Service\RetentionRunner;

/**
 * The fixture app holds two policies, as two packages would bring them, and
 * says for one how long it keeps.
 */
class RetentionTest extends KernelTestCase
{
    public function testAServiceImplementingTheInterfaceIsAPolicyOfTheApplication(): void
    {
        /** @var RetentionRunner $runner */
        $runner = self::getContainer()->get('test.retention_runner');

        $results = $runner->applyAll();

        $this->assertSame(
            [['fixture_archives', null], ['fixture_drafts', 4]],
            array_map(static fn (RetentionResult $result): array => [$result->key, $result->expired], $results)
        );
        // Seven days, as the application says, and not the thirty of the package.
        $this->assertEqualsWithDelta(time() - 7 * 86400, $results[1]->before->getTimestamp(), 5);
        $this->assertEquals($results[1]->before, self::getContainer()->get('fixture.policy.drafts')->appliedBefore[0]);
        $this->assertSame([], self::getContainer()->get('fixture.policy.archives')->appliedBefore);
    }

    public function testThePoliciesAreListedWithWhoSaidEachRetention(): void
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find('retention:list'));

        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        $this->assertMatchesRegularExpression('/fixture_archives\s+Fixture archives\s+forever\s+its package/', $tester->getDisplay());
        $this->assertMatchesRegularExpression('/fixture_drafts\s+Fixture drafts\s+7 days\s+the application/', $tester->getDisplay());
    }

    public function testThePassRunsFromATerminalForEveryPolicyOrOne(): void
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find('retention:apply'));

        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        $this->assertMatchesRegularExpression('/fixture_archives\s+Fixture archives\s+forever\s+—\s+—/', $tester->getDisplay());
        $this->assertMatchesRegularExpression('/fixture_drafts\s+Fixture drafts\s+7 days\s+\d{4}-\d{2}-\d{2} \d{2}:\d{2}\s+4/', $tester->getDisplay());

        $tester->execute(['key' => 'fixture_drafts']);

        $this->assertStringNotContainsString('fixture_archives', $tester->getDisplay());
        $this->assertCount(2, self::getContainer()->get('fixture.policy.drafts')->appliedBefore);
    }

    public function testThePassIsOnTheSchedulerOnceADay(): void
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find('debug:scheduler'));

        $tester->execute([]);

        $this->assertStringContainsString('RetentionRunner', $tester->getDisplay());
        $this->assertStringContainsString('every 1 day', $tester->getDisplay());
    }
}
