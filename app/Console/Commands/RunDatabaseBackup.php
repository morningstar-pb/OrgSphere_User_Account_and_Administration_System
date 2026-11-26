<?php

namespace App\Console\Commands;

use App\Models\AuditTrail;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class RunDatabaseBackup extends Command
{
    protected $signature = 'database:auto-backup';

    protected $description = 'Automatically generates a database backup and cleans up old backups.';

    public function handle(SystemBackupArchive $archiveBuilder): int
    {
        try {
            $settings = SystemSetting::query()->pluck('value', 'key');
            if ($settings->get('backup_enabled', '1') !== '1') {
                $this->info('Automated backups are disabled.');

                return self::SUCCESS;
            }

            $frequency = $settings->get('backup_frequency', 'daily');
            $lastBackup = $settings->get('last_auto_backup_at');
            $requiredInterval = $frequency === 'weekly' ? 7 : 1;
            if ($lastBackup && Carbon::parse($lastBackup)->gt(now()->subDays($requiredInterval))) {
                return self::SUCCESS;
            }

            $backupPath = storage_path('app/backups');
            if (! File::exists($backupPath)) {
                File::makeDirectory($backupPath, 0755, true, true);
            }

            // 1. Generate new backup
            $filename = 'backup_auto_system_'.date('Y-m-d_H-i-s').'_'.uniqid().'.zip';
            $destination = $backupPath.DIRECTORY_SEPARATOR.$filename;

            $sqlContent = "-- ==========================================\n";
            $sqlContent .= '-- '.config('app.name')." Automated Database Backup\n";
            $sqlContent .= '-- Generated: '.date('Y-m-d H:i:s')."\n";
            $sqlContent .= "-- ==========================================\n\n";

            $sqlContent .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

            $connection = DB::connection('mysql');
            $pdo = $connection->getPdo();

            $dbName = config('database.connections.mysql.database');
            $stmt = $pdo->prepare('SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = ?');
            $stmt->execute([$dbName]);
            $tables = $stmt->fetchAll(\PDO::FETCH_COLUMN);

            if (empty($tables)) {
                $tables = ['users', 'audit_trails', 'migrations', 'sessions'];
            }

            foreach ($tables as $tableName) {
                $createStmt = $pdo->query("SHOW CREATE TABLE `{$tableName}`");
                $createRow = $createStmt->fetch(\PDO::FETCH_ASSOC);

                if ($createRow) {
                    $createSql = array_values($createRow)[1] ?? array_values($createRow)[0];
                    $sqlContent .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
                    $sqlContent .= $createSql.";\n\n";

                    $rowsStmt = $pdo->query("SELECT * FROM `{$tableName}`");
                    $rows = $rowsStmt->fetchAll(\PDO::FETCH_ASSOC);

                    foreach ($rows as $row) {
                        $columns = array_keys($row);
                        $values = array_values($row);

                        $escapedValues = array_map(function ($val) use ($pdo) {
                            if (is_null($val)) {
                                return 'NULL';
                            }

                            return $pdo->quote($val);
                        }, $values);

                        $sqlContent .= sprintf(
                            "INSERT INTO `%s` (`%s`) VALUES (%s);\n",
                            $tableName,
                            implode('`, `', $columns),
                            implode(', ', $escapedValues)
                        );
                    }
                    $sqlContent .= "\n";
                }
            }

            $sqlContent .= "SET FOREIGN_KEY_CHECKS=1;\n";
            $archiveBuilder->create($sqlContent, $destination);
            SystemSetting::query()->updateOrCreate(
                ['key' => 'last_auto_backup_at'],
                ['value' => now()->toDateTimeString()]
            );

            AuditTrail::create([
                'user_id' => null, // System automated action
                'action_type' => 'Scheduled Backup',
                'description' => 'Automated system backup (database and uploaded files) created: '.$filename,
                'ip_address' => '127.0.0.1',
            ]);

            $retentionDays = (int) $settings->get('backup_retention_days', 30);
            $files = File::files($backupPath);
            foreach ($files as $file) {
                if (Carbon::createFromTimestamp($file->getMTime())->lt(now()->subDays($retentionDays))) {
                    File::delete($file->getPathname());
                }
            }

            $this->info('Automated backup created and old files pruned successfully.');

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('Automated backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
