<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Filesystem\FilesystemAdapter;
use LaravelExamples\PrivateFileDownloads\PrivateReportFiles;
use League\Flysystem\Filesystem as Flysystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PrivateReportFilesTest extends TestCase
{
    private const REPORT_ID = '0d0fbec9-6511-4aeb-b2c4-fc8ac675f5e0';

    private string $directory;
    private PrivateReportFiles $files;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/laravel-report-'.bin2hex(random_bytes(12));
        $driver = new LocalFilesystemAdapter($this->directory);
        $disk = new FilesystemAdapter(new Flysystem($driver), $driver, ['root' => $this->directory]);
        $disk->put('reports/7/'.self::REPORT_ID.'.pdf', '%PDF-1.7 example');
        $this->files = new PrivateReportFiles($disk);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->directory);
    }

    public function test_it_streams_the_owners_file_as_an_attachment(): void
    {
        $response = $this->files->download(7, strtoupper(self::REPORT_ID));

        self::assertSame('application/pdf', $response->headers->get('Content-Type'));
        self::assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
        ob_start();
        try {
            $response->sendContent();
            self::assertSame('%PDF-1.7 example', ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    public function test_it_returns_not_found_for_another_owners_file(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->files->download(8, self::REPORT_ID);
    }

    public function test_it_returns_not_found_for_a_malformed_report_id(): void
    {
        $this->expectException(NotFoundHttpException::class);
        $this->files->download(7, 'invalid-id');
    }
}
