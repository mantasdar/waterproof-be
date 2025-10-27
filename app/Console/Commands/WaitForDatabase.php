<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Exception;

class WaitForDatabase extends Command
{
    protected $signature = 'wait-for-db {--timeout=60}';
    protected $description = 'Wait for database connection to be ready';

    public function handle()
    {
        $timeout = (int) $this->option('timeout');
        $start = time();

        $this->info('Waiting for database connection...');

        while (true) {
            try {
                DB::connection()->getPdo();
                $this->info('Database is ready!');
                return 0;
            } catch (Exception $e) {
                if (time() - $start > $timeout) {
                    $this->error('Database connection timeout after ' . $timeout . ' seconds');
                    $this->error($e->getMessage());
                    return 1;
                }

                $this->info('Database not ready, waiting...');
                sleep(2);
            }
        }
    }
}
