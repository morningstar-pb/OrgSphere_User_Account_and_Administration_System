<?php

namespace App\Http\Controllers;

use App\Models\AuditTrail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class AdminController extends Controller
{
    public function dashboard()
    {
        $totalUsers = User::count();
        $users = User::orderBy('created_at', 'desc')->paginate(10);
        $recentUsers = $users;
        $auditTrails = AuditTrail::orderBy('created_at', 'desc')->take(50)->get();

        return view('admin.dashboard', compact('totalUsers', 'users', 'recentUsers', 'auditTrails'));
    }

    public function users()
    {
        $admins = User::where('role', 'admin')->orderBy('created_at', 'desc')->paginate(10, ['*'], 'admin_page');
        $regularUsers = User::where('role', 'user')->orderBy('created_at', 'desc')->paginate(10, ['*'], 'user_page');

        return view('admin.users', compact('admins', 'regularUsers'));
    }

    public function toggleStatus(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot deactivate your own active account.']);
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Toggle User Status',
            'description' => 'User '.$user->username.' status changed to '.($user->is_active ? 'Active' : 'Deactivated'),
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', 'User status updated successfully.');
    }

    public function updateRole(Request $request, User $user)
    {
        $request->validate([
            'role' => 'required|in:user,admin',
        ]);

        if ($user->id === Auth::id() && $request->role !== 'admin') {
            return back()->withErrors(['error' => 'You cannot strip your own admin role.']);
        }

        $oldRole = $user->role;
        $user->role = $request->role;
        $user->save();

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Update Role',
            'description' => 'Updated role for user '.$user->username.' from '.$oldRole.' to '.$request->role,
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', 'User role updated successfully.');
    }

    public function destroy(User $user)
    {
        if ($user->id === Auth::id()) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        if ($user->is_active) {
            return back()->withErrors(['error' => 'You must deactivate the user account before deleting it.']);
        }

        $username = $user->username;
        $user->delete();

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Delete User',
            'description' => 'Deleted user account: '.$username,
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', 'User deleted successfully.');
    }

    public function auditTrail(Request $request)
    {
        $query = AuditTrail::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('action_type')) {
            $query->where('action_type', $request->action_type);
        }

        $auditTrails = $query->paginate(20);

        return view('admin.audit', compact('auditTrails'));
    }

    public function backups()
    {
        $backupPath = storage_path('app/backups');
        if (! File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0755, true);
        }

        $files = File::files($backupPath);
        $backups = [];

        foreach ($files as $file) {
            $backups[] = [
                'filename' => $file->getFilename(),
                'size' => number_format($file->getSize() / 1024 / 1024, 2).' MB',
                'created_at' => Carbon::createFromTimestamp($file->getMTime())->toDateTimeString(),
            ];
        }

        usort($backups, function ($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });

        return view('admin.backups', compact('backups'));
    }

    public function createBackup()
    {
        $backupPath = storage_path('app/backups');
        if (! File::exists($backupPath)) {
            File::makeDirectory($backupPath, 0755, true, true);
        }

        $filename = 'backup_mysql_'.date('Y-m-d_H-i-s').'_'.uniqid().'.sql';
        $destination = $backupPath.DIRECTORY_SEPARATOR.$filename;

        $sqlContent = "-- ==========================================\n";
        $sqlContent .= '-- '.config('app.name')." Database Backup\n";
        $sqlContent .= '-- Generated: '.date('Y-m-d H:i:s')."\n";
        $sqlContent .= "-- ==========================================\n\n";

        $sqlContent .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        try {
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
                try {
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
                } catch (\Exception $tableEx) {
                    $sqlContent .= "-- Error table {$tableName}: ".$tableEx->getMessage()."\n\n";
                }
            }
        } catch (\Exception $dbEx) {
            $sqlContent .= '-- Critical DB Error: '.$dbEx->getMessage()."\n";
        }

        $sqlContent .= "SET FOREIGN_KEY_CHECKS=1;\n";

        // DEBUG: Force print out the entire generated SQL string to your browser screen
        dd($sqlContent);

        $bytes = file_put_contents($destination, $sqlContent);
        if ($bytes === false || $bytes === 0) {
            throw new \Exception('Failed to write backup data. Check disk permissions.');
        }

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Create Backup',
            'description' => 'Manual MySQL database backup generated: '.$filename,
            'ip_address' => request()->ip(),
        ]);

        return back()->with('success', 'Database backup created successfully.');
    }

    public function downloadBackup($filename)
    {
        $filePath = storage_path('app/backups/'.$filename);

        if (! File::exists($filePath)) {
            abort(404, 'Backup file not found.');
        }

        AuditTrail::create([
            'user_id' => Auth::id(),
            'action_type' => 'Download Backup',
            'description' => 'Downloaded backup file: '.$filename,
            'ip_address' => request()->ip(),
        ]);

        return response()->download($filePath);
    }

    public function deleteBackup($filename)
    {
        $filePath = storage_path('app/backups/'.$filename);

        if (File::exists($filePath)) {
            File::delete($filePath);

            AuditTrail::create([
                'user_id' => Auth::id(),
                'action_type' => 'Delete Backup',
                'description' => 'Deleted backup file: '.$filename,
                'ip_address' => request()->ip(),
            ]);

            return back()->with('success', 'Backup deleted successfully.');
        }

        return back()->withErrors(['error' => 'Backup file not found.']);
    }
}
