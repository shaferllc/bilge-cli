<?php

declare(strict_types=1);

namespace Bilge\Cli\Command;

use Bilge\Cli\AuthorizedCommand;
use Bilge\Cli\ConfigStore;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'unsnooze-error', description: 'Clear snooze for an error group')]
final class UnsnoozeErrorCommand extends AuthorizedCommand
{
    public function __construct(ConfigStore $config)
    {
        parent::__construct($config);
    }

    protected function configure(): void
    {
        $this->configureBilgeOptions();
        $this->addOption('error-id', null, InputOption::VALUE_REQUIRED, 'Representative error / occurrence ULID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $eid = $this->requireUlidOption($input, $output, 'error-id', '--error-id');
        if ($eid === null) {
            return Command::FAILURE;
        }
        $data = $this->client($input)->post('api/v1/errors/'.$eid.'/unsnooze', []);

        return $this->writeFormatted($input, $output, $data, function () use ($output): void {
            $output->writeln('<info>Snooze cleared.</info>');
        });
    }
}
