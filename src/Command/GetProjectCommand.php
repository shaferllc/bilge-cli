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

#[AsCommand(name: 'get-project', description: 'Show one project by ID')]
final class GetProjectCommand extends AuthorizedCommand
{
    public function __construct(ConfigStore $config)
    {
        parent::__construct($config);
    }

    protected function configure(): void
    {
        $this->configureBilgeOptions();
        $this->addOption('project-id', null, InputOption::VALUE_REQUIRED, 'Project ULID');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $id = $this->requireUlidOption($input, $output, 'project-id', '--project-id');
        if ($id === null) {
            return Command::FAILURE;
        }
        $data = $this->client($input)->get('api/v1/projects/'.$id);

        return $this->writeFormatted($input, $output, $data, function () use ($output, $data): void {
            $d = $data['data'] ?? $data;
            if (! is_array($d)) {
                return;
            }
            foreach ($d as $k => $v) {
                if (is_array($v)) {
                    $output->writeln($k.': '.json_encode($v));

                    continue;
                }
                $output->writeln($k.': '.$v);
            }
        });
    }
}
