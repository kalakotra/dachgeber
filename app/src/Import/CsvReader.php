<?php

declare(strict_types=1);

namespace App\Import;

use LogicException;

/** Reads exports from Excel, FileMaker & Co.: UTF-8 or Windows-1252, separated by semicolon, comma or tab. */
final class CsvReader
{
    /** @return array{0:list<string>,1:list<array<int,string>>} header and rows; row numbers start at line 2 */
    public static function read(string $content): array
    {
        $content = str_starts_with($content, "\xEF\xBB\xBF") ? substr($content, 3) : $content;
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $firstLine = strtok($content, "\r\n");
        if ($firstLine === false || trim($firstLine) === '') {
            throw new LogicException('Die Datei ist leer.');
        }
        $counts = [];
        foreach ([';', "\t", ','] as $separator) {
            $counts[$separator] = substr_count($firstLine, $separator);
        }
        arsort($counts);
        $separator = (string) array_key_first($counts);
        if ($counts[$separator] === 0) {
            throw new LogicException('Die erste Zeile muss die Spaltennamen enthalten, getrennt durch Semikolon, Komma oder Tabulator.');
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, str_replace(["\r\n", "\r"], "\n", $content));
        rewind($stream);
        $header = array_map(static fn (?string $h): string => trim((string) $h), fgetcsv($stream, null, $separator, '"', '') ?: []);
        $rows = [];
        while (($row = fgetcsv($stream, null, $separator, '"', '')) !== false) {
            $rows[] = array_map(static fn (?string $v): string => trim((string) $v), $row);
        }
        fclose($stream);

        return [$header, $rows];
    }
}
