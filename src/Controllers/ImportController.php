<?php

declare(strict_types=1);

namespace Siftly\Controllers;

use Siftly\Core\HttpException;
use Siftly\Repositories\AccountRepository;
use Siftly\Repositories\AuditRepository;
use Siftly\Services\ImportService;

/**
 * Import mail from files: a CSV export or a single .eml message.
 * This path always works: no PHP extension, no network, no credentials.
 */
final class ImportController extends Controller
{
    public const ACTIONS = ['index' => 'GET', 'csv' => 'POST', 'eml' => 'POST'];

    public function index(): void
    {
        $this->render('import/index', ['title' => 'Import mail', 'maxMb' => round(config('uploads.max_bytes') / 1048576, 1)]);
    }

    public function csv(): void
    {
        $this->handle(function (ImportService $service): array {
            $path = ImportService::validateUpload($_FILES['file'] ?? [], ['csv', 'txt'], (int) config('uploads.max_bytes'));
            $parsed = $service->parseCsv($path);
            if ($parsed['messages'] === []) {
                throw new HttpException(422, 'We found no usable rows. Each row needs a valid from_email and a subject.');
            }
            $result = $service->ingest($this->userId(), $this->accountId(), $parsed['messages']);
            $result['invalid'] = $parsed['invalid'];
            return $result;
        }, 'CSV');
    }

    public function eml(): void
    {
        $this->handle(function (ImportService $service): array {
            $path = ImportService::validateUpload($_FILES['file'] ?? [], ['eml'], (int) config('uploads.max_bytes'));
            return $service->ingest($this->userId(), $this->accountId(), [$service->parseEml($path)]);
        }, '.eml');
    }

    /** Runs an import; friendly validation problems go back to the form as a message. */
    private function handle(callable $import, string $kind): void
    {
        try {
            $r = $import(new ImportService());
        } catch (HttpException $e) {
            if ($e->status() !== 422) {
                throw $e;
            }
            flash('error', $e->getMessage());
            redirect(url('import'));
        }

        $parts = [plural($r['added'], 'new email')];
        if ($r['skipped']) {
            $parts[] = plural($r['skipped'], 'duplicate') . ' skipped';
        }
        if ($r['invalid']) {
            $parts[] = plural($r['invalid'], 'bad row') . ' ignored';
        }
        if ($r['deals']) {
            $parts[] = plural($r['deals'], 'deal') . ' found';
        }
        (new AuditRepository())->log($this->userId(), 'import.' . ltrim(strtolower($kind), '.'), "Imported {$r['added']} emails from a $kind file.");
        flash($r['added'] > 0 ? 'success' : 'info', "$kind import: " . implode(', ', $parts) . '.');
        redirect($r['added'] > 0 ? url('inbox') : url('import'));
    }

    private function accountId(): int
    {
        return (new AccountRepository())->ensure($this->userId(), 'import', 'Imported files');
    }
}
