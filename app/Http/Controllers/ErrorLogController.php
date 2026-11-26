<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class ErrorLogController extends Controller
{
    private const MAX_LOG_BYTES = 524288;

    private const MAX_LOG_LINES = 2000;

    private const MAX_ENTRIES = 100;

    public function index(Request $request): View
    {
        $logFiles = $this->availableLogFiles();
        $validated = $request->validate([
            'file' => ['nullable', 'string', Rule::in(array_keys($logFiles))],
        ]);
        $selectedFile = $validated['file'] ?? array_key_first($logFiles);
        $entries = $selectedFile === null
            ? []
            : $this->readRecentErrors($logFiles[$selectedFile]);

        return view('admin.logs.errors', [
            'logFiles' => $logFiles,
            'selectedFile' => $selectedFile,
            'entries' => $entries,
        ]);
    }

    private function availableLogFiles(): array
    {
        $logDirectory = realpath(storage_path('logs'));
        if ($logDirectory === false) {
            return [];
        }

        $directoryPrefix = rtrim($logDirectory, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        $logFiles = [];
        foreach (File::files($logDirectory) as $file) {
            if (strtolower($file->getExtension()) !== 'log') {
                continue;
            }

            $realPath = $file->getRealPath();
            if ($realPath === false || ! str_starts_with($realPath, $directoryPrefix)) {
                continue;
            }

            $logFiles[$file->getFilename()] = $realPath;
        }

        uasort($logFiles, static function (string $leftPath, string $rightPath): int {
            return (filemtime($rightPath) ?: 0) <=> (filemtime($leftPath) ?: 0);
        });

        return $logFiles;
    }

    private function readRecentErrors(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open the selected application log.');
        }

        try {
            $fileStats = fstat($handle);
            if ($fileStats === false) {
                throw new RuntimeException('Unable to inspect the selected application log.');
            }

            $position = (int) $fileStats['size'];
            $bytesRead = 0;
            $lineCount = 0;
            $chunks = [];

            while (
                $position > 0
                && $bytesRead < self::MAX_LOG_BYTES
                && $lineCount < self::MAX_LOG_LINES
            ) {
                $chunkLength = min(8192, $position, self::MAX_LOG_BYTES - $bytesRead);
                $position -= $chunkLength;

                if (fseek($handle, $position) !== 0) {
                    throw new RuntimeException('Unable to seek within the selected application log.');
                }

                $chunk = fread($handle, $chunkLength);
                if ($chunk === false) {
                    throw new RuntimeException('Unable to read the selected application log.');
                }

                $chunks[] = $chunk;
                $bytesRead += strlen($chunk);
                $lineCount += substr_count($chunk, "\n");
            }
        } finally {
            fclose($handle);
        }

        $lines = preg_split('/\r\n|\n|\r/', implode('', array_reverse($chunks))) ?: [];
        $entries = [];

        foreach (array_slice($lines, -(self::MAX_LOG_LINES + 1)) as $line) {
            if (preg_match(
                '/^\[(?<timestamp>[^\]]+)\]\s+\S+\.(?<level>EMERGENCY|ALERT|CRITICAL|ERROR):\s*(?<message>.*)$/',
                $line,
                $matches
            ) !== 1) {
                continue;
            }

            $entries[] = [
                'timestamp' => $matches['timestamp'],
                'level' => $matches['level'],
                'message' => Str::limit(trim($matches['message']), 500),
            ];
        }

        return array_slice(array_reverse($entries), 0, self::MAX_ENTRIES);
    }
}
