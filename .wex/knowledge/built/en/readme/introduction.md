`symfony-retention` says how long an application keeps what it records, and lets it expire.

Many packages write rows that only matter for a while — the requests made to the remotes, the runs of the scheduled tasks, the closed incidents —, and each used to purge its own, by a command of its own that the application had to remember to schedule. Here each package only says **what** of its own expires and **how**: a policy, `RetentionPolicyInterface`. This bundle does the rest once for all of them:

- it applies every policy once a day, on the Scheduler;
- it lets the application say how long each keeps, by the policy's key, in one place;
- it tells what the application lets expire (`retention:list`) and what a pass took away (`retention:apply`).

A policy that fails does not keep the others from running.
