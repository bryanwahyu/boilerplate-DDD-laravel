<?php

namespace Infra\Shared\Console\Commands;

use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'make:action')]
final class MakeActionCommand extends DddGeneratorCommand
{
    protected $signature = 'make:action
        {context : Existing bounded context, e.g. Order}
        {name : Use case, e.g. PlaceOrder}
        {--force : Overwrite an existing file}';

    protected $description = 'Create a Domain action (one use case) in a bounded context';

    public function handle(): int
    {
        $context = $this->className($this->argument('context'));
        $name = $this->className($this->argument('name'), 'Action');

        if (! $this->contextExists($context)) {
            $this->components->error("Context [{$context}] does not exist. Run: php artisan make:domain {$context}");

            return self::FAILURE;
        }

        $this->generate('action', "src/Domain/{$context}/Actions/{$name}Action.php", [
            'Context' => $context,
            'Name' => $name,
        ]);

        return self::SUCCESS;
    }
}
