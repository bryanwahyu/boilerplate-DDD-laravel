<?php

namespace Infra\Shared\Console\Commands;

use Illuminate\Support\Str;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:domain')]
final class MakeDomainCommand extends DddGeneratorCommand
{
    protected $signature = 'make:domain
        {name : Bounded context name, e.g. Order}
        {--force : Overwrite existing files}';

    protected $description = 'Create a bounded context: Domain DTO, contract, action, exception + Infra model, repository, controller, provider, migration';

    public function handle(): int
    {
        $context = $this->className($this->argument('name'));
        $table = Str::snake(Str::pluralStudly($context));

        $vars = [
            'Context' => $context,
            'context' => Str::camel($context),
            'contextPlural' => Str::camel(Str::pluralStudly($context)),
            'table' => $table,
            'Label' => Str::headline($context),
        ];

        $files = [
            'data' => "src/Domain/{$context}/Data/{$context}Data.php",
            'repository-contract' => "src/Domain/{$context}/Contracts/{$context}Repository.php",
            'get-action' => "src/Domain/{$context}/Actions/Get{$context}Action.php",
            'not-found-exception' => "src/Domain/{$context}/Exceptions/{$context}NotFoundException.php",
            'model' => "src/Infra/{$context}/Models/{$context}.php",
            'repository' => "src/Infra/{$context}/Repositories/Eloquent{$context}Repository.php",
            'controller' => "src/Infra/{$context}/Http/Controllers/{$context}Controller.php",
            'provider' => "src/Infra/{$context}/Providers/{$context}ServiceProvider.php",
        ];

        $this->components->info("Creating bounded context [{$context}]");

        foreach ($files as $stub => $path) {
            $this->generate($stub, $path, $vars);
        }

        $this->createMigration($table, $vars);

        $this->registerProvider("Infra\\{$context}\\Providers\\{$context}ServiceProvider");

        $this->components->bulletList([
            "Route: Route::get('{$table}/{id}', [\\Infra\\{$context}\\Http\\Controllers\\{$context}Controller::class, 'show'])->middleware('auth:api'); in routes/api/v1.php",
            'Document it in docs/openapi.yaml (the OpenApiTest fails until you do)',
            "Add columns to the migration, the model's \$fillable and {$context}Data",
            'If records belong to a user, scope every lookup to the owner (see docs/tutorial.md)',
            'php artisan migrate',
        ]);

        return self::SUCCESS;
    }

    /**
     * Adds the provider to bootstrap/providers.php, keeping imports sorted (Pint-clean).
     */
    private function registerProvider(string $provider): void
    {
        $path = base_path('bootstrap/providers.php');
        $code = $this->files->get($path);

        if (str_contains($code, "use {$provider};")) {
            return;
        }

        preg_match_all('/^use [^;]+;$/m', $code, $matches);
        $imports = [...$matches[0], "use {$provider};"];
        sort($imports);

        $code = (string) preg_replace('/^use [^;]+;\n/m', '', $code);
        $code = str_replace("<?php\n\n", "<?php\n\n".implode("\n", $imports)."\n", $code);
        $code = (string) preg_replace('/\n\];\s*$/', "\n    ".class_basename($provider)."::class,\n];\n", $code);

        $this->files->put($path, $code);
        $this->components->twoColumnDetail('bootstrap/providers.php', '<fg=green>registered</>');
    }

    /**
     * @param  array<string, string>  $vars
     */
    private function createMigration(string $table, array $vars): void
    {
        if ($this->files->glob(database_path("migrations/*_create_{$table}_table.php")) !== []) {
            $this->components->warn("Skipped migration (create_{$table}_table exists)");

            return;
        }

        $this->generate('migration', 'database/migrations/'.date('Y_m_d_His')."_create_{$table}_table.php", $vars);
    }
}
