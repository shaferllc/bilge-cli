<?php

declare(strict_types=1);

namespace Bilge\Cli\Command;

use GuzzleHttp\Client;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Base for commands that call write-only ingest endpoints with the project API key (not the Sanctum token).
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
        $this->addOption('api-key', null, InputOption::VALUE_REQUIRED, 'Project ingest API key (env BILGE_PROJECT_API_KEY or BILGE_INGEST_API_KEY)');
    }

    /**
     * @return array{0: string, 1: string} [baseUrl, apiKey]; empty strings when unset
     */
    protected function resolveCredentials(InputInterface $input): array
    {
        $base = $this->optionString($input, 'base-url') ?: (string) (getenv('BILGE_BASE_URL') ?: '');
        $key = $this->optionString($input, 'api-key') ?: (string) (getenv('BILGE_PROJECT_API_KEY') ?: getenv('BILGE_INGEST_API_KEY') ?: '');

        return [rtrim(trim($base), '/'), $key];
    }

    protected function httpClient(string $base, string $key): Client
    {
        return $this->http ?? new Client([
            'base_uri' => $base,
            'timeout' => 120,
            'http_errors' => false,
            'headers' => [
                'X-Api-Key' => $key,
                'Accept' => 'application/json',
            ],
        ]);
    }

    protected function optionString(InputInterface $input, string $name): string
    {
        $v = $input->getOption($name);

        return is_string($v) ? trim($v) : '';
    }
}
