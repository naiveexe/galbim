<?php

namespace App\Console\Commands;

use App\Support\Ytdlp;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

// Pekerja yang selalu siaga: mengambil tugas dari antrean dan menjalankannya (maks 4 sekaligus)
class SedotWorker extends Command
{
    protected $signature = 'sedot:worker';
    protected $description = 'Worker antrean download Galbim (dinyalakan otomatis)';

    public function handle(): int
    {
        $root = storage_path('app');
        $beat = $root.DIRECTORY_SEPARATOR.'worker'.DIRECTORY_SEPARATOR.'beat';
        $queue = $root.DIRECTORY_SEPARATOR.'queue';
        File::ensureDirectoryExists(dirname($beat));
        File::ensureDirectoryExists($queue);

        // Hanya boleh satu worker
        $lockHandle = fopen(dirname($beat).DIRECTORY_SEPARATOR.'worker.lock', 'c');
        if (! flock($lockHandle, LOCK_EX | LOCK_NB)) {
            return self::SUCCESS;
        }
        @unlink(dirname($beat).DIRECTORY_SEPARATOR.'starting');

        $children = [];
        $lastWork = time();
        $lastClean = 0;

        while (true) {
            touch($beat);
            $children = array_values(array_filter($children, fn (Process $p) => $p->isRunning()));

            $tasks = glob($queue.DIRECTORY_SEPARATOR.'*.task') ?: [];
            sort($tasks);
            foreach ($tasks as $task) {
                if (count($children) >= 4) {
                    break;
                }
                $claimed = $task.'.taken';
                if (! @rename($task, $claimed)) {
                    continue;
                }
                [$type, $arg] = array_pad(explode('|', trim((string) @file_get_contents($claimed)), 2), 2, '');
                @unlink($claimed);
                $valid = ($type === 'run' && preg_match('/^[0-9a-f-]{36}$/', $arg)) || ($type === 'warm' && preg_match('/^[0-9a-f]{40}$/', $arg));
                if (! $valid) {
                    continue;
                }
                $p = new Process([PHP_BINARY, base_path('artisan'), 'sedot:'.$type, $arg], base_path(), Ytdlp::tempEnv());
                $p->setTimeout(null);
                $p->disableOutput();
                $p->start();
                $children[] = $p;
                $lastWork = time();
            }

            if ($children) {
                $lastWork = time();
            }
            if (time() - $lastClean > 300) {
                $this->cleanup($root);
                $lastClean = time();
            }
            if (time() - $lastWork > 6 * 3600) {
                break; // istirahat setelah 6 jam tanpa kerjaan, nanti dinyalakan lagi otomatis
            }
            usleep(150000);
        }

        return self::SUCCESS;
    }

    // Hapus file lama supaya disk tidak penuh
    private function cleanup(string $root): void
    {
        $now = time();
        foreach (glob($root.DIRECTORY_SEPARATOR.'jobs'.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $d) {
            $job = @json_decode((string) @file_get_contents($d.DIRECTORY_SEPARATOR.'job.json'), true) ?: [];
            if ($now - ($job['created'] ?? filemtime($d)) > 1800 && ($job['status'] ?? '') !== 'running') {
                File::deleteDirectory($d);
            }
        }
        foreach (['info' => 7200, 'prefetch' => 1800] as $dir => $age) {
            foreach (glob($root.DIRECTORY_SEPARATOR.$dir.DIRECTORY_SEPARATOR.'*') ?: [] as $f) {
                if (is_file($f) && $now - filemtime($f) > $age) {
                    @unlink($f);
                }
            }
        }
        foreach (['sedot', 'office'] as $dir) {
            foreach (glob($root.DIRECTORY_SEPARATOR.$dir.DIRECTORY_SEPARATOR.'*', GLOB_ONLYDIR) ?: [] as $d) {
                if ($now - filemtime($d) > 3600) {
                    File::deleteDirectory($d);
                }
            }
        }
    }
}
