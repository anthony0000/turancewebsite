<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use ZipArchive;

final class SitePreviewPackage
{
    public const DISK = 'public_uploads';

    public const MAX_FILES = 300;

    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public const MAX_TOTAL_BYTES = 100 * 1024 * 1024;

    public const MIME_TYPES = [
        'html' => 'text/html', 'htm' => 'text/html', 'css' => 'text/css',
        'js' => 'text/javascript', 'mjs' => 'text/javascript', 'json' => 'application/json',
        'webmanifest' => 'application/manifest+json', 'xml' => 'application/xml',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
        'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mp3' => 'audio/mpeg', 'ogg' => 'audio/ogg',
        'wav' => 'audio/wav', 'wasm' => 'application/wasm', 'txt' => 'text/plain',
    ];

    public const TEXT_EXTENSIONS = ['html', 'htm', 'css', 'js', 'mjs', 'json', 'webmanifest', 'xml', 'svg', 'txt'];

    /**
     * Extract a website ZIP into private storage.
     *
     * Archives created by macOS Finder (with __MACOSX/ and .DS_Store entries) and
     * archives that wrap the site in a single top-level folder are both accepted.
     * Files with unsupported extensions (source maps, READMEs, server code) are
     * skipped rather than failing the upload.
     *
     * @return array{stored: int, skipped: list<string>}
     */
    public static function store(UploadedFile $file, string $prefix): array
    {
        $zip = new ZipArchive();

        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['package' => 'Upload a valid ZIP package.']);
        }

        $disk = Storage::disk(self::DISK);

        try {
            $entries = self::collectEntries($zip);
            $root = self::commonRoot(array_keys($entries));
            $files = [];
            $skipped = [];
            $totalSize = 0;

            foreach ($entries as $name => [$index, $size]) {
                $relative = $root !== '' ? substr($name, strlen($root)) : $name;
                $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));

                if (! isset(self::MIME_TYPES[$extension])) {
                    $skipped[] = $relative;

                    continue;
                }

                if ($size > self::MAX_FILE_BYTES) {
                    throw ValidationException::withMessages(['package' => "{$relative} is larger than the 10 MB per-file limit."]);
                }

                $totalSize += $size;

                if ($totalSize > self::MAX_TOTAL_BYTES || count($files) >= self::MAX_FILES) {
                    throw ValidationException::withMessages(['package' => 'The ZIP exceeds the '.self::MAX_FILES.' file / 100 MB expanded limit.']);
                }

                $files[$relative] = $index;
            }

            if (! isset($files['index.html'])) {
                throw ValidationException::withMessages(['package' => 'The ZIP needs an index.html file at its root (or inside a single top-level folder).']);
            }

            foreach ($files as $relative => $index) {
                $stream = $zip->getStream($zip->getNameIndex($index));

                if (! is_resource($stream)) {
                    throw ValidationException::withMessages(['package' => "{$relative} could not be read from the ZIP."]);
                }

                try {
                    if (! $disk->put($prefix.'/'.$relative, $stream)) {
                        throw ValidationException::withMessages(['package' => 'The preview could not be stored.']);
                    }
                } finally {
                    if (is_resource($stream)) {
                        fclose($stream);
                    }
                }
            }

            return ['stored' => count($files), 'skipped' => $skipped];
        } catch (\Throwable $exception) {
            $disk->deleteDirectory($prefix);

            throw $exception;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<string, array{0: int, 1: int}> entry name => [zip index, uncompressed size]
     */
    private static function collectEntries(ZipArchive $zip): array
    {
        $entries = [];

        for ($index = 0; $index < $zip->numFiles; $index++) {
            $stat = $zip->statIndex($index);
            $name = (string) ($stat['name'] ?? '');

            if ($name === '' || str_ends_with($name, '/') || self::isArchiveJunk($name)) {
                continue;
            }

            if (self::safePath($name) === null) {
                throw ValidationException::withMessages(['package' => 'The ZIP contains an unsafe path: '.mb_strimwidth($name, 0, 80, '…').'.']);
            }

            if ($zip->getExternalAttributesIndex($index, $opsys, $attributes)
                && $opsys === ZipArchive::OPSYS_UNIX
                && (($attributes >> 16) & 0170000) === 0120000) {
                throw ValidationException::withMessages(['package' => 'Symbolic links are not allowed in preview packages.']);
            }

            $entries[$name] = [$index, (int) ($stat['size'] ?? 0)];
        }

        return $entries;
    }

    /**
     * Metadata that zip tools add, which should never be treated as site files.
     */
    private static function isArchiveJunk(string $name): bool
    {
        if (str_starts_with($name, '__MACOSX/')) {
            return true;
        }

        $base = basename($name);

        return in_array($base, ['.DS_Store', 'Thumbs.db', 'desktop.ini'], true) || str_starts_with($base, '._');
    }

    /**
     * When every file sits under one folder (e.g. "dist/…"), return "dist/" so it can be stripped.
     *
     * @param  list<string>  $names
     */
    private static function commonRoot(array $names): string
    {
        if ($names === [] || in_array('index.html', $names, true)) {
            return '';
        }

        $first = strstr($names[0], '/', true);

        if ($first === false) {
            return '';
        }

        foreach ($names as $name) {
            if (! str_starts_with($name, $first.'/')) {
                return '';
            }
        }

        return $first.'/';
    }

    /**
     * Normalise a relative path, rejecting traversal, absolute paths, hidden segments and control characters.
     * The value must already be URL-decoded (Laravel decodes route parameters).
     */
    public static function safePath(string $path): ?string
    {
        if ($path === '' || str_contains($path, '\\') || str_starts_with($path, '/') || preg_match('/[\x00-\x1f\x7f]/', $path)) {
            return null;
        }

        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part === '.' || $part === '..' || str_starts_with($part, '.')) {
                return null;
            }
        }

        return $path;
    }

    public static function contentType(string $path): ?string
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $type = self::MIME_TYPES[$extension] ?? null;

        if ($type !== null && in_array($extension, self::TEXT_EXTENSIONS, true)) {
            $type .= '; charset=UTF-8';
        }

        return $type;
    }
}
