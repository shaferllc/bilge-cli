<?php

declare(strict_types=1);

namespace Bilge\Cli;

use Bilge\Cli\Command\CreateProjectCommand;
use Bilge\Cli\Command\DeleteProjectCommand;
use Bilge\Cli\Command\DeployCommand;
use Bilge\Cli\Command\GetAuthenticatedUserCommand;
use Bilge\Cli\Command\GetErrorOccurrenceCommand;
use Bilge\Cli\Command\GetProjectCommand;
use Bilge\Cli\Command\GetProjectErrorCountCommand;
use Bilge\Cli\Command\GetProjectErrorOccurrenceCountCommand;
use Bilge\Cli\Command\IgnoreErrorCommand;
use Bilge\Cli\Command\InstallSkillCommand;
use Bilge\Cli\Command\ListErrorOccurrencesCommand;
use Bilge\Cli\Command\ListProjectErrorsCommand;
use Bilge\Cli\Command\ListProjectsCommand;
use Bilge\Cli\Command\LoginCommand;
use Bilge\Cli\Command\LogoutCommand;
use Bilge\Cli\Command\MonitoringStubCommand;
use Bilge\Cli\Command\OpenErrorCommand;
use Bilge\Cli\Command\ResolveErrorCommand;
use Bilge\Cli\Command\ShipLogsCommand;
use Bilge\Cli\Command\SnoozeErrorCommand;
use Bilge\Cli\Command\UnsnoozeErrorCommand;
use Bilge\Cli\Command\UploadSourcemapsCommand;
use Symfony\Component\Console\Application;

final class BilgeApplication extends Application
{
    public function __construct(
        private readonly ConfigStore $configStore,
    ) {
        parent::__construct('Bilge', '1.0.0');

        $this->registerCommands();
    }

    public static function withDefaultConfig(): self
    {
        return new self(ConfigStore::default());
    }

    private function registerCommands(): void
    {
        $c = $this->configStore;

        $this->add(new LoginCommand($c));
        $this->add(new LogoutCommand($c));
        $this->add(new GetAuthenticatedUserCommand($c));
        $this->add(new ListProjectsCommand($c));
        $this->add(new CreateProjectCommand($c));
        $this->add(new GetProjectCommand($c));
        $this->add(new DeleteProjectCommand);
        $this->add(new ListProjectErrorsCommand($c));
        $this->add(new GetProjectErrorCountCommand($c));
        $this->add(new GetProjectErrorOccurrenceCountCommand($c));
        $this->add(new ListErrorOccurrencesCommand($c));
        $this->add(new GetErrorOccurrenceCommand($c));
        $this->add(new ResolveErrorCommand($c));
        $this->add(new OpenErrorCommand($c));
        $this->add(new IgnoreErrorCommand($c));
        $this->add(new SnoozeErrorCommand($c));
        $this->add(new UnsnoozeErrorCommand($c));
        $this->add(new InstallSkillCommand);
        $this->add(new ShipLogsCommand);
        $this->add(new DeployCommand);
        $this->add(new UploadSourcemapsCommand);
        foreach (MonitoringStubCommand::NAMES as $name) {
            $this->add(MonitoringStubCommand::named($name));
        }
    }
}
