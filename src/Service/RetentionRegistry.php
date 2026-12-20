<?php

namespace Wexample\SymfonyRetention\Service;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;

/**
 * The policies of the application, by key: every service implementing
 * RetentionPolicyInterface, whatever package it comes from.
 */
class RetentionRegistry
{
    /** @var array<string, RetentionPolicyInterface> by key, in the order of the keys */
    private readonly array $policies;

    /**
     * @param iterable<RetentionPolicyInterface> $policies
     */
    public function __construct(
        #[AutowireIterator(RetentionPolicyInterface::TAG)]
        iterable $policies,
    ) {
        $byKey = [];

        foreach ($policies as $policy) {
            $key = $policy->getKey();

            if (isset($byKey[$key])) {
                throw new LogicException(sprintf(
                    'Two retention policies share the key "%s": %s and %s.',
                    $key,
                    $byKey[$key]::class,
                    $policy::class
                ));
            }

            $byKey[$key] = $policy;
        }

        ksort($byKey);
        $this->policies = $byKey;
    }

    public function get(string $key): RetentionPolicyInterface
    {
        return $this->policies[$key] ?? throw new LogicException(sprintf(
            'No retention policy "%s"; the application has: %s.',
            $key,
            implode(', ', array_keys($this->policies)) ?: 'none'
        ));
    }

    /**
     * @return array<string, RetentionPolicyInterface>
     */
    public function all(): array
    {
        return $this->policies;
    }
}
