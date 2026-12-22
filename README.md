# symfony-retention

Version: 2.0.0

How long an application keeps what it records: each package says what expires and how, one pass applies them all every day

## Table of Contents

- [Installation](#installation)
- [Introduction](#introduction)

## Installation

```php
// config/bundles.php
Wexample\SymfonyRetention\WexampleSymfonyRetentionBundle::class => ['all' => true],
```

The pass is a task of the Symfony Scheduler, once a day: it runs wherever the application's scheduler worker does. Without a worker, `bin/console retention:apply` from a cron does the same.

```yaml
# config/packages/wexample_symfony_retention.yaml — only to say otherwise than the packages
wexample_symfony_retention:
  policies:
    remote_traffic_calls: P90D      # an ISO 8601 duration
    monitoring_incidents: forever   # never expires
```

A key no policy has is refused when the pass runs: a retention misspelt would otherwise leave its policy to its package's own without a word.

`symfony-retention` says how long an application keeps what it records, and lets it expire.

Many packages write rows that only matter for a while — the requests made to the remotes, the runs of the scheduled tasks, the closed incidents —, and each used to purge its own, by a command of its own that the application had to remember to schedule. Here each package only says **what** of its own expires and **how**: a policy, `RetentionPolicyInterface`. This bundle does the rest once for all of them:

- it applies every policy once a day, on the Scheduler;
- it lets the application say how long each keeps, by the policy's key, in one place;
- it tells what the application lets expire (`retention:list`) and what a pass took away (`retention:apply`).

A policy that fails does not keep the others from running.
