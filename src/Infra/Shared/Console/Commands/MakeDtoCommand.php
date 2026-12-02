<?php

namespace Infra\Shared\Console\Commands;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:dto')]
final class MakeDtoCommand extends DddGeneratorCommand
{
    protected $signature = 'make:dto
        {context : Existing bounded context, e.g. Order}
        {name : DTO name, e.g. PlaceOrder}
        {--force : Overwrite an existing file}';

    protected $description = 'Create an immutable Domain DTO in a bounded context';

    public function handle(): int
    {
        $context = $this->className($this->argument('context'));
        $name = $this->className($this->argument('name'), 'Data');

        if (! $this->contextExists($context)) {
            $this->components->error("Context [{$context}] does not exist. Run: php artisan make:domain {$context}");

            return self::FAILURE;
        }

        $this->generate('dto', "src/Domain/{$context}/Data/{$name}Data.php", [
            'Context' => $context,
            'Name' => $name,
        ]);

        return self::SUCCESS;
    }
}
