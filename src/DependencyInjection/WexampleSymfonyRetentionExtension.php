<?php

namespace Wexample\SymfonyRetention\DependencyInjection;

use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\DependencyInjection\AbstractWexampleSymfonyExtension;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;

class WexampleSymfonyRetentionExtension extends AbstractWexampleSymfonyExtension
{
    public const string PARAMETER_POLICIES = 'wexample_symfony_retention.policies';

    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $config = $this->processConfiguration(new Configuration(), $configs);

        $container->setParameter(self::PARAMETER_POLICIES, $config['policies']);

        // Implementing the interface is enough to be a policy.
        $container
            ->registerForAutoconfiguration(RetentionPolicyInterface::class)
            ->addTag(RetentionPolicyInterface::TAG);

        $this->loadConfig(
            __DIR__,
            $container
        );
    }
}
