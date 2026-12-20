<?php

namespace Wexample\SymfonyRetention\DependencyInjection;

use DateInterval;
use Exception;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Wexample\SymfonyRetention\Helper\RetentionHelper;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('wexample_symfony_retention');

        $treeBuilder->getRootNode()
            ->children()
                ->arrayNode('policies')
                    ->info('How long a policy keeps, by its key, where the application says otherwise than the policy\'s package: an ISO 8601 duration — `P30D`, `P13M` —, or `forever`. `retention:list` gives the keys.')
                    ->useAttributeAsKey('key')
                    ->scalarPrototype()
                        ->validate()
                            ->ifTrue(static function (mixed $value): bool {
                                if (RetentionHelper::FOREVER === $value) {
                                    return false;
                                }

                                try {
                                    new DateInterval((string) $value);

                                    return false;
                                } catch (Exception) {
                                    return true;
                                }
                            })
                            ->thenInvalid('%s is neither an ISO 8601 duration ("P30D") nor "forever".')
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
