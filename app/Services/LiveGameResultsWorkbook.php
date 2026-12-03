<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\LiveGame;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;
use XMLWriter;
use ZipArchive;

class LiveGameResultsWorkbook
{
    private const NAMESPACE = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const MAX_COLUMNS = 16384;

    private const MAX_ROWS = 1048576;

    private const FIRST_STUDENT_ROW = 8;

    private const LABEL_STYLE = 1;

    private const METADATA_STYLE = 2;

    private const GROUP_STYLE = 3;

    private const COLUMN_STYLE = 4;

    private const ROSTER_STYLE = 5;

    private const SCORE_STYLE = 6;

    /** @param Collection<int, LiveGame> $games */
    public function create(CourseClass $courseClass, Collection $games, bool $includeCurrentRoster): string
    {
        abort_unless(class_exists(ZipArchive::class) && class_exists(XMLWriter::class), 503, 'Server belum mendukung ekspor XLSX.');

        $lastColumn = 2 + $games->count() * 2;

        if ($lastColumn > self::MAX_COLUMNS) {
            throw ValidationException::withMessages(['export' => 'Pilih rentang tanggal yang lebih pendek untuk mengurangi jumlah kolom.']);
        }

        $games->load('participants:id,live_game_id,student_id,nim,student_name,pure_score,speed_score');
        $roster = $this->roster($courseClass, $games, $includeCurrentRoster);

        if (count($roster) + self::FIRST_STUDENT_ROW - 1 > self::MAX_ROWS) {
            throw ValidationException::withMessages(['export' => 'Jumlah mahasiswa melebihi batas satu lembar Excel.']);
        }

        $workbook = $this->temporaryFile();
        $worksheet = null;

        try {
            $worksheet = $this->temporaryFile();
            $this->writeWorksheet($worksheet, $courseClass, $games, $roster, $lastColumn);
            $this->package($workbook, $worksheet);
            clearstatcache(true, $workbook);

            return $workbook;
        } catch (Throwable $exception) {
            unlink($workbook);

            throw $exception;
        } finally {
            if ($worksheet !== null) {
                unlink($worksheet);
            }
        }
    }

    /**
     * @param  Collection<int, LiveGame>  $games
     * @return array<int, array{nim: string, name: string}>
     */
    private function roster(CourseClass $courseClass, Collection $games, bool $includeCurrentRoster): array
    {
        $roster = [];

        if ($includeCurrentRoster) {
            foreach ($courseClass->students()->get(['students.id', 'students.nim', 'students.name']) as $student) {
                $roster[$student->id] = $student->only(['nim', 'name']);
            }
        }

        foreach ($games->reverse() as $game) {
            foreach ($game->eligible_students as $student) {
                $roster[$student['id']] ??= ['nim' => $student['nim'], 'name' => $student['name']];
            }

            foreach ($game->participants as $participant) {
                $roster[$participant->student_id] ??= ['nim' => $participant->nim, 'name' => $participant->student_name];
            }
        }

        uasort($roster, fn (array $first, array $second): int => strcmp($first['nim'], $second['nim']) ?: strcmp($first['name'], $second['name']));

        return $roster;
    }

    /**
     * @param  Collection<int, LiveGame>  $games
     * @param  array<int, array{nim: string, name: string}>  $roster
     */
    private function writeWorksheet(string $path, CourseClass $courseClass, Collection $games, array $roster, int $lastColumn): void
    {
        $xml = new XMLWriter;

        if (! $xml->openUri($path)) {
            throw new RuntimeException('Unable to create the XLSX worksheet.');
        }

        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElementNs(null, 'worksheet', self::NAMESPACE);
        $xml->startElement('sheetViews');
        $xml->startElement('sheetView');
        $xml->writeAttribute('workbookViewId', '0');
        $xml->startElement('pane');
        $xml->writeAttribute('xSplit', '2');
        $xml->writeAttribute('ySplit', '7');
        $xml->writeAttribute('topLeftCell', 'C8');
        $xml->writeAttribute('activePane', 'bottomRight');
        $xml->writeAttribute('state', 'frozen');
        $xml->endElement();
        $xml->endElement();
        $xml->endElement();

        $xml->startElement('cols');

        foreach ([[1, 1, 34], [2, 2, 38], [3, max(3, $lastColumn), 18]] as [$first, $last, $width]) {
            $xml->startElement('col');
            $xml->writeAttribute('min', (string) $first);
            $xml->writeAttribute('max', (string) $last);
            $xml->writeAttribute('width', (string) $width);
            $xml->writeAttribute('customWidth', '1');
            $xml->endElement();
        }

        $xml->endElement();
        $xml->startElement('sheetData');

        $metadata = [
            'Kelas ID' => $courseClass->class_code,
            'Nama MK' => $courseClass->course_name,
            'Kelas' => $courseClass->section,
            'Dosen Pengampu' => $courseClass->lecturer_name,
        ];
        $merges = [];
        $row = 0;
        $metadataWidth = min(100, 36 + max(0, $lastColumn - 2) * 16);

        foreach ($metadata as $label => $value) {
            $row++;
            $height = max(20, 16 * (int) ceil(mb_strwidth($value ?? '') / $metadataWidth));
            $this->startRow($xml, $row, $height);
            $this->cell($xml, 'A'.$row, $label, self::LABEL_STYLE);
            $this->cell($xml, 'B'.$row, $value, self::METADATA_STYLE);
            $xml->endElement();

            if ($lastColumn > 2) {
                $merges[] = 'B'.$row.':'.$this->column($lastColumn).$row;
            }
        }

        if ($games->isNotEmpty()) {
            $titleWidth = $games->max(fn (LiveGame $game): int => mb_strwidth($game->quiz_title));
            $this->startRow($xml, 6, max(34, 16 * (1 + (int) ceil($titleWidth / 33))));
            $column = 3;

            foreach ($games as $game) {
                $start = $this->column($column++);
                $end = $this->column($column++);
                $label = $game->quiz_title."\n".$game->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i').' WITA · #'.$game->id;
                $this->cell($xml, $start.'6', $label, self::GROUP_STYLE);
                $this->cell($xml, $end.'6', null, self::GROUP_STYLE);
                $merges[] = $start.'6:'.$end.'6';
            }

            $xml->endElement();
        }

        $this->startRow($xml, 7, 22);
        $this->cell($xml, 'A7', 'NIM', self::COLUMN_STYLE);
        $this->cell($xml, 'B7', 'Nama', self::COLUMN_STYLE);
        $columns = [];
        $column = 3;

        foreach ($games as $game) {
            $pureColumn = $this->column($column++);
            $speedColumn = $this->column($column++);
            $this->cell($xml, $pureColumn.'7', 'Skor Murni', self::COLUMN_STYLE);
            $this->cell($xml, $speedColumn.'7', 'Skor Kecepatan', self::COLUMN_STYLE);
            $columns[] = [
                'pure' => $pureColumn,
                'speed' => $speedColumn,
                'questions' => $game->questionCount(),
                'participants' => $game->participants->keyBy('student_id'),
            ];
        }

        $xml->endElement();
        $row = self::FIRST_STUDENT_ROW;

        foreach ($roster as $studentId => $student) {
            $this->startRow($xml, $row, max(19, 15 * (int) ceil(mb_strwidth($student['name']) / 35)));
            $this->cell($xml, 'A'.$row, $student['nim'], self::ROSTER_STYLE);
            $this->cell($xml, 'B'.$row, $student['name'], self::ROSTER_STYLE);

            foreach ($columns as $group) {
                $participant = $group['participants']->get($studentId);
                $pureScore = $participant === null ? null : round(100 * $participant->pure_score / $group['questions'], 1);
                $this->cell($xml, $group['pure'].$row, $pureScore, self::SCORE_STYLE);
                $this->cell($xml, $group['speed'].$row, $participant?->speed_score, self::SCORE_STYLE);
            }

            $xml->endElement();
            $row++;
        }

        $xml->endElement();

        if ($merges !== []) {
            $xml->startElement('mergeCells');

            foreach ($merges as $range) {
                $xml->startElement('mergeCell');
                $xml->writeAttribute('ref', $range);
                $xml->endElement();
            }

            $xml->endElement();
        }

        $xml->endElement();
        $xml->endDocument();
        $xml->flush();
    }

    private function startRow(XMLWriter $xml, int $row, int $height): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $row);
        $xml->writeAttribute('ht', (string) $height);
        $xml->writeAttribute('customHeight', '1');
    }

    private function cell(XMLWriter $xml, string $address, string|int|float|null $value, int $style): void
    {
        $xml->startElement('c');
        $xml->writeAttribute('r', $address);
        $xml->writeAttribute('s', (string) $style);

        if (is_string($value)) {
            $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';
            $xml->writeAttribute('t', 'inlineStr');
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttribute('xml:space', 'preserve');
            $xml->text($text);
            $xml->endElement();
            $xml->endElement();
        } elseif ($value !== null) {
            $xml->writeAttribute('t', 'n');
            $xml->writeElement('v', (string) $value);
        }

        $xml->endElement();
    }

    private function column(int $number): string
    {
        $column = '';

        while ($number > 0) {
            $number--;
            $column = chr(65 + ($number % 26)).$column;
            $number = intdiv($number, 26);
        }

        return $column;
    }

    private function temporaryFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'qruzz-');

        if ($path === false) {
            throw new RuntimeException('Unable to allocate a temporary XLSX file.');
        }

        return $path;
    }

    private function package(string $path, string $worksheet): void
    {
        $archive = new ZipArchive;

        if ($archive->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create the XLSX archive.');
        }

        try {
            foreach ($this->workbookParts() as $name => $content) {
                if (! $archive->addFromString($name, $content)) {
                    throw new RuntimeException('Unable to write an XLSX workbook part.');
                }
            }

            if (! $archive->addFile($worksheet, 'xl/worksheets/sheet1.xml')) {
                throw new RuntimeException('Unable to add the worksheet to the XLSX archive.');
            }
        } finally {
            $closed = $archive->close();
        }

        if (! $closed) {
            throw new RuntimeException('Unable to finalize the XLSX archive.');
        }
    }

    /** @return array<string, string> */
    private function workbookParts(): array
    {
        return [
            '[Content_Types].xml' => <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
                    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
                    <Default Extension="xml" ContentType="application/xml"/>
                    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>
                    <Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>
                    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
                </Types>
                XML,
            '_rels/.rels' => <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
                </Relationships>
                XML,
            'xl/workbook.xml' => <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
                    <bookViews><workbookView/></bookViews>
                    <sheets><sheet name="Hasil QRuzz" sheetId="1" r:id="rId1"/></sheets>
                </workbook>
                XML,
            'xl/_rels/workbook.xml.rels' => <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
                    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
                    <Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
                </Relationships>
                XML,
            'xl/styles.xml' => <<<'XML'
                <?xml version="1.0" encoding="UTF-8"?>
                <styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
                    <fonts count="3">
                        <font><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
                        <font><b/><sz val="11"/><color rgb="FF0F172A"/><name val="Calibri"/></font>
                        <font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
                    </fonts>
                    <fills count="5">
                        <fill><patternFill patternType="none"/></fill>
                        <fill><patternFill patternType="gray125"/></fill>
                        <fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>
                        <fill><patternFill patternType="solid"><fgColor rgb="FF172554"/></patternFill></fill>
                        <fill><patternFill patternType="solid"><fgColor rgb="FF334155"/></patternFill></fill>
                    </fills>
                    <borders count="2">
                        <border><left/><right/><top/><bottom/><diagonal/></border>
                        <border><left style="thin"><color rgb="FFDDE5EF"/></left><right style="thin"><color rgb="FFDDE5EF"/></right><top style="thin"><color rgb="FFDDE5EF"/></top><bottom style="thin"><color rgb="FFDDE5EF"/></bottom><diagonal/></border>
                    </borders>
                    <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
                    <cellXfs count="7">
                        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
                        <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>
                        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
                        <xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
                        <xf numFmtId="0" fontId="2" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
                        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
                        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>
                    </cellXfs>
                    <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
                </styleSheet>
                XML,
        ];
    }
}
