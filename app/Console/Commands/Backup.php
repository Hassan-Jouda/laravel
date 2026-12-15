<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class Backup extends Command
{
    protected $signature = 'sanad:backup';

    protected $description = 'Write an encrypted, consistent SQLite snapshot to SANAD_BACKUP_DIR.';

    public function handle(): int
    {
        $directory = config('sanad.backup_dir');
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || ! $directory || ! is_dir($directory) || ! is_writable($directory)) {
            $this->error('Configure a writable, private SANAD_BACKUP_DIR with SQLite.');

            return self::FAILURE;
        }

        $previousMask = umask(0077);
        $temp = null;
        try {
            $temp = $directory.'/.snapshot-'.bin2hex(random_bytes(12));
            $pdo = $db->getPdo();
            $pdo->exec('VACUUM INTO '.$pdo->quote($temp));
            if (filesize($temp) > 64 * 1024 * 1024) {
                throw new RuntimeException('For databases over 64 MiB, use a managed encrypted backup.');
            }
            $path = $directory.'/sanad-'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.enc';
            File::replace($path, Crypt::encryptString(File::get($temp)), 0600);
        } finally {
            if ($temp !== null && is_file($temp)) {
                unlink($temp);
            }
            umask($previousMask);
        }

        $this->info(basename($path));

        return self::SUCCESS;
    }
}
