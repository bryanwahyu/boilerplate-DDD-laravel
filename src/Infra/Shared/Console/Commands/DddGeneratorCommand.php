<?php

namespace Infra\Shared\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Console\Exception\InvalidArgumentException;

/**
 * Shared plumbing for the make:domain / make:action / make:dto generators.
 */
abstract class DddGeneratorCommand extends Command
{
    public function __construct(protected readonly Filesystem $files)
    {
        parent::__construct();
    }

    /**
     * StudlyCase class-name segment. Rejects anything that could escape src/ (../, slashes, etc.).
     */
    protected function className(string $input, string $suffix = ''): string
    {
        $name = Str::studly($input);

        if ($suffix !== '' && Str::endsWith($name, $suffix) && $name !== $suffix) {
            $name = Str::beforeLast($name, $suffix);
        }

        if (preg_match('/^[A-Z][A-Za-z0-9]*$/', $name) !== 1 || $name === 'Shared') {
            throw new InvalidArgumentException("Invalid name [{$input}]: use letters and digits, e.g. Order or CreateOrder.");
        }

        return $name;
    }

    protected function contextExists(string $context): bool
    {
        return $this->files->isDirectory(base_path("src/Domain/{$context}"));
    }

    /**
     * Render stubs/ddd/{stub}.stub into {path}. Never overwrites unless --force.
     *
     * @param  array<string, string>  $vars
     */
    protected function generate(string $stub, string $path, array $vars): bool
    {
        $target = base_path($path);

        if ($this->files->exists($target) && ! $this->option('force')) {
            $this->components->warn("Skipped {$path} (exists, use --force to overwrite)");

            return false;
        }

        $content = $this->files->get(base_path("stubs/ddd/{$stub}.stub"));

        foreach ($vars as $key => $value) {
            $content = str_replace("{{ {$key} }}", $value, $content);
        }

        $this->files->ensureDirectoryExists(dirname($target));
        $this->files->put($target, $content);
        $this->components->twoColumnDetail($path, '<fg=green>created</>');

        return true;
    }
}
