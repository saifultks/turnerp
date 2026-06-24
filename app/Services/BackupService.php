<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Pure-PHP MySQL backup/restore so it works on shared cPanel hosting without
 * shell access to mysqldump. Dumps schema + data to a single .sql file.
 */
class BackupService
{
    private string $dir = 'backups';

    public function create(): string
    {
        Storage::disk('local')->makeDirectory($this->dir);
        $filename = 'backup-'.now()->format('Ymd-His').'.sql';
        $path = Storage::disk('local')->path($this->dir.'/'.$filename);

        $handle = fopen($path, 'w');
        fwrite($handle, '-- DTEX ERP backup '.now()->toDateTimeString()."\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach ($this->tables() as $table) {
            $create = DB::select("SHOW CREATE TABLE `{$table}`")[0]->{'Create Table'};
            fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$create};\n\n");

            DB::table($table)->orderBy((DB::getSchemaBuilder()->hasColumn($table, 'id') ? 'id' : DB::raw('1')))
                ->chunk(500, function ($rows) use ($handle, $table) {
                    foreach ($rows as $row) {
                        $values = collect((array) $row)->map(fn ($v) => $this->quote($v))->implode(', ');
                        $cols = collect(array_keys((array) $row))->map(fn ($c) => "`{$c}`")->implode(', ');
                        fwrite($handle, "INSERT INTO `{$table}` ({$cols}) VALUES ({$values});\n");
                    }
                });
            fwrite($handle, "\n");
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($handle);

        return $filename;
    }

    public function restore(string $filename): void
    {
        $path = Storage::disk('local')->path($this->dir.'/'.$filename);
        if (! file_exists($path)) {
            throw new \RuntimeException('Backup file not found.');
        }

        DB::unprepared(file_get_contents($path));
    }

    /** @return array<int, array{name:string, size:int, created_at:int}> */
    public function list(): array
    {
        Storage::disk('local')->makeDirectory($this->dir);

        return collect(Storage::disk('local')->files($this->dir))
            ->filter(fn ($f) => str_ends_with($f, '.sql'))
            ->map(fn ($f) => [
                'name' => basename($f),
                'size' => Storage::disk('local')->size($f),
                'created_at' => Storage::disk('local')->lastModified($f),
            ])
            ->sortByDesc('created_at')->values()->all();
    }

    public function delete(string $filename): void
    {
        Storage::disk('local')->delete($this->dir.'/'.$filename);
    }

    public function path(string $filename): string
    {
        return Storage::disk('local')->path($this->dir.'/'.$filename);
    }

    /** @return array<int, string> */
    private function tables(): array
    {
        $db = DB::getDatabaseName();

        return collect(DB::select('SHOW TABLES'))
            ->map(fn ($row) => array_values((array) $row)[0])
            ->all();
    }

    private function quote($value): string
    {
        if (is_null($value)) {
            return 'NULL';
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return DB::getPdo()->quote((string) $value);
    }
}
