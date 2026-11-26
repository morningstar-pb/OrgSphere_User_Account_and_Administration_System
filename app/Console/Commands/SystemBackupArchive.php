<?php

namespace App\Console\Commands;

use FilesystemIterator;
use Illuminate\Support\Facades\File;
use Phar;
use PharData;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;

class SystemBackupArchive
{
    public function create(string $databaseDump, string $archivePath): void
    {
        if (! class_exists(PharData::class)) {
            throw new RuntimeException('PHP Phar support is required to create system backups.');
        }

        if (File::exists($archivePath)) {
            throw new RuntimeException('The backup archive destination already exists.');
        }

        $archive = null;

        try {
            $archive = new PharData($archivePath, 0, null, Phar::ZIP);
            $archive->addFromString('database/database.sql', $databaseDump);
            $this->addDirectoryFiles($archive, storage_path('app/public'), 'storage/app/public');
            $this->addDirectoryFiles($archive, public_path('profile_pictures'), 'public/profile_pictures');

            $systemLogo = public_path('images/system-logo.png');
            if (File::isFile($systemLogo)) {
                $archive->addFile($systemLogo, 'public/images/system-logo.png');
            }

            unset($archive);
        } catch (Throwable $exception) {
            unset($archive);
            File::delete($archivePath);

            throw $exception;
        }
    }

    private function addDirectoryFiles(PharData $archive, string $sourceDirectory, string $archiveDirectory): void
    {
        $directory = realpath($sourceDirectory);
        if ($directory === false) {
            return;
        }

        $directoryPrefix = rtrim($directory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
        );

        foreach ($files as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false || ! str_starts_with($realPath, $directoryPrefix)) {
                continue;
            }

            $relativePath = substr($realPath, strlen($directoryPrefix));
            $archivePath = $archiveDirectory.'/'.str_replace(DIRECTORY_SEPARATOR, '/', $relativePath);
            $archive->addFile($realPath, $archivePath);
        }
    }
}
