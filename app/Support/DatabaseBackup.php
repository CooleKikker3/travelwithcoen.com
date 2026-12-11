<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Weekly copy of the database off the server, in the R2 bucket (backup:r2). The bucket is served
 * publicly via the media domain, so the copy is compressed, encrypted with a key derived from
 * APP_KEY (keep .env in the password manager) and stored under an unguessable name. Only the
 * newest copy is kept; the server keeps its own nightly copies in /var/backups as well.
 */
class DatabaseBackup
{
    public const DIRECTORY = 'backups';

    private const MAGIC = 'TWCBACKUP1';

    /** Store a new copy on the disk and remove the older ones. Returns the new path. */
    public static function store(Filesystem $disk): string
    {
        $temp = tempnam(sys_get_temp_dir(), 'twc-db-');
        @unlink($temp);

        try {
            // A consistent copy while the site keeps running.
            DB::statement('VACUUM INTO ?', [$temp]);
            $data = gzencode(file_get_contents($temp), 6);
        } finally {
            @unlink($temp);
        }

        $path = self::DIRECTORY.'/database-'.now()->format('Y-m-d').'-'.Str::random(24).'.sqlite.gz.enc';
        if (! $disk->put($path, self::encrypt($data))) {
            throw new RuntimeException('Uploading the backup failed.');
        }

        // Only after a successful upload: the older copies go.
        $disk->delete(array_values(array_diff($disk->files(self::DIRECTORY), [$path])));

        return $path;
    }

    /** The newest copy on the disk, decrypted and unpacked to an SQLite file. */
    public static function restoreTo(Filesystem $disk, string $target): string
    {
        $latest = collect($disk->files(self::DIRECTORY))->sort()->last()
            ?? throw new RuntimeException('No backup found.');
        $sqlite = gzdecode(self::decrypt($disk->get($latest)));
        if ($sqlite === false || file_put_contents($target, $sqlite) === false) {
            throw new RuntimeException('Unpacking the backup failed.');
        }

        return $latest;
    }

    private static function encrypt(string $data): string
    {
        $iv = random_bytes(12);
        $cipher = openssl_encrypt($data, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        return self::MAGIC.$iv.$tag.$cipher;
    }

    private static function decrypt(string $blob): string
    {
        $offset = strlen(self::MAGIC);
        if (! str_starts_with($blob, self::MAGIC)) {
            throw new RuntimeException('Not a backup file.');
        }
        $data = openssl_decrypt(substr($blob, $offset + 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA,
            substr($blob, $offset, 12), substr($blob, $offset + 12, 16));

        return $data === false ? throw new RuntimeException('Decrypting failed: wrong APP_KEY?') : $data;
    }

    private static function key(): string
    {
        return hash('sha256', 'database-backup|'.config('app.key'), true);
    }
}
