<?php

declare(strict_types=1);

namespace LaravelExamples\PrivateFileDownloads;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class PrivateReportFiles
{
    public function __construct(private readonly FilesystemAdapter $disk)
    {
    }

    public function download(int $ownerId, string $reportId): StreamedResponse
    {
        if ($ownerId < 1 || ! Str::isUuid($reportId)) {
            throw new NotFoundHttpException();
        }

        $reportId = strtolower($reportId);
        $path = "reports/{$ownerId}/{$reportId}.pdf";

        if (! $this->disk->fileExists($path)) {
            throw new NotFoundHttpException();
        }

        return $this->disk->download($path, "report-{$reportId}.pdf", [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
