<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseConnectionTest extends TestCase
{
    public function test_the_configured_database_driver_is_used(): void
    {
        $this->assertSame(
            config('database.default'),
            DB::connection()->getDriverName(),
        );
    }
}
