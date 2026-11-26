<?php

namespace Tests\Feature;

use App\Console\Commands\SystemBackupArchive;
use Illuminate\Support\Facades\File;
use PharData;
use Tests\TestCase;

class SystemBackupArchiveTest extends TestCase
{
    public function test_archive_contains_database_and_uploaded_files_without_environment_secrets(): void
    {
        $workspace = storage_path('framework/testing/system-backup-'.uniqid());
        $uploadDirectory = storage_path('app/public/backup-test-'.uniqid());
        $uploadedFile = $uploadDirectory.DIRECTORY_SEPARATOR.'nested'.DIRECTORY_SEPARATOR.'image.txt';
        $archivePath = $workspace.DIRECTORY_SEPARATOR.'backup.zip';
        $databaseDump = '-- backup test SQL';

        File::makeDirectory($workspace, 0755, true, true);
        File::makeDirectory(dirname($uploadedFile), 0755, true, true);
        File::put($uploadedFile, 'uploaded-test-file');

        $archive = null;

        try {
            (new SystemBackupArchive)->create($databaseDump, $archivePath);
            $archive = new PharData($archivePath);

            $this->assertSame(
                $databaseDump,
                $archive['database/database.sql']->getContent()
            );
            $this->assertSame(
                'uploaded-test-file',
                $archive['storage/app/public/'.basename($uploadDirectory).'/nested/image.txt']->getContent()
            );
            $this->assertFalse(isset($archive['.env']));
        } finally {
            unset($archive);
            File::delete($archivePath);
            File::deleteDirectory($workspace);
            File::deleteDirectory($uploadDirectory);
        }
    }
}
