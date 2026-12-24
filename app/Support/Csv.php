<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<list<mixed>>  $rows
     */
    public static function download(string $name, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Lets Excel read Bangla.
            fputcsv($out, $headings, escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safe(...), $row), escape: '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** Customer text starting with = + - or @ would run as a formula in Excel. */
    public static function safe(mixed $value): string
    {
        $text = (string) $value;

        return ! is_int($value) && preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }
}
