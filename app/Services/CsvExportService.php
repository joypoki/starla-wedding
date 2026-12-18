<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportService
{
    /**
     * Sanitize cell values to neutralize CSV / Excel formula injection (=, +, -, @, tab, CR).
     */
    public function sanitizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = str_replace("\0", '', (string) $value);
        $trimmed = ltrim($str, ' ');

        if ($trimmed !== '' && preg_match('/^[=+\-@\t\r]/', $trimmed) === 1) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Stream a UTF-8 CSV download directly without creating public temporary files,
     * and record the export action in audit_logs.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function stream(
        string $filename,
        array $headers,
        iterable $rows,
        User $actor,
        string $reportKey,
        string $filterSummary = '',
        ?string $ipAddress = null
    ): StreamedResponse {
        AuditLog::create([
            'user_id'     => $actor->id,
            'action'      => 'export_report',
            'module'      => 'reports',
            'description' => "Exported {$reportKey} CSV ({$filename})" . ($filterSummary !== '' ? " | Filters: {$filterSummary}" : ''),
            'ip_address'  => $ipAddress,
        ]);

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean spreadsheet encoding.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, array_map(fn ($h) => $this->sanitizeCell($h), $headers));

            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($cell) => $this->sanitizeCell($cell), $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
            'Pragma'              => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
