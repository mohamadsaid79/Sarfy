<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Scopes\UserScope;
use App\Models\User;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CsvExportService
{
    public const UTF8_BOM = "\xEF\xBB\xBF";

    public function streamMonthlyCsv(User $user, Carbon $fromUtc, Carbon $toUtc, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($user, $fromUtc, $toUtc) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, self::UTF8_BOM);
            $this->writeCsvRows($handle, $user, $fromUtc, $toUtc);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function generateCsvString(User $user, Carbon $fromUtc, Carbon $toUtc): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, self::UTF8_BOM);
        $this->writeCsvRows($handle, $user, $fromUtc, $toUtc);
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv ?: '';
    }

    protected function writeCsvRows($handle, User $user, Carbon $fromUtc, Carbon $toUtc): void
    {
        fputcsv($handle, [
            'التاريخ',
            'التصنيف',
            'الوصف',
            'المبلغ',
            'العملة',
            'سعر الصرف للعملة الأساسية',
            'القيمة بالدولار (USD)',
            'القيمة بالعملة الأساسية (' . $user->base_currency . ')',
            'المحفظة',
            'المصدر',
        ]);

        $timezone = $user->timezone ?: 'UTC';

        Expense::withoutGlobalScope(UserScope::class)
            ->with(['category', 'wallet'])
            ->where('user_id', $user->id)
            ->whereBetween('spent_at', [$fromUtc, $toUtc])
            ->orderBy('spent_at')
            ->chunk(200, function ($expenses) use ($handle, $timezone) {
                foreach ($expenses as $expense) {
                    fputcsv($handle, [
                        $expense->spent_at->copy()->timezone($timezone)->format('Y-m-d H:i'),
                        $expense->category?->name ?? 'بدون تصنيف',
                        $expense->description ?? '',
                        number_format((float) $expense->amount, 2, '.', ''),
                        $expense->currency,
                        number_format((float) $expense->exchange_rate_to_base, 6, '.', ''),
                        number_format((float) $expense->amount_usd, 4, '.', ''),
                        number_format((float) $expense->amount_base, 2, '.', ''),
                        $expense->wallet?->name ?? '-',
                        $expense->source,
                    ]);
                }
            });
    }
}
