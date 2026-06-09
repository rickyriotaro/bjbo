<?php

namespace App\Console\Commands;

use App\Models\Boost;
use Illuminate\Console\Command;

class ExpireBoosts extends Command
{
    protected $signature = 'boosts:expire';

    protected $description = 'Expire paid listing boosts whose active period has ended.';

    public function handle(): int
    {
        $boosts = Boost::query()
            ->with('listing')
            ->where('payment_status', 'paid')
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', now())
            ->get();

        foreach ($boosts as $boost) {
            $boost->update(['payment_status' => 'expired']);
            $boost->listing?->update([
                'is_boosted' => false,
                'boost_expires_at' => null,
            ]);
        }

        $this->info("Expired {$boosts->count()} boosts.");

        return self::SUCCESS;
    }
}
