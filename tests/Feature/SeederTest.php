<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Ledger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_is_harmless(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(3, User::count());
        $this->assertSame(5_000_000, User::firstWhere('email', 'ada@example.com')->wallet->balance);
        $this->assertTrue(User::firstWhere('email', 'admin@example.com')->is_admin);
        $this->assertSame([], (new Ledger)->check());
    }
}
