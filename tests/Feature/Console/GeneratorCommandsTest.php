<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\File;
use Illuminate\Testing\PendingCommand;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Tests\TestCase;
use Tests\Unit\Architecture\LayerTest;

final class GeneratorCommandsTest extends TestCase
{
    private string $providers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->providers = File::get(base_path('bootstrap/providers.php'));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(base_path('src/Domain/Probe'));
        File::deleteDirectory(base_path('src/Infra/Probe'));
        File::delete(File::glob(database_path('migrations/*_create_probes_table.php')));
        File::put(base_path('bootstrap/providers.php'), $this->providers);

        parent::tearDown();
    }

    public function test_make_domain_creates_a_valid_bounded_context(): void
    {
        $this->command('make:domain', ['name' => 'probe'])->assertSuccessful();

        $files = [
            'src/Domain/Probe/Data/ProbeData.php',
            'src/Domain/Probe/Contracts/ProbeRepository.php',
            'src/Domain/Probe/Actions/GetProbeAction.php',
            'src/Domain/Probe/Exceptions/ProbeNotFoundException.php',
            'src/Infra/Probe/Models/Probe.php',
            'src/Infra/Probe/Repositories/EloquentProbeRepository.php',
            'src/Infra/Probe/Http/Controllers/ProbeController.php',
            'src/Infra/Probe/Providers/ProbeServiceProvider.php',
        ];

        foreach ($files as $file) {
            $this->assertFileExists(base_path($file));
            $this->assertValidPhp(base_path($file));
        }

        $this->assertCount(1, File::glob(database_path('migrations/*_create_probes_table.php')));
        $this->assertStringContainsString('use Infra\Probe\Providers\ProbeServiceProvider;', File::get(base_path('bootstrap/providers.php')));
    }

    public function test_generated_domain_code_respects_the_layer_rule(): void
    {
        $this->command('make:domain', ['name' => 'Probe'])->assertSuccessful();

        foreach (File::allFiles(base_path('src/Domain/Probe')) as $file) {
            foreach (LayerTest::FORBIDDEN_IN_DOMAIN as $namespace) {
                $this->assertStringNotContainsString($namespace, $file->getContents(), $file->getFilename());
            }
        }
    }

    public function test_running_it_twice_overwrites_nothing_and_registers_once(): void
    {
        $this->command('make:domain', ['name' => 'Probe'])->assertSuccessful();
        File::append(base_path('src/Domain/Probe/Data/ProbeData.php'), '// edited');

        $this->command('make:domain', ['name' => 'Probe'])->assertSuccessful();

        $this->assertStringEndsWith('// edited', File::get(base_path('src/Domain/Probe/Data/ProbeData.php')));
        $this->assertSame(1, substr_count(File::get(base_path('bootstrap/providers.php')), 'ProbeServiceProvider::class'));
    }

    public function test_make_action_and_make_dto_add_to_an_existing_context(): void
    {
        $this->command('make:domain', ['name' => 'Probe'])->assertSuccessful();

        $this->command('make:action', ['context' => 'Probe', 'name' => 'LaunchProbeAction'])->assertSuccessful();
        $this->command('make:dto', ['context' => 'Probe', 'name' => 'launch-probe'])->assertSuccessful();

        $this->assertValidPhp(base_path('src/Domain/Probe/Actions/LaunchProbeAction.php'));
        $this->assertValidPhp(base_path('src/Domain/Probe/Data/LaunchProbeData.php'));
    }

    public function test_action_and_dto_need_an_existing_context(): void
    {
        $this->command('make:action', ['context' => 'Probe', 'name' => 'Launch'])->assertFailed();
        $this->command('make:dto', ['context' => 'Probe', 'name' => 'Launch'])->assertFailed();

        $this->assertDirectoryDoesNotExist(base_path('src/Domain/Probe'));
    }

    public function test_unsafe_names_are_rejected(): void
    {
        foreach (['../../evil', 'Shared', '1Probe', 'Pro/be'] as $name) {
            try {
                $this->command('make:domain', ['name' => $name])->run();
                $this->fail("Name [{$name}] was accepted.");
            } catch (InvalidArgumentException $e) {
                $this->assertStringContainsString('Invalid name', $e->getMessage());
            }
        }

        $this->assertSame($this->providers, File::get(base_path('bootstrap/providers.php')));
    }

    /**
     * @param  array<string, string>  $parameters
     */
    private function command(string $command, array $parameters): PendingCommand
    {
        $pending = $this->artisan($command, $parameters);

        if (! $pending instanceof PendingCommand) {
            $this->fail('Console output mocking is disabled.');
        }

        return $pending;
    }

    private function assertValidPhp(string $file): void
    {
        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $exitCode);

        $this->assertSame(0, $exitCode, implode("\n", $output));
    }
}
