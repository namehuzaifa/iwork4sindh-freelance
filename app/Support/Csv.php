<?php

namespace App\Support;

use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** A list to open in Excel. */
class Csv
{
    /**
     * @param  array<int, string>  $columns
     * @param  Closure(Closure): void  $rows  calls the function it gets with each row
     */
    public static function download(string $name, array $columns, Closure $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($columns, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read Urdu and Sindhi names correctly
            fputcsv($out, $columns, escape: '');
            $rows(fn (array $row) => fputcsv($out, array_map(self::cell(...), $row), escape: ''));
            fclose($out);
        }, $name.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A name such as "=HYPERLINK(...)" would run as a formula in Excel; the quote stops that. Phone numbers and amounts are left alone. */
    private static function cell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) && ! preg_match('/^[+-]?\d+(\.\d+)?$/', $value) ? "'{$value}" : $value;
    }
}
