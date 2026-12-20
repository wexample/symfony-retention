<?php

namespace Wexample\SymfonyRetention;

use Wexample\SymfonyHelpers\Class\AbstractBundle;

/**
 * How long an application keeps what it records. Each package says what of
 * its own expires and how (RetentionPolicyInterface); this bundle applies
 * them all once a day, lets the application say how long each keeps, and
 * tells what expired.
 */
class WexampleSymfonyRetentionBundle extends AbstractBundle
{
}
