<?php

declare(strict_types=1);

namespace Bilge\Cli\Command;

use GuzzleHttp\Exception\GuzzleException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Uploads every *.map under a path to POST /api/v1/ingest/source-map for a release.
 * Example: bilge upload-sourcemaps ./dist --release="$GIT_SHA" --url-prefix='~/assets'
 */
#[AsCommand(name: 'upload-sourcemaps', description: 'Upload JavaScript source maps for a release (POST /api/v1/ingest/source-map) with a personal access token.')]
final class UploadSourcemapsCommand extends IngestKeyCommand
{
    protected function configure(): void
    {
        $this->configureIngestOptions();
        $this->addArgument('path', InputArgument::REQUIRED, 'Directory (searched recursively) or a single .map file');
        $this->addOption('release', null, InputOption::VALUE_REQUIRED, 'Release the maps belong to');
        $this->addOption('url-prefix', null, InputOption::VALUE_REQUIRED, 'URL prefix the bundles are served from, e.g. https://cdn.example.com/assets (Bilge matches on the file name)');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'List what would be uploaded without POSTing');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        [$base, $token, $project] = $this->resolveCredentials($input);
        $path = (string) $input->getArgument('path');
        $release = $this->optionString($input, 'release');
        $prefix = rtrim($this->optionString($input, 'url-prefix'), '/');
        $dryRun = (bool) $input->getOption('dry-run');

        if ($release === '') {
            $output->writeln('<error>--release is required.</error>');

            return Command::FAILURE;
        }
        if (! $dryRun && ($base === '' || $token === '' || $project === '')) {
            $output->writeln('<error>'.self::MISSING_CREDENTIALS.'</error>');

            return Command::FAILURE;
        }
        if (! file_exists($path)) {
            $output->writeln('<error>Path not found: '.$path.'</error>');

            return Command::FAILURE;
        }

        $maps = $this->findMaps($path);
        if ($maps === []) {
            $output->writeln('<error>No .map files found under '.$path.'.</error>');

            return Command::FAILURE;
        }

        $client = $dryRun ? null : $this->httpClient($base);
        $failed = 0;
        foreach ($maps as $file) {
            $bundle = ($prefix !== '' ? $prefix.'/' : '').preg_replace('/\.map$/', '', basename($file));
            if ($client === null) {
                $output->writeln('Would upload '.$file.' as '.$bundle);

                continue;
            }
            $contents = file_get_contents($file);
            if ($contents === false) {
                $output->writeln('<error>Could not read '.$file.'</error>');
                $failed++;

                continue;
            }
            try {
                $response = $client->post('/api/v1/ingest/source-map', ['headers' => $this->authHeaders($token), 'multipart' => [
                    ['name' => 'project', 'contents' => $project],
                    ['name' => 'release', 'contents' => $release],
                    ['name' => 'bundle', 'contents' => $bundle],
                    ['name' => 'file', 'contents' => $contents, 'filename' => basename($file)],
                ]]);
            } catch (GuzzleException $e) {
                $output->writeln('<error>HTTP error for '.$file.': '.$e->getMessage().'</error>');
                $failed++;

                continue;
            }
            if ($response->getStatusCode() !== 201) {
                $output->writeln('<error>'.$file.': Bilge returned HTTP '.$response->getStatusCode().': '.(string) $response->getBody().'</error>');
                $failed++;

                continue;
            }
            $output->writeln('Uploaded '.$file.' as '.$bundle);
        }

        $output->writeln(($failed > 0 ? '<error>' : '<info>').(count($maps) - $failed).' of '.count($maps).' source map(s) '.($dryRun ? 'found' : 'uploaded').'.'.($failed > 0 ? '</error>' : '</info>'));

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function findMaps(string $path): array
    {
        if (is_file($path)) {
            return [$path];
        }
        $found = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->isFile() && str_ends_with($file->getFilename(), '.map')) {
                $found[] = $file->getPathname();
            }
        }
        sort($found);

        return $found;
    }
}
