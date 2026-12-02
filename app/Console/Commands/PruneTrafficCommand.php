<?php

namespace App\Console\Commands;

use App\Models\PageView;
use Illuminate\Console\Command;

class PruneTrafficCommand extends Command
{
    protected $signature = 'traffic:prune';

    protected $description = 'Hapus catatan kunjungan yang lebih tua dari batas simpan (config/traffic.php).';

    public function handle(): int
    {
        $days = max(30, (int) config('traffic.retention_days', 90));
        $n = PageView::where('visited_at', '<', now()->subDays($days))->delete();
        $this->info("{$n} catatan kunjungan lebih dari {$days} hari dihapus.");

        return self::SUCCESS;
    }
}
