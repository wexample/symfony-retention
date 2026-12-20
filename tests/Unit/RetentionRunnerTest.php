<?php

declare(strict_types=1);

namespace Wexample\SymfonyRetention\Tests\Unit;

use DateTimeImmutable;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Wexample\SymfonyRetention\Class\RetentionResult;
use Wexample\SymfonyRetention\Service\RetentionRegistry;
use Wexample\SymfonyRetention\Service\RetentionRunner;
use Wexample\SymfonyRetention\Tests\Fixtures\Policy\RecordingLogger;
use Wexample\SymfonyRetention\Tests\Fixtures\Policy\RecordingPolicy;

class RetentionRunnerTest extends TestCase
{
    private RecordingLogger $logger;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->logger = new RecordingLogger();
        $this->now = new DateTimeImmutable('2026-12-20 03:10:00 UTC');
    }

    /**
     * @param list<RecordingPolicy>  $policies
     * @param array<string, string> $retentions
     */
    private function runner(
        array $policies,
        array $retentions = []
    ): RetentionRunner {
        return new RetentionRunner(new RetentionRegistry($policies), $this->logger, $retentions);
    }

    public function testEachPolicyIsAppliedWithTheDateItsRetentionMakes(): void
    {
        $calls = new RecordingPolicy('traffic_calls', 'P30D', 120);
        $runs = new RecordingPolicy('schedule_runs', 'P3M', 7);

        $results = $this->runner([$calls, $runs])->applyAll($this->now);

        // In the order of the keys, whatever order the container gave them in.
        $this->assertSame(['schedule_runs', 'traffic_calls'], array_map(static fn (RetentionResult $result): string => $result->key, $results));
        $this->assertSame('2026-11-20 03:10', $calls->appliedBefore[0]->format('Y-m-d H:i'));
        $this->assertSame('2026-09-20 03:10', $runs->appliedBefore[0]->format('Y-m-d H:i'));
        $this->assertSame(7, $results[0]->expired);
        $this->assertSame('Schedule runs', $results[0]->label);
        $this->assertEquals($runs->appliedBefore[0], $results[0]->before);
        $this->assertFalse($results[0]->hasFailed());
    }

    public function testAPolicyKeepingForGoodIsPassedOver(): void
    {
        $incidents = new RecordingPolicy('incidents', null);

        $result = $this->runner([$incidents])->applyAll($this->now)[0];

        $this->assertSame([], $incidents->appliedBefore);
        $this->assertNull($result->retention);
        $this->assertNull($result->before);
        $this->assertNull($result->expired);
    }

    public function testWhatTheApplicationSaysForAKeyWinsOverThePolicysOwn(): void
    {
        $calls = new RecordingPolicy('traffic_calls', 'P30D');
        $incidents = new RecordingPolicy('incidents', null);
        $runs = new RecordingPolicy('schedule_runs', 'P30D');
        $runner = $this->runner([$calls, $incidents, $runs], ['traffic_calls' => 'P7D', 'incidents' => 'P1Y', 'schedule_runs' => 'forever']);

        $runner->applyAll($this->now);

        $this->assertSame('2026-12-13', $calls->appliedBefore[0]->format('Y-m-d'));
        $this->assertSame('2025-12-20', $incidents->appliedBefore[0]->format('Y-m-d'));
        $this->assertSame([], $runs->appliedBefore);
        $this->assertTrue($runner->isOverridden($calls));
        $this->assertNull($runner->getRetention($runs));
    }

    public function testOnePolicyIsAppliedByItsKey(): void
    {
        $calls = new RecordingPolicy('traffic_calls', 'P30D', 3);
        $runs = new RecordingPolicy('schedule_runs', 'P30D');

        $result = $this->runner([$calls, $runs])->apply('traffic_calls', $this->now);

        $this->assertSame(3, $result->expired);
        $this->assertSame([], $runs->appliedBefore);
    }

    public function testAPolicyThatFailsIsLoggedAndDoesNotKeepTheNextFromRunning(): void
    {
        $broken = new RecordingPolicy('a_broken', 'P30D', failure: new RuntimeException('No such table.'));
        $calls = new RecordingPolicy('traffic_calls', 'P30D', 5);

        $results = $this->runner([$broken, $calls])->applyAll($this->now);

        $this->assertTrue($results[0]->hasFailed());
        $this->assertSame('No such table.', $results[0]->error);
        $this->assertNull($results[0]->expired);
        $this->assertSame(5, $results[1]->expired);
        $this->assertSame('error', $this->logger->records[0][0]);
        $this->assertSame('a_broken', $this->logger->records[0][2]['policy']);
    }

    public function testABugOfAPolicyGoesThrough(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No such column.');

        $this->runner([new RecordingPolicy('broken', 'P30D', failure: new LogicException('No such column.'))])->applyAll($this->now);
    }

    public function testAKeyTheSettingsMisspellIsRefusedRatherThanLeftUnsaid(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('names no policy of the application: trafic_calls; it has: traffic_calls.');

        $this->runner([new RecordingPolicy('traffic_calls', 'P30D')], ['trafic_calls' => 'P7D'])->applyAll($this->now);
    }

    public function testTwoPoliciesUnderOneKeyAreRefused(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Two retention policies share the key "traffic_calls"');

        new RetentionRegistry([new RecordingPolicy('traffic_calls', 'P30D'), new RecordingPolicy('traffic_calls', 'P7D')]);
    }

    public function testAnUnknownKeyNamesTheOnesThereAre(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No retention policy "nope"; the application has: traffic_calls.');

        $this->runner([new RecordingPolicy('traffic_calls', 'P30D')])->apply('nope', $this->now);
    }
}
