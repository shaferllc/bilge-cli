<?php

declare(strict_types=1);

namespace Bilge\Cli\Tests;

use Bilge\Cli\Command\UploadSourcemapsCommand;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class UploadSourcemapsCommandTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/bilge-maps-'.bin2hex(random_bytes(4));
        mkdir($this->dir.'/nested', 0777, true);
        file_put_contents($this->dir.'/app.js.map', '{"version":3,"mappings":""}');
        file_put_contents($this->dir.'/nested/vendor.js.map', '{"version":3,"mappings":""}');
        file_put_contents($this->dir.'/app.js', '//');
    }

    protected function tearDown(): void
    {
        foreach (['/nested/vendor.js.map', '/app.js.map', '/app.js'] as $f) {
            @unlink($this->dir.$f);
        }
        @rmdir($this->dir.'/nested');
        @rmdir($this->dir);
    }

    public function test_dry_run_lists_maps_with_url_prefix(): void
    {
        $tester = new CommandTester(new UploadSourcemapsCommand);
        $tester->execute(['path' => $this->dir, '--release' => 'r1', '--url-prefix' => 'https://cdn.test/assets/', '--dry-run' => true]);

        $out = $tester->getDisplay();
        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('as https://cdn.test/assets/app.js', $out);
        $this->assertStringContainsString('as https://cdn.test/assets/vendor.js', $out);
        $this->assertStringContainsString('2 of 2', $out);
    }

    public function test_uploads_each_map_as_multipart_and_fails_on_rejection(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(201, [], '{}'), new Response(422, [], 'bad map')]));
        $stack->push(Middleware::history($history));
        $http = new Client(['handler' => $stack, 'http_errors' => false]);

        $tester = new CommandTester(new UploadSourcemapsCommand($http));
        $tester->execute(['path' => $this->dir, '--release' => 'r1', '--base-url' => 'https://bilge.test', '--token' => 'k', '--project' => 'shop']);

        $this->assertNotSame(0, $tester->getStatusCode());
        $this->assertCount(2, $history);
        $this->assertSame('/api/v1/ingest/source-map', $history[0]['request']->getUri()->getPath());
        $this->assertSame('Bearer k', $history[0]['request']->getHeaderLine('Authorization'));
        $this->assertStringContainsString('name="project"', (string) $history[0]['request']->getBody());
        $this->assertStringContainsString('name="release"', (string) $history[0]['request']->getBody());
        $this->assertStringContainsString('1 of 2', $tester->getDisplay());
    }

    public function test_errors_when_release_missing_or_no_maps(): void
    {
        $tester = new CommandTester(new UploadSourcemapsCommand);
        $tester->execute(['path' => $this->dir, '--dry-run' => true]);
        $this->assertNotSame(0, $tester->getStatusCode());

        $tester->execute(['path' => $this->dir.'/nested/missing', '--release' => 'r', '--dry-run' => true]);
        $this->assertNotSame(0, $tester->getStatusCode());
    }
}
