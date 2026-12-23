<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Đẩy các file backup DB (*.sql.gz) trong storage/app/backups/db lên disk 's3_backup',
 * sau đó dọn bản cũ ở local và trên S3.
 *
 * File dump được tạo bởi scripts/backup-db.sh trên host (docker exec vào MariaDB).
 */
class BackupPush extends Command
{
    protected $signature = 'backup:push
                            {--keep-local=7 : Số ngày giữ bản local (chỉ xoá khi đã có trên S3)}
                            {--keep-s3=30 : Số ngày giữ bản trên S3 (0 = không xoá)}
                            {--list : Chỉ liệt kê các bản trên S3}';

    protected $description = 'Upload backup DB lên S3 và dọn bản cũ';

    private const LOCAL_DIR = 'backups/db';

    public function handle(): int
    {
        $s3 = Storage::disk('s3_backup');
        $local = Storage::disk('local');

        if ($this->option('list')) {
            foreach ($s3->files() as $f) {
                $this->line(sprintf('%s  %10s  %s',
                    date('Y-m-d H:i', $s3->lastModified($f)), number_format($s3->size($f)), $f));
            }
            return self::SUCCESS;
        }

        $files = collect($local->files(self::LOCAL_DIR))
            ->filter(fn ($p) => str_ends_with($p, '.sql.gz'))
            ->sort()->values();

        $failed = 0;

        // 1. Upload những file chưa có (hoặc khác kích thước) trên S3
        foreach ($files as $path) {
            $name = basename($path);
            $size = $local->size($path);

            if ($s3->exists($name) && $s3->size($name) === $size) {
                continue;
            }

            try {
                $stream = $local->readStream($path);
                $s3->writeStream($name, $stream, ['visibility' => 'private']);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                if ($s3->size($name) !== $size) {
                    throw new \RuntimeException('kích thước trên S3 không khớp');
                }
                $this->info("Đã upload: {$name} (" . number_format($size) . ' bytes)');
            } catch (Throwable $e) {
                $failed++;
                $this->error("Upload lỗi {$name}: {$e->getMessage()}");
            }
        }

        // 2. Dọn local: chỉ xoá bản cũ đã nằm an toàn trên S3
        $keepLocal = (int) $this->option('keep-local');
        $cutLocal = now()->subDays($keepLocal)->getTimestamp();
        foreach ($files as $path) {
            $name = basename($path);
            if ($local->lastModified($path) < $cutLocal
                && $s3->exists($name) && $s3->size($name) === $local->size($path)) {
                $local->delete($path);
                $this->line("Xoá local: {$name}");
            }
        }

        // 3. Dọn S3
        $keepS3 = (int) $this->option('keep-s3');
        if ($keepS3 > 0 && $failed === 0) {
            $cutS3 = now()->subDays($keepS3)->getTimestamp();
            $remote = collect($s3->files())->filter(fn ($p) => str_ends_with($p, '.sql.gz'));
            // luôn giữ lại ít nhất bản mới nhất
            $newest = $remote->sortByDesc(fn ($p) => $s3->lastModified($p))->first();
            foreach ($remote as $name) {
                if ($name !== $newest && $s3->lastModified($name) < $cutS3) {
                    $s3->delete($name);
                    $this->line("Xoá S3: {$name}");
                }
            }
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
