<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// One-time host setup runner (no artisan on InfinityFree). Token-gated, 404 on mismatch.
class OcmSetupController extends Controller
{
    public function run(string $token, string $step = 'status')
    {
        $expected = (string) config('ocm.setup_token', '');
        if ($expected === '' || !hash_equals($expected, $token)) {
            abort(404);
        }
        @set_time_limit(300);
        switch ($step) {
            case 'status':
                $tables = ['users','departments','doctor_profiles','availabilities','appointments','enquiries','topics','meta','reviews','visits','prescriptions','notifications','messages','patient_reports','migrations'];
                $out = ['app' => 'ocm-v2-laravel', 'php' => PHP_VERSION, 'driver' => DB::connection()->getDriverName(), 'tables' => []];
                foreach ($tables as $t) {
                    try { $out['tables'][$t] = DB::table($t)->count(); } catch (\Throwable $e) { $out['tables'][$t] = 'missing'; }
                }
                return response()->json($out);
            case 'backup':
                return $this->backup();
            case 'migrate':
                Artisan::call('migrate:fresh', ['--force' => true]);
                return response()->json(['ran' => 'migrate:fresh', 'output' => trim(Artisan::output())]);
            case 'seed':
                Artisan::call('db:seed', ['--force' => true]);
                return response()->json(['ran' => 'db:seed', 'output' => trim(Artisan::output())]);
            default:
                abort(404);
        }
    }

    // Plain-SQL dump of every table in the current database (server-side backup before cutover).
    private function backup()
    {
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        if ($driver !== 'mysql') {
            return response()->json(['error' => 'backup step is for the MySQL host database'], 400);
        }
        $name = 'ocm-backup-' . gmdate('Ymd-His') . '.sql';
        return response()->streamDownload(function () use ($pdo) {
            $out = fopen('php://output', 'w');
            fwrite($out, "-- OCM database backup " . gmdate('c') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(\PDO::FETCH_ASSOC);
                fwrite($out, "DROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n");
                $rows = $pdo->query("SELECT * FROM `$table`");
                while ($row = $rows->fetch(\PDO::FETCH_NUM)) {
                    $vals = array_map(function ($v) use ($pdo) {
                        return $v === null ? 'NULL' : $pdo->quote((string) $v);
                    }, $row);
                    fwrite($out, "INSERT INTO `$table` VALUES (" . implode(',', $vals) . ");\n");
                }
                fwrite($out, "\n");
            }
            fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($out);
        }, $name, ['Content-Type' => 'application/sql']);
    }
}
