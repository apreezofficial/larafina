<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use App\Services\Ledger;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    /** Demo accounts, all with password "password" and PIN "1234". */
    public function run(Ledger $ledger): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo accounts must not be created in production.');
        }

        foreach (['ada' => 50_000_00, 'bola' => 10_000_00, 'admin' => 0] as $name => $kobo) {
            $user = User::query()->firstWhere('email', "{$name}@example.com")
                ?? User::create(['name' => ucfirst($name), 'email' => "{$name}@example.com", 'password' => 'password', 'pin' => '1234']);

            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();

            if ($kobo > 0) {
                $ledger->move(Wallet::system(Wallet::FUNDING), $user->wallet, $kobo, 'funding', "demo:{$user->id}", 'Demo funds');
            }

            if ($name === 'admin') {
                $user->forceFill(['is_admin' => true])->save();
            }
        }

        $wallet = fn (string $name) => User::query()->where('email', "{$name}@example.com")->firstOrFail()->wallet;

        foreach ([['ada', 'bola', 5_000_00, 'Lunch'], ['bola', 'ada', 2_500_00, 'Data'], ['ada', 'bola', 12_000_00, 'Rent share']] as $i => [$from, $to, $kobo, $note]) {
            $ledger->move($wallet($from), $wallet($to), $kobo, 'transfer', "demo-transfer:{$i}", $note);
        }
    }
}
