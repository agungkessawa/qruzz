<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Str;
use InvalidArgumentException;
use ZipArchive;

class GradeWorkbookReader
{
    private const MAX_XML_BYTES = 2 * 1024 * 1024;

    private const MAX_ROSTER_ROWS = 500;

    private const SPREADSHEET_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const OFFICE_REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const PACKAGE_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';

    /**
     * @return array{
     *     sheet: string,
     *     class: array{class_code: string, course_name: string, section: string, lecturer_name: ?string},
     *     students: list<array{row: int, nim: string, name: string}>,
     *     issues: list<array{row: int, message: string, blocking: bool}>
     * }
     */
    public function read(string $path): array
    {
        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Berkas tidak dapat dibuka sebagai workbook Excel.');
        }

        try {
            [$sheetName, $sheetPath] = $this->worksheet($archive);
            $worksheet = $this->xml($archive, $sheetPath, 'worksheet');
            $sharedStrings = $this->sharedStrings($archive);
            $formats = $this->numberFormats($archive);
            $rows = [];

            foreach ($worksheet->query('/x:worksheet/x:sheetData/x:row/x:c') as $cell) {
                if (preg_match('/\A([ABC])([1-9][0-9]{0,6})\z/', $cell->getAttribute('r'), $matches) === 1) {
                    $rows[(int) $matches[2]][$matches[1]] = $cell;
                }
            }

            ksort($rows);

            return $this->roster($sheetName, $rows, $sharedStrings, $formats);
        } finally {
            $archive->close();
        }
    }

    /** @return array{string, string} */
    private function worksheet(ZipArchive $archive): array
    {
        $workbook = $this->xml($archive, 'xl/workbook.xml', 'workbook');
        $sheets = $workbook->query('/x:workbook/x:sheets/x:sheet');

        if ($sheets->length !== 1) {
            throw new InvalidArgumentException('Gunakan workbook Template Nilai dengan satu lembar kelas.');
        }

        $sheet = $sheets->item(0);
        $relationshipId = $sheet->getAttributeNS(self::OFFICE_REL_NS, 'id');
        $relationships = $this->xml($archive, 'xl/_rels/workbook.xml.rels', 'Relationships', self::PACKAGE_REL_NS);

        foreach ($relationships->query('/x:Relationships/x:Relationship') as $relationship) {
            if ($relationship->getAttribute('Id') !== $relationshipId
                || $relationship->getAttribute('Type') !== self::OFFICE_REL_NS.'/worksheet'
                || $relationship->getAttribute('TargetMode') === 'External') {
                continue;
            }

            $target = $relationship->getAttribute('Target');

            if (preg_match('#\A(?:/xl/)?(worksheets/[a-zA-Z0-9._-]+\.xml)\z#', $target, $matches) === 1) {
                return [$sheet->getAttribute('name'), 'xl/'.$matches[1]];
            }
        }

        throw new InvalidArgumentException('Lembar kelas di dalam workbook tidak dapat dibaca.');
    }

    /** @return list<string> */
    private function sharedStrings(ZipArchive $archive): array
    {
        if ($archive->locateName('xl/sharedStrings.xml') === false) {
            return [];
        }

        $xml = $this->xml($archive, 'xl/sharedStrings.xml', 'sst');
        $strings = [];

        foreach ($xml->query('/x:sst/x:si') as $item) {
            $strings[] = $this->richText($item);
        }

        return $strings;
    }

    /** @return list<?string> */
    private function numberFormats(ZipArchive $archive): array
    {
        if ($archive->locateName('xl/styles.xml') === false) {
            return ['General'];
        }

        $xml = $this->xml($archive, 'xl/styles.xml', 'styleSheet');
        $codes = [0 => 'General', 1 => '0', 49 => '@'];
        $formats = [];

        foreach ($xml->query('/x:styleSheet/x:numFmts/x:numFmt') as $format) {
            $codes[$format->getAttribute('numFmtId')] = $format->getAttribute('formatCode');
        }

        foreach ($xml->query('/x:styleSheet/x:cellXfs/x:xf') as $style) {
            $formats[] = $codes[$style->getAttribute('numFmtId') ?: 0] ?? null;
        }

        return $formats ?: ['General'];
    }

    private function xml(ZipArchive $archive, string $path, string $root, string $namespace = self::SPREADSHEET_NS): DOMXPath
    {
        $part = $archive->statName($path);

        if ($part === false || $part['size'] > self::MAX_XML_BYTES) {
            throw new InvalidArgumentException('Struktur workbook tidak didukung atau terlalu besar.');
        }

        $content = $archive->getFromName($path, self::MAX_XML_BYTES + 1);
        $document = new DOMDocument;
        $flags = LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING;

        if (defined('LIBXML_NO_XXE')) {
            $flags |= LIBXML_NO_XXE;
        }

        if ($content === false || $content === '' || strlen($content) > self::MAX_XML_BYTES
            || ! $document->loadXML($content, $flags)
            || $document->doctype !== null
            || $document->documentElement?->localName !== $root
            || $document->documentElement->namespaceURI !== $namespace) {
            throw new InvalidArgumentException('Struktur XML workbook tidak valid.');
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', $namespace);

        return $xpath;
    }

    /**
     * @param  array<int, array<string, DOMElement>>  $rows
     * @param  list<string>  $sharedStrings
     * @param  list<?string>  $formats
     */
    private function roster(string $sheetName, array $rows, array $sharedStrings, array $formats): array
    {
        $class = $this->classDetails($rows, $sharedStrings);
        $headerFound = false;
        $rosterRows = 0;
        $students = [];
        $issues = [];

        foreach ($rows as $number => $row) {
            $nimCell = $row['B'] ?? null;
            $nameCell = $row['C'] ?? null;
            $nim = $this->value($nimCell, $sharedStrings);
            $rawName = $this->value($nameCell, $sharedStrings);
            $name = Str::squish($rawName ?? '');

            if (! $headerFound) {
                $headerFound = $number > 4 && strcasecmp($nim ?? '', 'NIM') === 0 && strcasecmp($name, 'Nama') === 0;

                continue;
            }

            if ($nim === '' && $name === '' && $rawName !== null) {
                continue;
            }

            if (++$rosterRows > self::MAX_ROSTER_ROWS) {
                throw new InvalidArgumentException('Satu workbook dapat memuat maksimal 500 baris mahasiswa.');
            }

            $nim = $this->nim($nimCell, $nim, $formats);

            if ($nim === null || $name === '' || Str::length($name) > 255
                || ! in_array($nameCell?->getAttribute('t'), ['s', 'inlineStr', 'str'], true)) {
                $issues[] = ['row' => $number, 'message' => 'Isi NIM dengan digit yang utuh dan Nama dengan teks hingga 255 karakter. Simpan NIM sebagai teks jika format angka tidak terbaca.', 'blocking' => true];

                continue;
            }

            if (isset($students[$nim])) {
                $sameName = Str::lower($students[$nim]['name']) === Str::lower($name);
                $firstRow = $students[$nim]['row'];
                $issues[] = [
                    'row' => $number,
                    'message' => $sameName ? "Duplikat baris {$firstRow}. Baris ini dilewati." : "NIM sama dengan baris {$firstRow}, tetapi namanya berbeda.",
                    'blocking' => ! $sameName,
                ];

                continue;
            }

            $students[$nim] = ['row' => $number, 'nim' => $nim, 'name' => $name];
        }

        if (! $headerFound || ($students === [] && $issues === [])) {
            throw new InvalidArgumentException('Kolom NIM dan Nama atau daftar mahasiswa tidak ditemukan.');
        }

        return ['sheet' => $sheetName, 'class' => $class, 'students' => array_values($students), 'issues' => $issues];
    }

    /**
     * @param  array<int, array<string, DOMElement>>  $rows
     * @param  list<string>  $sharedStrings
     * @return array{class_code: string, course_name: string, section: string, lecturer_name: ?string}
     */
    private function classDetails(array $rows, array $sharedStrings): array
    {
        $details = [];

        foreach ([
            1 => ['Kelas ID', 'class_code', 100],
            2 => ['Nama MK', 'course_name', 255],
            3 => ['Kelas', 'section', 30],
            4 => ['Dosen Pengampu', 'lecturer_name', 255],
        ] as $number => [$label, $field, $max]) {
            $actualLabel = rtrim($this->value($rows[$number]['A'] ?? null, $sharedStrings) ?? '', ' :');
            $rawValue = $this->value($rows[$number]['C'] ?? null, $sharedStrings);
            $value = trim(ltrim($rawValue ?? '', ' :'));

            if ($number === 4 && $actualLabel === '') {
                $details[$field] = null;

                continue;
            }

            if (strcasecmp($actualLabel, $label) !== 0 || $rawValue === null
                || ($number < 4 && $value === '') || Str::length($value) > $max) {
                throw new InvalidArgumentException("Periksa header {$label} pada baris {$number}.");
            }

            $details[$field] = $value === '' ? null : $value;
        }

        $details['class_code'] = Str::upper($details['class_code']);

        if (Str::length($details['class_code']) > 100) {
            throw new InvalidArgumentException('Kelas ID maksimal 100 karakter.');
        }

        return $details;
    }

    /** @param list<?string> $formats */
    private function nim(?DOMElement $cell, ?string $value, array $formats): ?string
    {
        if ($value === null || preg_match('/\A[0-9]{1,32}\z/', $value) !== 1) {
            return null;
        }

        if (! in_array($cell->getAttribute('t'), ['', 'n'], true)) {
            return $value;
        }

        $style = $cell->getAttribute('s');
        $format = $formats[$style === '' ? 0 : $style] ?? null;

        if (strlen(ltrim($value, '0')) > 15 || $format === null) {
            return null;
        }

        if (preg_match('/\A0{1,32}\z/', $format) === 1) {
            return str_pad($value, strlen($format), '0', STR_PAD_LEFT);
        }

        return in_array($format, ['General', '@'], true) ? $value : null;
    }

    /** @param list<string> $sharedStrings */
    private function value(?DOMElement $cell, array $sharedStrings): ?string
    {
        if ($cell === null) {
            return '';
        }

        if ($cell->getElementsByTagNameNS(self::SPREADSHEET_NS, 'f')->length > 0) {
            return null;
        }

        $type = $cell->getAttribute('t');
        $value = $cell->getElementsByTagNameNS(self::SPREADSHEET_NS, 'v')->item(0)?->textContent ?? '';

        return match ($type) {
            's' => isset($sharedStrings[$value]) ? trim($sharedStrings[$value]) : null,
            'inlineStr' => trim($this->richText($cell)),
            '', 'n', 'str' => trim($value),
            default => null,
        };
    }

    private function richText(DOMElement $container): string
    {
        $text = '';

        foreach ($container->getElementsByTagNameNS(self::SPREADSHEET_NS, 't') as $run) {
            if (in_array($run->parentNode?->localName, ['si', 'is', 'r'], true)) {
                $text .= $run->textContent;
            }
        }

        return $text;
    }
}
