<?php

declare(strict_types=1);

namespace Bilge\Cli\Command;

use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Records a release (and, with --environment, a deploy of it) via POST /api/v1/ingest/deploy.
 * Example: bilge deploy --release="$GIT_SHA" --environment=production --commit-sha="$GIT_SHA" --commit-range="$BASE..$GIT_SHA"
 */
#[AsCommand(name: 'deploy', description: 'Create a release and mark a deploy (POST /api/v1/ingest/deploy) with a personal access token.')]
final class DeployCommand extends IngestKeyCommand
{
    protected function configure(): void
    {
        $this->configureIngestOptions();
        $this->addOption('release', null, InputOption::VALUE_REQUIRED, 'Release identifier (version or commit sha)');
        $this->addOption('environment', null, InputOption::VALUE_REQUIRED, 'Environment being deployed to; omit to only record the release');
        $this->addOption('commit-sha', null, InputOption::VALUE_REQUIRED, 'Commit sha the release was built from (defaults to the release)');
        $this->addOption('commit-range', null, InputOption::VALUE_REQUIRED, 'Commit range since the previous release, e.g. abc123..def456 (stored for suspect commits)');
        $this->addOption('source', null, InputOption::VALUE_REQUIRED, 'Marker source: api, ci, webhook or manual', 'ci');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Print the JSON payload instead of POSTing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        [$base, $token, $project] = $this->resolveCredentials($input);
        $release = $this->optionString($input, 'release');
        $dryRun = (bool) $input->getOption('dry-run');

        if ($release === '') {
            $output->writeln('<error>--release is required.</error>');

            return Command::FAILURE;
        }
        if (! $dryRun && ($base === '' || $token === '' || $project === '')) {
            $output->writeln('<error>'.self::MISSING_CREDENTIALS.'</error>');

            return Command::FAILURE;
        }

        $body = ['release' => $release, 'source' => $this->optionString($input, 'source') ?: 'ci'];
        $environment = $this->optionString($input, 'environment');
        if ($environment !== '') {
            $body['environment'] = $environment;
        }
        if ($project !== '') {
            $body['project'] = $project;
        }
        $sha = $this->optionString($input, 'commit-sha') ?: $release;
        $body['commit_sha'] = $sha;
        $range = $this->optionString($input, 'commit-range');
        if ($range !== '') {
            $body['metadata'] = ['commit_range' => $range];
        }

        if ($dryRun) {
            $output->writeln(json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return Command::SUCCESS;
        }

        try {
            $response = $this->httpClient($base)->post('/api/v1/ingest/deploy', ['json' => $body, 'headers' => $this->authHeaders($token)]);
        } catch (GuzzleException $e) {
            $output->writeln('<error>HTTP error: '.$e->getMessage().'</error>');

            return Command::FAILURE;
        }

        if ($response->getStatusCode() !== 201) {
            $output->writeln('<error>Bilge returned HTTP '.$response->getStatusCode().': '.(string) $response->getBody().'</error>');

            return Command::FAILURE;
        }

        $output->writeln('<info>Recorded release '.$release.($environment !== '' ? ' deployed to '.$environment : '').'.</info>');

        return Command::SUCCESS;
    }
}
