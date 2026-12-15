<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use SQLite3;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

class SystemUpdate
{
    public const REPOSITORY = 'https://github.com/BPIngenieros/garitamercado';

    public function enabled(): bool
    {
        $driver = config('database.default');

        return config('system-update.enabled') && (
            $driver === 'sqlite' || (config('system-update.cloudpanel') && in_array($driver, ['mysql', 'mariadb'], true))
        );
    }

    public function status(): array
    {
        $path = $this->directory().'/status.json';

        return is_file($path) ? json_decode(File::get($path), true, flags: JSON_THROW_ON_ERROR) : [];
    }

    public function compareVersions(): array
    {
        $git = config('system-update.git');
        $installed = $this->process([$git, 'rev-parse', '--verify', 'HEAD'], 5);
        $reference = $this->process([$git, 'ls-remote', '--exit-code', self::REPOSITORY.'.git', 'refs/heads/main'], 10);

        if (! preg_match('/\A[0-9a-f]{40}\z/', $installed)
            || ! preg_match('/\A([0-9a-f]{40})\trefs\/heads\/main\z/', $reference, $matches)) {
            throw new RuntimeException('No se pudieron identificar las versiones.');
        }

        return ['installed' => $installed, 'github' => $matches[1]];
    }

    public function request(): bool
    {
        return $this->locked(function (): bool {
            $current = $this->status();
            if (in_array($current['status'] ?? null, ['pending', 'updating', 'interrupted'], true)) {
                return false;
            }
            $this->save(['status' => 'pending', 'message' => 'Solicitud en cola. El actualizador verificará GitHub.']);

            return true;
        });
    }

    public function run(bool $retry = false): bool
    {
        if (! $this->enabled()) {
            return true;
        }

        return $this->locked(function () use ($retry): bool {
            $previous = $this->status();
            $resume = $retry && in_array($previous['status'] ?? null, ['interrupted', 'updating'], true);
            if (! in_array($previous['status'] ?? null, ['pending', 'checking'], true) && ! $resume) {
                return true;
            }

            $maintenance = $resume;
            $canLeaveMaintenance = false;
            $target = $resume ? ($previous['target'] ?? null) : null;
            $head = null;
            $step = 'verificar la instalación';
            try {
                $base = realpath(base_path());
                $root = realpath($this->git('rev-parse', '--show-toplevel'));
                if ($root === false || $base !== $root || $this->git('branch', '--show-current') !== 'main') {
                    throw new RuntimeException('La instalación debe ser un checkout de la rama main.');
                }
                if (! $resume && app()->isDownForMaintenance()) {
                    throw new RuntimeException('La instalación ya está en mantenimiento.');
                }
                $head = $this->git('rev-parse', 'HEAD');
                $step = 'consultar GitHub';
                if (! $resume) {
                    $reference = 'refs/garita/github-main';
                    $this->save(['status' => 'checking', 'message' => 'Consultando la rama main en GitHub.']);
                    $this->git('fetch', '--no-tags', '--no-recurse-submodules', '--no-write-fetch-head',
                        self::REPOSITORY.'.git', '+refs/heads/main:'.$reference);
                    $target = $this->git('rev-parse', $reference);
                    if ($head === $target) {
                        $this->save(['status' => 'complete', 'message' => 'El sistema ya está al día.', 'version' => substr($head, 0, 12)]);

                        return true;
                    }
                }
                if (! is_string($target) || ! preg_match('/\A[0-9a-f]{40}\z/', $target)) {
                    throw new RuntimeException('No se pudo identificar la versión de destino.');
                }
                if ($this->git('status', '--porcelain', '--untracked-files=no') !== '') {
                    throw new RuntimeException('Hay cambios locales en archivos del sistema. Se conservaron.');
                }
                $step = 'validar que la versión de GitHub sea posterior a la instalada';
                $this->git('merge-base', '--is-ancestor', $head, $target);

                $step = 'comprobar Composer y npm';
                $composer = config('system-update.composer');
                $npm = config('system-update.npm');
                $composerIsPhpFile = str_ends_with($composer, '.phar') || (basename($composer) === 'composer' && is_file($composer));
                $composerCommand = $composerIsPhpFile ? [PHP_BINARY, $composer] : [$composer];
                $npmCommand = str_ends_with($npm, '.js') ? [config('system-update.node'), $npm] : [$npm];
                $this->process([...$composerCommand, '--version']);
                $this->process([...$npmCommand, '--version']);
                if ($head !== $target && config('database.default') !== 'sqlite') {
                    $step = 'comprobar el exportador de CloudPanel';
                    $this->process([config('system-update.clpctl'), 'db:export', '--help']);
                }

                if (! app()->isDownForMaintenance()) {
                    $step = 'activar el mantenimiento';
                    $this->save(['status' => 'updating', 'message' => 'Instalando la versión de GitHub.', 'target' => $target]);
                    $this->process([PHP_BINARY, 'artisan', 'down', '--retry=60']);
                    $maintenance = true;
                    $canLeaveMaintenance = ! $resume;
                }
                if ($head !== $target) {
                    $step = 'respaldar la base de datos';
                    $this->backup();
                    $step = 'incorporar la versión';
                    $canLeaveMaintenance = false;
                    $this->git('merge', '--ff-only', '--no-overwrite-ignore', $target);
                }
                $step = 'instalar dependencias';
                $this->process([...$composerCommand, 'install', '--no-interaction', '--prefer-dist']);
                $this->process([...$npmCommand, 'ci', '--no-audit', '--no-fund']);
                $step = 'compilar los recursos';
                $this->process([...$npmCommand, 'run', 'build']);
                $step = 'aplicar las migraciones';
                $this->process([PHP_BINARY, 'artisan', 'config:clear']);
                $this->process([PHP_BINARY, 'artisan', 'route:clear']);
                $this->process([PHP_BINARY, 'artisan', 'migrate', '--force']);
                $this->process([PHP_BINARY, 'artisan', 'view:clear']);
                $step = 'finalizar el mantenimiento';
                $this->process([PHP_BINARY, 'artisan', 'up']);
                $this->save(['status' => 'complete', 'message' => 'Actualización instalada.', 'version' => substr($target, 0, 12)]);

                return true;
            } catch (Throwable $error) {
                report($error);
                if ($canLeaveMaintenance) {
                    try {
                        $this->process([PHP_BINARY, 'artisan', 'up']);
                        $maintenance = false;
                    } catch (Throwable $recoveryError) {
                        report($recoveryError);
                    }
                }
                $message = $error instanceof RuntimeException && ! $error instanceof ProcessFailedException && ! $error instanceof ProcessTimedOutException
                    ? $error->getMessage()
                    : 'No se pudo '.$step.'. Consulta el registro del actualizador.';
                $this->save(['status' => $maintenance ? 'interrupted' : 'failed', 'message' => $message, 'target' => $target]);

                return false;
            }
        });
    }

    private function backup(): void
    {
        $directory = $this->directory().'/backups';
        File::ensureDirectoryExists($directory, 0700, true);
        $path = $directory.'/'.now()->format('Ymd-His').'-'.bin2hex(random_bytes(4));
        if (config('database.default') !== 'sqlite') {
            $this->backupCloudPanel($path.'.sql.gz');

            return;
        }
        $source = new SQLite3(config('database.connections.sqlite.database'), SQLITE3_OPEN_READONLY);
        $source->busyTimeout(5000);
        $destination = new SQLite3($path.'.sqlite');
        try {
            if (! $source->backup($destination)) {
                throw new RuntimeException('No se pudo respaldar la base de datos.');
            }
        } finally {
            $destination->close();
            $source->close();
        }
    }

    private function backupCloudPanel(string $path): void
    {
        $connection = DB::connection();
        $database = $connection->getDatabaseName();
        if (! in_array($connection->getConfig('host'), ['127.0.0.1', 'localhost'], true)
            || (int) $connection->getConfig('port') !== 3306
            || ! preg_match('/\A[a-zA-Z0-9_-]+\z/', $database)) {
            throw new RuntimeException('El respaldo de CloudPanel requiere una base local en el puerto 3306.');
        }

        $temporary = $path.'.part.sql.gz';
        try {
            $this->process([config('system-update.clpctl'), 'db:export', '--databaseName='.$database, '--file='.$temporary]);
            if (! is_file($temporary) || filesize($temporary) <= 20
                || file_get_contents($temporary, length: 2) !== "\x1f\x8b"
                || ! chmod($temporary, 0600) || ! rename($temporary, $path)) {
                throw new RuntimeException('CloudPanel no generó un respaldo válido. No se actualizó el sistema.');
            }
        } finally {
            if (is_file($temporary)) {
                unlink($temporary);
            }
        }
    }

    private function git(string ...$arguments): string
    {
        return $this->process([config('system-update.git'), '-c', 'core.hooksPath='.($this->directory().'/no-hooks'), ...$arguments]);
    }

    private function process(array $command, int $timeout = 240): string
    {
        $process = new Process($command, base_path(), ['GIT_TERMINAL_PROMPT' => '0', 'GCM_INTERACTIVE' => 'never']);
        $process->setTimeout($timeout);

        return trim($process->mustRun()->getOutput());
    }

    private function directory(): string
    {
        return storage_path('app/private/system-update');
    }

    private function save(array $status): void
    {
        File::replace($this->directory().'/status.json', json_encode($status + ['at' => now()->toDateTimeString()], JSON_THROW_ON_ERROR));
    }

    private function locked(callable $operation): bool
    {
        File::ensureDirectoryExists($this->directory(), 0700, true);
        $file = fopen($this->directory().'/update.lock', 'c');
        try {
            return flock($file, LOCK_EX | LOCK_NB) && $operation();
        } finally {
            fclose($file);
        }
    }
}
