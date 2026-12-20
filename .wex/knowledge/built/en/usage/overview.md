## What the application lets expire

```bash
bin/console retention:list                          # every policy, how long it keeps, and who said so
bin/console retention:apply                         # the pass, now
bin/console retention:apply remote_traffic_calls    # one policy
```

`retention:apply` fails when a policy could not be applied, and says which.

## A package's policy

A service implementing `RetentionPolicyInterface` is a policy — autoconfiguration tags it:

```php
final class DraftRetentionPolicy implements RetentionPolicyInterface
{
    public const string KEY = 'shop_drafts';   // snake case, the package first

    public function __construct(private readonly DraftRepository $drafts) {}

    public function getKey(): string { return self::KEY; }

    public function getLabel(): string { return 'Abandoned drafts'; }

    public function getRetention(): ?DateInterval { return new DateInterval('P30D'); }   // null: kept for good

    public function apply(DateTimeImmutable $before): int
    {
        return $this->drafts->deleteBefore($before);   // what it took away
    }
}
```

The package knows its table: what an old row is, and whether it is deleted, emptied of what names someone, or summed up first. How long is the package's default (`getRetention()`), which the application overrides by key; when is the bundle's.

`apply()` is given the date before which things expire — now, less the retention — and answers how many rows it handled. What it raises is logged and told in the report, and the next policy runs; a bug of its own, a `LogicException` or an `Error`, goes through.

## A package that does not require this bundle

A package may bring its policy without depending on `symfony-retention`: it suggests it, keeps the policy in its services, and has its extension drop the policy when the application does not have the bundle — as `symfony-monitoring` does:

```php
if (! in_array(WexampleSymfonyRetentionBundle::class, $container->getParameter('kernel.bundles'), true)) {
    $container->removeDefinition(IncidentRetentionPolicy::class);
}
```

An application without the bundle builds as before, and nothing of that package expires but by the package's own means.

## The policies of the suite

| Key | What expires | Kept | Package |
|---|---|---|---|
| `remote_traffic_calls` | Requests to the remotes | 30 days | `symfony-remote-traffic`, which requires this bundle |
| `schedule_runs` | Runs of the scheduled tasks, those still running left alone | 30 days | `symfony-schedule` |
| `monitoring_incidents` | Closed incidents | `retention_days` of `symfony-monitoring`, 180 by default | `symfony-monitoring` |
| `api_batch_keys` | Keys of the batch items received | `batch.retention` of `symfony-api`, 30 days by default | `symfony-api`, where batches are received |
| `activity_<category>` | The activity of one category, deleted or anonymized as it says | The category's `retention_days`; for good by default | `symfony-activity`, one per category declared |

Not among them, on purpose: `symfony-analytics` rolls its finished months up before it deletes and does so by itself once a day (`auto_maintenance`); `symfony-tunnels` drops its expired sessions every fifteen minutes, by a task of its own.
