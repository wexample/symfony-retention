<?php

namespace Wexample\SymfonyRetention\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Wexample\SymfonyRetention\Helper\RetentionHelper;
use Wexample\SymfonyRetention\Interface\RetentionPolicyInterface;
use Wexample\SymfonyRetention\Service\RetentionRegistry;
use Wexample\SymfonyRetention\Service\RetentionRunner;

/**
 * What the application lets expire and after how long, nothing applied: the
 * keys the settings take, and who said each retention.
 */
#[AsCommand(name: 'retention:list', description: 'List the retention policies of the application and how long each keeps.')]
class RetentionListCommand extends Command
{
    public function __construct(
        private readonly RetentionRegistry $registry,
        private readonly RetentionRunner $runner,
    ) {
        parent::__construct();
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        (new SymfonyStyle($input, $output))->table(
            ['Policy', 'What expires', 'Kept', 'Said by'],
            array_map(fn (RetentionPolicyInterface $policy): array => [
                $policy->getKey(),
                $policy->getLabel(),
                RetentionHelper::describe($this->runner->getRetention($policy)),
                $this->runner->isOverridden($policy) ? 'the application' : 'its package',
            ], array_values($this->registry->all()))
        );

        return Command::SUCCESS;
    }
}
