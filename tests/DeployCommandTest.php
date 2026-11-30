<?php

declare(strict_types=1);

namespace Bilge\Cli\Tests;

use Bilge\Cli\Command\DeployCommand;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class DeployCommandTest extends TestCase
{
    public function test_dry_run_prints_payload_with_commit_range(): void
    {
        $tester = new CommandTester(new DeployCommand);
        $tester->execute([
            '--release' => 'abc123',
            '--environment' => 'production',
            '--commit-range' => 'aaa..abc123',
            '--dry-run' => true,
        ]);

        $payload = json_decode(trim($tester->getDisplay()), true);
        $this->assertSame(0, $tester->getStatusCode());
        $this->assertSame('abc123', $payload['release']);
        $this->assertSame('abc123', $payload['commit_sha']);
        $this->assertSame('production', $payload['environment']);
        $this->assertSame('ci', $payload['source']);
        $this->assertSame(['commit_range' => 'aaa..abc123'], $payload['metadata']);
    }

    public function test_posts_to_deploy_endpoint_with_personal_access_token(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(201, [], '{"ok":true}')]));
        $stack->push(Middleware::history($history));
        $http = new Client(['handler' => $stack, 'base_uri' => 'https://bilge.test', 'http_errors' => false]);

        $tester = new CommandTester(new DeployCommand($http));
        $tester->execute(['--release' => 'v1', '--base-url' => 'https://bilge.test', '--token' => 'k', '--project' => 'shop']);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertCount(1, $history);
        $this->assertSame('/api/v1/ingest/deploy', $history[0]['request']->getUri()->getPath());
        $body = json_decode((string) $history[0]['request']->getBody(), true);
        $this->assertSame('v1', $body['release']);
        $this->assertSame('shop', $body['project']);
        $this->assertSame('Bearer k', $history[0]['request']->getHeaderLine('Authorization'));
        $this->assertSame('', $history[0]['request']->getHeaderLine('X-Api-Key'));
        $this->assertArrayNotHasKey('environment', $body);
    }

    public function test_requires_release_and_credentials_and_reports_api_failure(): void
    {
        $tester = new CommandTester(new DeployCommand);
        $tester->execute(['--base-url' => 'https://bilge.test', '--token' => 'k', '--project' => 'shop']);
        $this->assertNotSame(0, $tester->getStatusCode());

        $prev = [getenv('BILGE_BASE_URL'), getenv('BILGE_API_TOKEN'), getenv('BILGE_PROJECT')];
        putenv('BILGE_BASE_URL');
        putenv('BILGE_API_TOKEN');
        putenv('BILGE_PROJECT');
        try {
            $tester->execute(['--release' => 'v1']);
            $this->assertNotSame(0, $tester->getStatusCode());
        } finally {
            foreach (['BILGE_BASE_URL', 'BILGE_API_TOKEN', 'BILGE_PROJECT'] as $i => $name) {
                $prev[$i] !== false ? putenv($name.'='.$prev[$i]) : putenv($name);
            }
        }

        $http = new Client(['handler' => HandlerStack::create(new MockHandler([new Response(401, [], 'nope')])), 'http_errors' => false]);
        $failing = new CommandTester(new DeployCommand($http));
        $failing->execute(['--release' => 'v1', '--base-url' => 'https://bilge.test', '--token' => 'bad', '--project' => 'shop']);
        $this->assertNotSame(0, $failing->getStatusCode());
        $this->assertStringContainsString('HTTP 401', $failing->getDisplay());
    }
}
