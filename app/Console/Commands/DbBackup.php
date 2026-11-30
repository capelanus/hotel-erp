<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class DbBackup extends Command
{
    protected $signature = 'db:backup {--dir=backups : Carpeta dentro de storage/app}';
    protected $description = 'Volcado comprimido de la base de datos (mysqldump) en storage/app/backups';

    public function handle(): int
    {
        $conn = config('database.connections.' . config('database.default'));
        if (($conn['driver'] ?? null) !== 'mysql') {
            $this->error('Solo hay soporte para MySQL.');
            return self::FAILURE;
        }

        $dir = trim($this->option('dir'), '/');
        Storage::disk('local')->makeDirectory($dir);
        $archivo = Storage::disk('local')->path($dir . '/' . $conn['database'] . '_' . now()->format('Ymd_His') . '.sql.gz');

        $cmd = sprintf(
            'mysqldump --no-tablespaces --single-transaction --quick --routines --triggers -h%s -P%s -u%s %s | gzip > %s',
            escapeshellarg($conn['host'] ?? '127.0.0.1'),
            escapeshellarg((string) ($conn['port'] ?? 3306)),
            escapeshellarg($conn['username']),
            escapeshellarg($conn['database']),
            escapeshellarg($archivo)
        );

        $proceso = Process::fromShellCommandline($cmd, null, ['MYSQL_PWD' => (string) ($conn['password'] ?? '')], null, 600);
        $proceso->run();

        if (! $proceso->isSuccessful() || ! is_file($archivo) || filesize($archivo) < 100) {
            @unlink($archivo);
            $this->error('Falló el backup: ' . trim($proceso->getErrorOutput()));
            return self::FAILURE;
        }

        $this->info('Backup creado: ' . $archivo . ' (' . round(filesize($archivo) / 1024) . ' KB)');
        return self::SUCCESS;
    }

    /** Ruta del backup más reciente con menos de $horas horas, o null. */
    public static function ultimoReciente(int $horas = 24, string $dir = 'backups'): ?string
    {
        $archivos = collect(Storage::disk('local')->files($dir))
            ->filter(fn ($f) => str_ends_with($f, '.sql.gz'))
            ->map(fn ($f) => ['f' => $f, 't' => Storage::disk('local')->lastModified($f)])
            ->sortByDesc('t')->first();

        if (! $archivos || $archivos['t'] < now()->subHours($horas)->getTimestamp()) {
            return null;
        }
        return Storage::disk('local')->path($archivos['f']);
    }
}
