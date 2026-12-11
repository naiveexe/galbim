<?php

namespace App\Console\Commands;

use App\Support\Ytdlp;
use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

// Membaca detail video di belakang layar supaya download bisa langsung mulai
class SedotWarm extends Command
{
    protected $signature = 'sedot:warm {hash}';
    protected $description = 'Siapkan cache info yt-dlp untuk satu link';

    public function handle(): int
    {
        $hash = $this->argument('hash');
        if (! preg_match('/^[a-f0-9]{40}$/', $hash)) {
            return self::FAILURE;
        }
        $base = storage_path('app'.DIRECTORY_SEPARATOR.'info'.DIRECTORY_SEPARATOR.$hash.'.json');
        $url = @file_get_contents($base.'.url');
        if (! $url) {
            return self::FAILURE;
        }
        $p = new Process([...Ytdlp::base(null, $url), '-J', $url], null, Ytdlp::tempEnv());
        $p->setTimeout(120);
        $p->run();
        if ($p->isSuccessful() && str_starts_with(trim($p->getOutput()), '{')) {
            file_put_contents($base.'.tmp', $p->getOutput());
            rename($base.'.tmp', $base);
        }
        @unlink($base.'.url');

        return self::SUCCESS;
    }
}
