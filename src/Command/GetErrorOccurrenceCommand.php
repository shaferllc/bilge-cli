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

#[AsCommand(name: 'get-error-occurrence', description: 'Show one occurrence (full detail)')]
final class GetErrorOccurrenceCommand extends AuthorizedCommand
{
    public function __construct(ConfigStore $config)
    {
        parent::__construct($config);
    }

    protected function configure(): void
    {
        $this->configureBilgeOptions();
        $this->addOption('occurrence-id', null, InputOption::VALUE_REQUIRED, 'Error event / occurrence ULID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = $this->requireUlidOption($input, $output, 'occurrence-id', '--occurrence-id');
        if ($id === null) {
            return Command::FAILURE;
        }
        $data = $this->client($input)->get('api/v1/error-occurrences/'.$id);

        return $this->writeFormatted($input, $output, $data);
    }
}
