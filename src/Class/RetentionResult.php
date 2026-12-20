<?php

namespace Wexample\SymfonyRetention\Class;

use DateInterval;
use DateTimeImmutable;

/**
 * What applying one policy gave: how long it keeps, what date that made, and
 * how many rows expired — or why none could.
 */
final readonly class RetentionResult
{
    /**
     * @param DateInterval|null      $retention how long the policy keeps; null: for good
     * @param DateTimeImmutable|null $before    what was older expired; null when nothing does
     * @param int|null               $expired   null when nothing expires, or when the policy failed
     * @param string|null            $error     what the policy raised
     */
    public function __construct(
        public string $key,
        public string $label,
        public ?DateInterval $retention,
        public ?DateTimeImmutable $before = null,
        public ?int $expired = null,
        public ?string $error = null,
    ) {
    }

    public function hasFailed(): bool
    {
        return null !== $this->error;
    }
}
