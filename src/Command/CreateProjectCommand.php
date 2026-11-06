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

#[AsCommand(name: 'create-project', description: 'Create a project in an organization')]
final class CreateProjectCommand extends AuthorizedCommand
{
    public function __construct(ConfigStore $config)
    {
        parent::__construct($config);
    }

    protected function configure(): void
    {
        $this->configureBilgeOptions();
        $this->addOption('organization-id', null, InputOption::VALUE_REQUIRED, 'Organization ULID');
        $this->addOption('name', null, InputOption::VALUE_REQUIRED, 'Project name');
        $this->addOption('team-ids', null, InputOption::VALUE_REQUIRED, 'Comma-separated team IDs (optional)');
        $this->addOption('tech-stacks', null, InputOption::VALUE_REQUIRED, 'Comma-separated tech stack slugs (optional, e.g. php,laravel,node)');
        $this->addOption('environments', null, InputOption::VALUE_REQUIRED, 'Comma-separated environment labels (optional; default presets if omitted)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $orgId = trim((string) $input->getOption('organization-id'));
        if ($orgId === '' || ! self::isValidUlid($orgId)) {
            $output->writeln('<error>--organization-id must be a valid ULID.</error>');

            return Command::FAILURE;
        }
        $name = trim((string) $input->getOption('name'));
        if ($name === '') {
            $output->writeln('<error>--name is required.</error>');

            return Command::FAILURE;
        }
        $body = [
            'name' => $name,
            'organization_id' => $orgId,
        ];
        $teams = (string) ($input->getOption('team-ids') ?? '');
        if ($teams !== '') {
            $teamIdList = array_values(array_filter(array_map('trim', explode(',', $teams)), fn (string $tid) => $tid !== ''));
            foreach ($teamIdList as $tid) {
                if (! self::isValidUlid($tid)) {
                    $output->writeln('<error>Each team ID in --team-ids must be a valid ULID.</error>');

                    return Command::FAILURE;
                }
            }
            $body['team_ids'] = $teamIdList;
        }
        $tech = trim((string) ($input->getOption('tech-stacks') ?? ''));
        if ($tech !== '') {
            $body['tech_stacks'] = array_values(array_filter(array_map('trim', explode(',', $tech))));
        }
        $envs = trim((string) ($input->getOption('environments') ?? ''));
        if ($envs !== '') {
            $body['environment_labels'] = array_values(array_filter(array_map('trim', explode(',', $envs))));
        }

        $data = $this->client($input)->post('api/v1/projects', [], $body);

        return $this->writeFormatted($input, $output, $data, function () use ($output, $data): void {
            $d = $data['data'] ?? $data;
            if (! is_array($d)) {
                return;
            }
            $output->writeln('<info>Created project '.$d['id'].': '.$d['name'].'</info>');
            if (isset($d['api_key'])) {
                $output->writeln('<comment>API key (copy now; not shown again): '.$d['api_key'].'</comment>');
            }
        });
    }
}
