<?php

namespace Tests\Unit\Domain;

use Domain\Shared\Enums\HasCaseResolve;
use PHPUnit\Framework\TestCase;

enum Status: string
{
    use HasCaseResolve;

    case Draft = 'draft';
    case InReview = 'in_review';
}

enum Size
{
    use HasCaseResolve;

    case Small;
    case Large;
}

final class HasCaseResolveTest extends TestCase
{
    public function test_backed_enum(): void
    {
        $this->assertSame(['draft', 'in_review'], Status::values());
        $this->assertSame(['draft' => 'Draft', 'in_review' => 'In Review'], Status::options());
    }

    public function test_pure_enum(): void
    {
        $this->assertSame(['Small', 'Large'], Size::values());
        $this->assertSame(['Small' => 'Small', 'Large' => 'Large'], Size::options());
    }
}
