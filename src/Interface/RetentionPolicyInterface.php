<?php

namespace Wexample\SymfonyRetention\Interface;

use DateInterval;
use DateTimeImmutable;

/**
 * What a package lets expire, and how. The package knows its table — what an
 * old row is, whether it is deleted, emptied of what names someone or summed
 * up first —; how long it is kept and when the pass runs are said once, for
 * every policy of the application (RetentionRunner).
 *
 * A service implementing it is a policy, tagged by autoconfiguration.
 */
interface RetentionPolicyInterface
{
    public const string TAG = 'wexample_symfony_retention.policy';

    /**
     * What the command, the settings and the report know it by: snake case,
     * its package first — `remote_traffic_calls`, `monitoring_incidents`.
     */
    public function getKey(): string;

    /**
     * What expires, in a few words: "Requests to the remotes".
     */
    public function getLabel(): string;

    /**
     * How long it is kept, as the package's own settings say; null: for good.
     * The application may say otherwise, by the policy's key.
     */
    public function getRetention(): ?DateInterval;

    /**
     * Lets expire what is older than $before.
     *
     * @return int the rows it deleted, emptied or summed up
     */
    public function apply(DateTimeImmutable $before): int;
}
