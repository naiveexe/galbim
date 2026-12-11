<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class OfficeController extends Controller
{
    private const MAP = [
        'word-ke-pdf' => ['ext' => ['doc', 'docx', 'odt', 'rtf'], 'out' => 'pdf', 'app' => 'Word'],
        'excel-ke-pdf' => ['ext' => ['xls', 'xlsx', 'ods', 'csv'], 'out' => 'pdf', 'app' => 'Excel'],
        'ppt-ke-pdf' => ['ext' => ['ppt', 'pptx', 'odp'], 'out' => 'pdf', 'app' => 'PowerPoint'],
        'html-ke-pdf' => ['ext' => ['html', 'htm'], 'out' => 'pdf', 'app' => 'Word'],
        'pdf-ke-word' => ['ext' => ['pdf'], 'out' => 'docx', 'app' => 'Word'],
    ];

    public function convert(Request $request, string $tool)
    {
        abort_unless(isset(self::MAP[$tool]), 404);
        $cfg = self::MAP[$tool];

        $request->validate(['file' => 'required|file|max:51200']);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, $cfg['ext'])) {
            return response()->json(['error' => 'Format file tidak cocok. Gunakan: '.implode(', ', $cfg['ext'])], 422);
        }

        @set_time_limit(0);
        $dir = storage_path('app'.DIRECTORY_SEPARATOR.'office'.DIRECTORY_SEPARATOR.Str::uuid());
        File::ensureDirectoryExists($dir);
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'dokumen';
        $file->move($dir, $name.'.'.$ext);
        $input = $dir.DIRECTORY_SEPARATOR.$name.'.'.$ext;
        $output = $dir.DIRECTORY_SEPARATOR.$name.'.'.$cfg['out'];

        $process = new Process([
            'powershell', '-NoProfile', '-NonInteractive', '-ExecutionPolicy', 'Bypass',
            '-File', base_path('scripts'.DIRECTORY_SEPARATOR.'office-convert.ps1'),
            '-Tool', $tool, '-In', $input, '-Out', $output,
        ], null, DownloadController::tempEnv());
        $process->setTimeout(180);

        try {
            $process->run();
        } catch (\Throwable $e) {
            File::deleteDirectory($dir);
            return response()->json(['error' => 'Konversi kelamaan atau PowerShell tidak bisa dijalankan. Coba lagi.'], 500);
        }

        if ($process->getExitCode() === 2) {
            File::deleteDirectory($dir);
            return response()->json(['error' => "Microsoft {$cfg['app']} tidak ditemukan di laptop ini. Pastikan Microsoft Office sudah terinstall dan aktif."], 500);
        }

        if (! $process->isSuccessful() || ! file_exists($output)) {
            $detail = trim($process->getErrorOutput()."\n".$process->getOutput());
            File::deleteDirectory($dir);
            return response()->json([
                'error' => "Microsoft {$cfg['app']} gagal mengonversi file ini. Tutup jendela Office yang sedang terbuka, lalu coba lagi.",
                'detail' => Str::limit($detail, 400),
            ], 422);
        }

        register_shutdown_function(fn () => File::deleteDirectory($dir));

        return response()->download($output, $name.'.'.$cfg['out']);
    }
}
