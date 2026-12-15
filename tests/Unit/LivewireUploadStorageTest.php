<?php

namespace Tests\Unit;

use Tests\TestCase;

class LivewireUploadStorageTest extends TestCase
{
    public function test_temporary_uploads_use_the_private_local_disk_by_default(): void
    {
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
        $this->assertSame(
            storage_path('app/private'),
            config('filesystems.disks.local.root'),
        );
    }
}
