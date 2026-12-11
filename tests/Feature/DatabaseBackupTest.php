<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DatabaseBackup;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    // No RefreshDatabase: VACUUM cannot run inside its transaction. A fresh in-memory database per test instead.
    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_the_backup_is_encrypted_only_the_newest_is_kept_and_it_can_be_restored(): void
    {
        $disk = Storage::fake('backup-test');
        User::factory()->create(['email' => 'backup@example.com']);

        $first = DatabaseBackup::store($disk);
        $this->travel(7)->days();
        $second = DatabaseBackup::store($disk);

        $this->assertSame([$second], $disk->files(DatabaseBackup::DIRECTORY));
        $this->assertNotSame($first, $second);
        $this->assertStringStartsWith('TWCBACKUP1', $disk->get($second));
        $this->assertStringNotContainsString('backup@example.com', $disk->get($second));

        $target = tempnam(sys_get_temp_dir(), 'restore-');
        DatabaseBackup::restoreTo($disk, $target);
        $restored = new \PDO('sqlite:'.$target);
        $this->assertSame('backup@example.com', $restored->query("select email from users where email = 'backup@example.com'")->fetchColumn());
        $restored = null;
        @unlink($target);
    }

    public function test_the_command_refuses_without_r2(): void
    {
        $this->artisan('backup:r2')->assertFailed();
    }
}
