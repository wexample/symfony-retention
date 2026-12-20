<?php

namespace Wexample\SymfonyRetention\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Wexample\SymfonyRetention\Class\RetentionResult;
use Wexample\SymfonyRetention\Helper\RetentionHelper;
use Wexample\SymfonyRetention\Service\RetentionRunner;

/**
 * The pass the Scheduler runs once a day, by hand: every policy, or one.
 * Fails when a policy could not be applied.
 */
#[AsCommand(name: 'retention:apply', description: 'Let expire what each retention policy no longer keeps.')]
class RetentionApplyCommand extends Command
{
    public function __construct(
        private readonly RetentionRunner $runner,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('key', InputArgument::OPTIONAL, 'Apply this policy only.');
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $key = $input->getArgument('key');
        $results = null === $key ? $this->runner->applyAll() : [$this->runner->apply($key)];

        (new SymfonyStyle($input, $output))->table(
            ['Policy', 'What expires', 'Kept', 'Older than (UTC)', 'Expired'],
            array_map(static fn (RetentionResult $result): array => [
                $result->key,
                $result->label,
                RetentionHelper::describe($result->retention),
                $result->before?->format('Y-m-d H:i') ?? '—',
                $result->hasFailed() ? 'failed: '.$result->error : $result->expired ?? '—',
            ], $results)
        );

        foreach ($results as $result) {
            if ($result->hasFailed()) {
                return Command::FAILURE;
            }
        }

        return Command::SUCCESS;
    }
}
