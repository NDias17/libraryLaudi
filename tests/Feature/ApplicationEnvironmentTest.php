<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApplicationEnvironmentTest extends TestCase
{
    public function test_the_configured_database_driver_is_used(): void
    {
        $this->assertSame(
            config('database.default'),
            DB::connection()->getDriverName(),
        );
    }

    public function test_the_application_uses_the_luanda_timezone(): void
    {
        $this->assertSame('Africa/Luanda', config('app.timezone'));
    }
}
