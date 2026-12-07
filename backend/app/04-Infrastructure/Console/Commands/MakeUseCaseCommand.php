<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class MakeUseCaseCommand extends Command
{
    private const DOMAIN_PATH = 'app/02-Domain';

    private const APPLICATION_PATH = 'app/03-Application';

    protected $signature = 'make:use-case';

    protected $description = 'Create a new use case with Input DTO, Output DTO, and UseCase class';

    public function __construct(
        private readonly Filesystem $files,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $contextInfo = $this->chooseContext();
        $useCaseName = $this->askUseCaseName();

        $boundedContext = $contextInfo['bounded_context'];
        $entityName = $contextInfo['entity'];
        $domainContextClass = $contextInfo['context_class'];
        $applicationContext = $contextInfo['application_context'];

        $basePath = base_path(
            self::APPLICATION_PATH."/Contexts/{$applicationContext}/{$boundedContext}/{$useCaseName}",
        );

        if ($this->files->isDirectory($basePath)) {
            $this->error("Use case \"{$useCaseName}\" already exists.");

            return self::FAILURE;
        }

        $this->files->makeDirectory($basePath, 0755, true);

        $namespace = "App\\Application\\Contexts\\{$applicationContext}\\{$boundedContext}\\{$useCaseName}";
        $domainContextFqcn = "App\\Domain\\{$boundedContext}\\Entities\\{$entityName}\\Contexts\\{$domainContextClass}";
        $repositoryInterface = "{$entityName}RepositoryInterface";
        $repositoryFqcn = "App\\Application\\Interfaces\\Repositories\\{$entityName}\\{$repositoryInterface}";
        $entityFqcn = "App\\Domain\\{$boundedContext}\\Entities\\{$entityName}\\{$entityName}";

        $this->createInput($namespace, $useCaseName, $basePath);
        $this->createOutput($namespace, $useCaseName, $basePath);
        $this->createUseCase(
            namespace: $namespace,
            useCaseName: $useCaseName,
            basePath: $basePath,
            entityName: $entityName,
            domainContextClass: $domainContextClass,
            domainContextFqcn: $domainContextFqcn,
            repositoryInterface: $repositoryInterface,
            repositoryFqcn: $repositoryFqcn,
            entityFqcn: $entityFqcn,
        );

        $this->info('');
        $this->info("Use case \"{$useCaseName}\" created:");
        $this->line("  Path: app/03-Application/Contexts/{$applicationContext}/{$boundedContext}/{$useCaseName}/");
        $this->line("  Context: {$domainContextClass}");
        $this->line('');
        $this->line("  ├── {$useCaseName}Input.php");
        $this->line("  ├── {$useCaseName}Output.php");
        $this->line("  └── {$useCaseName}UseCase.php");

        return self::SUCCESS;
    }

    /**
     * Scan all domain entities for *Context.php files and present them as a flat choice list.
     *
     * @return array{bounded_context: string, entity: string, context_class: string, application_context: string}
     */
    private function chooseContext(): array
    {
        $domainPath = base_path(self::DOMAIN_PATH);
        $contexts = [];
        $contextMap = [];

        foreach ($this->files->directories($domainPath) as $boundedContextPath) {
            $boundedContext = basename($boundedContextPath);
            $entitiesPath = $boundedContextPath.'/Entities';

            if (!$this->files->isDirectory($entitiesPath)) {
                continue;
            }

            foreach ($this->files->directories($entitiesPath) as $entityPath) {
                $entityName = basename($entityPath);
                $contextsPath = $entityPath.'/Contexts';

                if (!$this->files->isDirectory($contextsPath)) {
                    continue;
                }

                foreach ($this->files->files($contextsPath) as $file) {
                    $contextClass = $file->getBasename('.php');
                    $label = "{$boundedContext}/{$entityName} → {$contextClass}";
                    $contexts[] = $label;

                    $applicationContext = $this->extractApplicationContext($contextClass, $entityName);

                    $contextMap[$label] = [
                        'bounded_context' => $boundedContext,
                        'entity' => $entityName,
                        'context_class' => $contextClass,
                        'application_context' => $applicationContext,
                    ];
                }
            }
        }

        if (empty($contexts)) {
            $this->error('No domain contexts found. Create an entity with a Context first (make:domain-entity).');
            exit(self::FAILURE);
        }

        $selected = $this->choice('Select a domain context', $contexts);

        return $contextMap[$selected];
    }

    /**
     * Extract the application context name from a domain context class name.
     * e.g. ListingWebContext → Web, ListingAdminContext → Admin
     */
    private function extractApplicationContext(string $contextClass, string $entityName): string
    {
        $stripped = preg_replace('/^'.$entityName.'/', '', $contextClass);
        $stripped = preg_replace('/Context$/', '', $stripped);

        return !empty($stripped) ? $stripped : 'Default';
    }

    private function askUseCaseName(): string
    {
        $name = $this->ask('Enter use case name (PascalCase, e.g. CreateListing, DeactivateListing)');

        if (empty($name)) {
            $this->error('Use case name cannot be empty.');
            exit(self::FAILURE);
        }

        return ucfirst($name);
    }

    private function createInput(string $namespace, string $useCaseName, string $basePath): void
    {
        $className = "{$useCaseName}Input";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

final readonly class {$className}
{
    public function __construct(
        // TODO: add input properties (e.g. public string \$name,)
    ) {}
}
PHP;

        $this->files->put("{$basePath}/{$className}.php", $content."\n");
    }

    private function createOutput(string $namespace, string $useCaseName, string $basePath): void
    {
        $className = "{$useCaseName}Output";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use DateTimeImmutable;

final readonly class {$className}
{
    public function __construct(
        public string \$id,
        public DateTimeImmutable \$createdAt,
        public DateTimeImmutable \$updatedAt,
    ) {}
}
PHP;

        $this->files->put("{$basePath}/{$className}.php", $content."\n");
    }

    private function createUseCase(
        string $namespace,
        string $useCaseName,
        string $basePath,
        string $entityName,
        string $domainContextClass,
        string $domainContextFqcn,
        string $repositoryInterface,
        string $repositoryFqcn,
        string $entityFqcn,
    ): void {
        $className = "{$useCaseName}UseCase";
        $inputClass = "{$useCaseName}Input";
        $outputClass = "{$useCaseName}Output";
        $varName = lcfirst($entityName);
        $repoVar = lcfirst($entityName).'Repository';

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use {$domainContextFqcn};
use {$entityFqcn};
use {$repositoryFqcn};

final readonly class {$className}
{
    public function __construct(
        private {$repositoryInterface} \${$repoVar},
    ) {}

    public function execute({$inputClass} \$input): {$outputClass}
    {
        \$context = {$domainContextClass}::create(
            // TODO: map \$input properties to domain value objects
            // Example:
            // name: {$entityName}Name::fromString(\$input->name),
        );

        \${$varName} = \$context->get{$entityName}();

        \$this->{$repoVar}->save(\${$varName});

        return new {$outputClass}(
            id: \${$varName}->getId()->getValueAsString(),
            createdAt: \${$varName}->getCreatedAt(),
            updatedAt: \${$varName}->getUpdatedAt(),
        );
    }
}
PHP;

        $this->files->put("{$basePath}/{$className}.php", $content."\n");
    }
}
