<?php

declare(strict_types=1);

namespace App\Infrastructure\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class MakeDomainEntityCommand extends Command
{
    private const DOMAIN_PATH = 'app/02-Domain';

    protected $signature = 'make:domain-entity';

    protected $description = 'Create a new entity in the Domain layer with ID value object, guards trait, and folder structure';

    public function __construct(
        private readonly Filesystem $files,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $context = $this->chooseContext();
        $entityName = $this->askEntityName();

        $basePath = base_path(self::DOMAIN_PATH."/{$context}/Entities/{$entityName}");

        if ($this->files->isDirectory($basePath)) {
            $this->error("Entity \"{$entityName}\" already exists in context \"{$context}\".");

            return self::FAILURE;
        }

        $this->createDirectories($basePath);
        $this->createIdValueObject($context, $entityName, $basePath);
        $this->createNameValueObject($context, $entityName, $basePath);
        $this->createGuardsTrait($context, $entityName, $basePath);
        $this->createWasCreatedEvent($context, $entityName, $basePath);
        $this->createEntity($context, $entityName, $basePath);
        $this->createWebContext($context, $entityName, $basePath);
        $this->createRepositoryInterface($context, $entityName, $basePath);
        $this->createPersistenceModel($context, $entityName, $basePath);
        $this->createMigration($context, $entityName, $basePath);

        $this->info('');
        $this->info("Entity \"{$entityName}\" created in context \"{$context}\":");
        $this->line("  ├── {$entityName}.php");
        $this->line('  ├── Contexts/');
        $this->line("  │   └── {$entityName}WebContext.php");
        $this->line('  ├── Traits/');
        $this->line("  │   └── {$entityName}Guards.php");
        $this->line('  ├── ValueObjects/');
        $this->line("  │   ├── {$entityName}Id.php");
        $this->line("  │   └── {$entityName}Name.php");
        $this->line('  └── Events/');
        $this->line("      └── {$entityName}WasCreated.php");
        $this->line('');
        $this->line('  Repository interface:');
        $this->line("  └── app/03-Application/Interfaces/Repositories/{$entityName}/");
        $this->line("      └── {$entityName}RepositoryInterface.php");
        $this->line('');
        $this->line('  Persistence:');
        $this->line("  ├── app/04-Infrastructure/Persistence/Eloquent/Models/{$entityName}Model.php");
        $this->line('  └── app/04-Infrastructure/Persistence/Migrations/..._create_'.strtolower($this->toSnakeCase($entityName)).'s_table.php');

        return self::SUCCESS;
    }

    private function chooseContext(): string
    {
        $domainPath = base_path(self::DOMAIN_PATH);
        $existing = collect($this->files->directories($domainPath))
            ->map(fn (string $path) => basename($path))
            ->values()
            ->all();

        $choices = [...$existing, '── Create new context ──'];

        $selected = $this->choice('Select a bounded context', $choices);

        if ($selected === '── Create new context ──') {
            $context = $this->ask('Enter new context name (PascalCase, e.g. Inventory)');

            if (empty($context)) {
                $this->error('Context name cannot be empty.');
                exit(self::FAILURE);
            }

            $context = ucfirst($context);

            $contextPath = base_path(self::DOMAIN_PATH."/{$context}");

            if (!$this->files->isDirectory($contextPath)) {
                $this->files->makeDirectory($contextPath.'/Entities', 0755, true);
                $this->info("Created new context: {$context}");
            }

            return $context;
        }

        return $selected;
    }

    private function askEntityName(): string
    {
        $name = $this->ask('Enter entity name (PascalCase, e.g. Order)');

        if (empty($name)) {
            $this->error('Entity name cannot be empty.');
            exit(self::FAILURE);
        }

        return ucfirst($name);
    }

    private function createDirectories(string $basePath): void
    {
        $this->files->makeDirectory($basePath.'/Traits', 0755, true);
        $this->files->makeDirectory($basePath.'/ValueObjects', 0755, true);
        $this->files->makeDirectory($basePath.'/Events', 0755, true);
        $this->files->makeDirectory($basePath.'/Contexts', 0755, true);
    }

    private function createIdValueObject(string $context, string $entityName, string $basePath): void
    {
        $namespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\ValueObjects";
        $className = "{$entityName}Id";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use App\Shared\ValueObjects\Ulid;

readonly class {$className} extends Ulid {}
PHP;

        $this->files->put("{$basePath}/ValueObjects/{$className}.php", $content."\n");
    }

    private function createNameValueObject(string $context, string $entityName, string $basePath): void
    {
        $namespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\ValueObjects";
        $className = "{$entityName}Name";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use App\Shared\ValueObjects\ValueObjectString;
use DomainException;

readonly class {$className} extends ValueObjectString
{
    public function validate(string \$value): void
    {
        parent::validate(\$value);

        if (strlen(\$value) > 255) {
            throw new DomainException('Name cannot exceed 255 characters.');
        }
    }
}
PHP;

        $this->files->put("{$basePath}/ValueObjects/{$className}.php", $content."\n");
    }

    private function createGuardsTrait(string $context, string $entityName, string $basePath): void
    {
        $namespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\Traits";
        $traitName = "{$entityName}Guards";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use DomainException;

trait {$traitName}
{
    // TODO: add guard methods
    // Example:
    // public function guardActive(): void
    // {
    //     if (!\$this->status->isActive()) {
    //         throw new DomainException('{$entityName} is not active.');
    //     }
    // }
}
PHP;

        $this->files->put("{$basePath}/Traits/{$traitName}.php", $content."\n");
    }

    private function createWasCreatedEvent(string $context, string $entityName, string $basePath): void
    {
        $namespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\Events";
        $entityNamespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\{$entityName}";
        $className = "{$entityName}WasCreated";
        $varName = lcfirst($entityName);

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use {$entityNamespace};
use App\Shared\Events\Event;

final readonly class {$className} extends Event
{
    public function __construct(
        public {$entityName} \${$varName},
    ) {
        parent::__construct();
    }
}
PHP;

        $this->files->put("{$basePath}/Events/{$className}.php", $content."\n");
    }

    private function createEntity(string $context, string $entityName, string $basePath): void
    {
        $namespace = "App\\Domain\\{$context}\\Entities\\{$entityName}";
        $guardsTraitName = "{$entityName}Guards";
        $idClass = "{$entityName}Id";
        $nameClass = "{$entityName}Name";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use {$namespace}\\Traits\\{$guardsTraitName};
use {$namespace}\\ValueObjects\\{$idClass};
use {$namespace}\\ValueObjects\\{$nameClass};
use App\Shared\Entities\Entity;
use DateTimeImmutable;

final class {$entityName} extends Entity
{
    use {$guardsTraitName};

    public function __construct(
        protected {$idClass} \$id,
        protected {$nameClass} \$name,
        DateTimeImmutable \$updatedAt,
        DateTimeImmutable \$createdAt,
    ) {
        parent::__construct(\$updatedAt, \$createdAt);
    }

    public static function create(
        {$nameClass} \$name,
    ): static {
        \$date = new DateTimeImmutable;

        \$entity = new self(
            id: {$idClass}::generate(),
            name: \$name,
            updatedAt: \$date,
            createdAt: \$date,
        );

        \$entity->markAsCreated();

        return \$entity;
    }

    protected function changeable(): array
    {
        return ['name'];
    }
}
PHP;

        $this->files->put("{$basePath}/{$entityName}.php", $content."\n");
    }

    private function createWebContext(string $context, string $entityName, string $basePath): void
    {
        $namespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\Contexts";
        $entityNamespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\{$entityName}";
        $eventNamespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\Events\\{$entityName}WasCreated";
        $nameNamespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\ValueObjects\\{$entityName}Name";
        $className = "{$entityName}WebContext";
        $nameClass = "{$entityName}Name";
        $eventClass = "{$entityName}WasCreated";
        $varName = lcfirst($entityName);

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use {$entityNamespace};
use {$eventNamespace};
use {$nameNamespace};

final readonly class {$className}
{
    public function __construct(
        private {$entityName} \${$varName},
    ) {}

    public static function create(
        {$nameClass} \$name,
    ): self {
        \${$varName} = {$entityName}::create(
            name: \$name,
        );

        \${$varName}->recordEvent(new {$eventClass}(\${$varName}));

        return new self(\${$varName});
    }

    public function get{$entityName}(): {$entityName}
    {
        return \$this->{$varName};
    }
}
PHP;

        $this->files->put("{$basePath}/Contexts/{$className}.php", $content."\n");
    }

    private function createRepositoryInterface(string $context, string $entityName, string $basePath): void
    {
        $repoPath = base_path("app/03-Application/Interfaces/Repositories/{$entityName}");

        if (!$this->files->isDirectory($repoPath)) {
            $this->files->makeDirectory($repoPath, 0755, true);
        }

        $namespace = "App\\Application\\Interfaces\\Repositories\\{$entityName}";
        $entityFqcn = "App\\Domain\\{$context}\\Entities\\{$entityName}\\{$entityName}";
        $idFqcn = "App\\Domain\\{$context}\\Entities\\{$entityName}\\ValueObjects\\{$entityName}Id";
        $className = "{$entityName}RepositoryInterface";
        $idClass = "{$entityName}Id";
        $varName = lcfirst($entityName);

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace {$namespace};

use App\Application\Interfaces\Repositories\CriteriaInterface;
use {$entityFqcn};
use {$idFqcn};
use Closure;

interface {$className}
{
    public function find({$idClass} \$id): ?{$entityName};

    /** @return array<{$entityName}> */
    public function get(): array;

    public function save({$entityName} \${$varName}): void;

    public function delete({$idClass} \$id): void;

    public function withCriteria(CriteriaInterface \$criteria): static;

    public function withWhenCriteria(bool \$condition, Closure|CriteriaInterface \$criteria): static;

    public function lockForUpdate(): static;
}
PHP;

        $this->files->put("{$repoPath}/{$className}.php", $content."\n");
    }

    private function createPersistenceModel(string $context, string $entityName, string $basePath): void
    {
        $modelPath = base_path('app/04-Infrastructure/Persistence/Eloquent/Models');

        if (!$this->files->isDirectory($modelPath)) {
            $this->files->makeDirectory($modelPath, 0755, true);
        }

        $className = "{$entityName}Model";
        $tableName = strtolower($this->toSnakeCase($entityName)).'s';
        $idClass = "{$entityName}Id";
        $nameClass = "{$entityName}Name";

        $content = <<<PHP
<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Eloquent\Models;

use App\Domain\\{$context}\\Entities\\{$entityName}\\{$entityName};
use App\Domain\\{$context}\\Entities\\{$entityName}\\ValueObjects\\{$idClass};
use App\Domain\\{$context}\\Entities\\{$entityName}\\ValueObjects\\{$nameClass};
use App\Infrastructure\Persistence\Eloquent\Core\ModelWithUlid;

class {$className} extends ModelWithUlid
{
    protected \$table = '{$tableName}';

    protected \$fillable = [
        'id',
        'name',
        'updated_at',
        'created_at',
    ];

    protected \$casts = [
        'updated_at' => 'immutable_datetime',
        'created_at' => 'immutable_datetime',
    ];

    public function toEntity(): {$entityName}
    {
        return new {$entityName}(
            id: {$idClass}::fromBinary(\$this->id),
            name: {$nameClass}::fromString(\$this->name),
            updatedAt: \$this->updated_at,
            createdAt: \$this->created_at,
        );
    }
}
PHP;

        $this->files->put("{$modelPath}/{$className}.php", $content."\n");
    }

    private function toSnakeCase(string $value): string
    {
        return strtolower((string) preg_replace('/[A-Z]/', '_$0', lcfirst($value)));
    }

    private function createMigration(string $context, string $entityName, string $basePath): void
    {
        $migrationPath = base_path('app/04-Infrastructure/Persistence/Migrations');

        if (!$this->files->isDirectory($migrationPath)) {
            $this->files->makeDirectory($migrationPath, 0755, true);
        }

        $entityNamespace = "App\\Domain\\{$context}\\Entities\\{$entityName}\\{$entityName}";

        $tableName = strtolower($this->toSnakeCase($entityName)).'s';
        $modelClass = "{$entityName}Model";
        $timestamp = date('Y_m_d_His');
        $fileName = "{$timestamp}_create_{$tableName}_table.php";

        $content = <<<PHP
<?php

declare(strict_types=1);

use App\Infrastructure\Persistence\Eloquent\Models\\{$modelClass};
use {$entityNamespace};
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected \$entity = {$entityName}::class;

    public function up(): void
    {
        Schema::create({$modelClass}::table(), function (Blueprint \$table) {
            \$table->binaryUlid()->primary();

            \$table->string('name');

            \$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists({$modelClass}::table());
    }
};
PHP;

        $this->files->put("{$migrationPath}/{$fileName}", $content."\n");
    }
}
