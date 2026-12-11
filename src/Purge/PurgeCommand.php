<?php

declare(strict_types=1);

namespace PersonalHub\Sdk\Purge;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** `purge:deleted`: purges now what was soft-deleted more than the retention period ago. */
#[AsCommand(name: 'purge:deleted', description: 'Purge what was soft-deleted more than ' . Retention::DAYS . ' days ago (also runs daily)')]
final class PurgeCommand extends Command
{
    public function __construct(private readonly PurgeRunner $runner)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ($this->runner->run() as $name => $count) {
            $output->writeln("Purged $count $name.");
        }

        return Command::SUCCESS;
    }
}
