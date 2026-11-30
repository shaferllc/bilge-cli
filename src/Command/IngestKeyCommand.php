<?php

declare(strict_types=1);

namespace Bilge\Cli\Command;

use GuzzleHttp\Client;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Base for commands that call the privileged upload endpoints (source maps, deploys). Those refuse the
 * public project API key: they need a Bilge personal access token with the `write` ability plus the
 * project to upload to.
 */
abstract class IngestKeyCommand extends Command
{
    public function __construct(private readonly ?Client $http = null)
    {
        parent::__construct();
    }

    protected function configureIngestOptions(): void
    {
        $this->addOption('base-url', null, InputOption::VALUE_REQUIRED, 'Bilge base URL, e.g. https://bilge.example.com (env BILGE_BASE_URL)');
        $this->addOption('token', null, InputOption::VALUE_REQUIRED, 'Personal access token with the write ability (env BILGE_API_TOKEN); project API keys are refused');
        $this->addOption('project', null, InputOption::VALUE_REQUIRED, 'Project id or slug to upload to (env BILGE_PROJECT)');
    }

    /**
     * @return array{0: string, 1: string, 2: string} [baseUrl, token, project]; empty strings when unset
     */
    protected function resolveCredentials(InputInterface $input): array
    {
        $base = $this->optionString($input, 'base-url') ?: (string) (getenv('BILGE_BASE_URL') ?: '');
        $token = $this->optionString($input, 'token') ?: (string) (getenv('BILGE_API_TOKEN') ?: '');
        $project = $this->optionString($input, 'project') ?: (string) (getenv('BILGE_PROJECT') ?: '');

        return [rtrim(trim($base), '/'), $token, $project];
    }

    protected const MISSING_CREDENTIALS = 'Set --base-url/BILGE_BASE_URL, --token/BILGE_API_TOKEN (a personal access token with write, not a project API key) and --project/BILGE_PROJECT.';

    protected function httpClient(string $base): Client
    {
        return $this->http ?? new Client([
            'base_uri' => $base,
            'timeout' => 120,
            'http_errors' => false,
            'headers' => ['Accept' => 'application/json'],
        ]);
    }

    /**
     * @return array{Authorization: string}
     */
    protected function authHeaders(string $token): array
    {
        return ['Authorization' => 'Bearer '.$token];
    }

    protected function optionString(InputInterface $input, string $name): string
    {
        $v = $input->getOption($name);

        return is_string($v) ? trim($v) : '';
    }
}
