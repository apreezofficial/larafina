<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    /** Money entering the platform from a payment provider is debited from this account. */
    public const FUNDING = 'funding';

    public const FEES = 'fees';

    /** Money taken from users for withdrawals that are not yet paid or rejected. */
    public const HELD = 'withdrawals';

    /** Money that has left the platform for users' banks. */
    public const BANK = 'bank';

    protected $guarded = ['id', 'balance'];

    protected $attributes = ['balance' => 0];

    protected function casts(): array
    {
        return ['balance' => 'integer'];
    }

    public static function system(string $code): self
    {
        return self::query()->createOrFirst(['code' => $code]);
    }

    /** The owner's name, or what a system account is for. */
    public function label(): string
    {
        return $this->user?->name ?? ucfirst((string) $this->code);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function entries(): HasMany
    {
        return $this->hasMany(Entry::class);
    }

    /** Newest first, with what is needed to name the other side. */
    public function history(): HasMany
    {
        return $this->entries()->with('transaction.entries.wallet.user')->latest('id');
    }
}
