<?php

declare(strict_types=1);

namespace Wexample\SymfonyRetention\Tests\Fixtures\Policy;

use DateInterval;
use DateTimeImmutable;
use Exception;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;

/**
 * A policy that keeps the date it was applied with, for a test to read, and
 * answers or raises what the test says.
 */
class RecordingPolicy implements RetentionPolicyInterface
{
    /** @var list<DateTimeImmutable> */
    public array $appliedBefore = [];

    public function __construct(
        private readonly string $key,
        private readonly ?string $retention,
        private readonly int $expired = 0,
        private readonly ?Exception $failure = null,
    ) {
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getLabel(): string
    {
        return ucfirst(str_replace('_', ' ', $this->key));
    }

    public function getRetention(): ?DateInterval
    {
        return null === $this->retention ? null : new DateInterval($this->retention);
    }

    public function apply(DateTimeImmutable $before): int
    {
        $this->appliedBefore[] = $before;

        return null === $this->failure ? $this->expired : throw $this->failure;
    }
}
