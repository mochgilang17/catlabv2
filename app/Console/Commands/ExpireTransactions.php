<?php

namespace App\Console\Commands;

use App\Services\TransactionService;
use Illuminate\Console\Command;

class ExpireTransactions extends Command
{
    protected $signature = 'transactions:expire';

    protected $description = 'Tandai transaksi pembayaran manual yang melewati batas waktu sebagai expired';

    public function handle(TransactionService $transactions): int
    {
        $count = $transactions->expireOverdue();

        $this->info("{$count} transaksi ditandai expired.");

        return self::SUCCESS;
    }
}
