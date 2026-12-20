<?php

namespace Wexample\SymfonyRetention\Service;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Exception;
use LogicException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Wexample\SymfonyRetention\Class\RetentionResult;
use Wexample\SymfonyRetention\DependencyInjection\WexampleSymfonyRetentionExtension;
use Wexample\SymfonyRetention\Helper\RetentionHelper;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;

/**
 * Applies the policies: for each, how long it keeps — the application's say
 * for its key, else the policy's own —, the date that makes, and what was
 * older is the policy's to let expire. A policy keeping for good is passed
 * over.
 *
 * Run once a day by the Scheduler (applyAll()), and by hand from
 * `retention:apply`. A policy that fails — a table missing, a connection lost
 * — is logged and does not keep the next ones from running; a bug of its own,
 * a `LogicException` or an `Error`, goes through.
 */
class RetentionRunner
{
    /** How often the Scheduler runs the pass, and when in the day. */
    public const string FREQUENCY = '1 day';

    public const string FROM = '03:10';

    /**
     * @param array<string, string> $retentions by key, what the application says: an ISO 8601 duration or `forever`
     */
    public function __construct(
        private readonly RetentionRegistry $registry,
        private readonly LoggerInterface $logger,
        #[Autowire('%'.WexampleSymfonyRetentionExtension::PARAMETER_POLICIES.'%')]
        private readonly array $retentions = [],
    ) {
    }

    /**
     * @return list<RetentionResult> one per policy, in the order of their keys
     */
    public function applyAll(?DateTimeImmutable $now = null): array
    {
        $this->assertRetentionsNamePolicies();
        $now ??= new DateTimeImmutable('now', new DateTimeZone('UTC'));

        return array_values(array_map(
            fn (RetentionPolicyInterface $policy): RetentionResult => $this->applyPolicy($policy, $now),
            $this->registry->all()
        ));
    }

    public function apply(
        string $key,
        ?DateTimeImmutable $now = null
    ): RetentionResult {
        $this->assertRetentionsNamePolicies();

        return $this->applyPolicy($this->registry->get($key), $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')));
    }

    /**
     * How long the policy keeps: what the application says for its key, else
     * what the policy's package does; null: for good.
     */
    public function getRetention(RetentionPolicyInterface $policy): ?DateInterval
    {
        return isset($this->retentions[$policy->getKey()])
            ? RetentionHelper::parse($this->retentions[$policy->getKey()])
            : $policy->getRetention();
    }

    /**
     * Whether the application said how long the policy keeps, rather than its package.
     */
    public function isOverridden(RetentionPolicyInterface $policy): bool
    {
        return isset($this->retentions[$policy->getKey()]);
    }

    private function applyPolicy(
        RetentionPolicyInterface $policy,
        DateTimeImmutable $now
    ): RetentionResult {
        $retention = $this->getRetention($policy);

        if (null === $retention) {
            return new RetentionResult($policy->getKey(), $policy->getLabel(), null);
        }

        $before = $now->sub($retention);

        try {
            return new RetentionResult($policy->getKey(), $policy->getLabel(), $retention, $before, $policy->apply($before));
        } catch (LogicException $exception) {
            throw $exception;
        } catch (Exception $exception) {
            $this->logger->error('The retention policy "{policy}" could not be applied: {message}', [
                'policy' => $policy->getKey(),
                'message' => $exception->getMessage(),
                'exception' => $exception::class,
            ]);

            return new RetentionResult($policy->getKey(), $policy->getLabel(), $retention, $before, error: $exception->getMessage());
        }
    }

    /**
     * A key misspelt in the settings would leave its policy to its own
     * retention without a word.
     */
    private function assertRetentionsNamePolicies(): void
    {
        $unknown = array_diff(array_keys($this->retentions), array_keys($this->registry->all()));

        if ([] !== $unknown) {
            throw new LogicException(sprintf(
                '"wexample_symfony_retention.policies" names no policy of the application: %s; it has: %s.',
                implode(', ', $unknown),
                implode(', ', array_keys($this->registry->all())) ?: 'none'
            ));
        }
    }
}
