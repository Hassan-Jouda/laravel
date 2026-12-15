<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;

class RestoreBackup extends Command
{
    protected $signature = 'sanad:restore-check {archive} {destination}';

    protected $description = 'Decrypt a SQLite snapshot into a new file and verify its integrity.';

    public function handle(): int
    {
        $data = Crypt::decryptString(File::get($this->argument('archive')));
        if (! str_starts_with($data, "SQLite format 3\0")) {
            throw new RuntimeException('The snapshot is not a SQLite database.');
        }

        $path = $this->argument('destination');
        $previousMask = umask(0077);
        try {
            $file = @fopen($path, 'xb');
        } finally {
            umask($previousMask);
        }
        if (! $file) {
            $this->error('The destination must be a new, writable file.');

            return self::FAILURE;
        }

        try {
            $bytes = fwrite($file, $data);
            fclose($file);
            if ($bytes !== strlen($data) || (new PDO('sqlite:'.$path))->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
                throw new RuntimeException('Restored database failed the integrity check.');
            }
        } catch (\Throwable $error) {
            unlink($path);
            throw $error;
        }

        $this->info('SQLite integrity check passed.');

        return self::SUCCESS;
    }
}
