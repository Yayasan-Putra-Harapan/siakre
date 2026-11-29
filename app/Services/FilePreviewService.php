<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class FilePreviewService
{
    /**
     * Serve an inline browser preview or extract structured JSON content when requested by the in-app modal.
     */
    public function buildResponse(Request $request, string $absolutePath, string $fileName, ?string $extension = null): BinaryFileResponse|JsonResponse
    {
        $resolvedExtension = strtolower($extension ?: pathinfo($fileName, PATHINFO_EXTENSION));

        if ($request->boolean('pdf_text') && $resolvedExtension === 'pdf') {
            $text = app(BanPdmDocumentParserService::class)->extractText($absolutePath, 'pdf');

            return response()->json([
                'mode' => 'pdf_text',
                'file_name' => $fileName,
                'extension' => 'pdf',
                'text' => $text,
                'has_text' => trim($text) !== '',
            ]);
        }

        if ($request->boolean('structured')) {
            return response()->json(
                $this->extractStructuredPreview($absolutePath, $fileName, $resolvedExtension)
            );
        }

        $safeName = str_replace(['"', "\r", "\n"], ['', '', ''], basename($fileName));

        if ($request->boolean('download')) {
            return response()->download($absolutePath, $safeName);
        }

        $headers = [
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Frame-Options' => 'SAMEORIGIN',
        ];

        $inlineMime = match ($resolvedExtension) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'bmp' => 'image/bmp',
            'svg' => 'image/svg+xml',
            default => null,
        };

        if ($inlineMime !== null) {
            $headers['Content-Type'] = $inlineMime;
        }

        return response()->file($absolutePath, $headers);
    }

    /**
     * Extract previewable structured content for office documents and plain text formats.
     *
     * @return array<string, mixed>
     */
    public function extractStructuredPreview(string $absolutePath, string $fileName, string $extension): array
    {
        $ext = strtolower($extension);

        return match ($ext) {
            'pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg' => [
                'mode' => 'native',
                'file_name' => $fileName,
                'extension' => $ext,
                'message' => null,
            ],
            'txt', 'md', 'log', 'json' => $this->extractPlainText($absolutePath, $fileName, $ext),
            'csv' => $this->extractCsvTable($absolutePath, $fileName, $ext),
            'docx' => $this->extractDocx($absolutePath, $fileName),
            'xlsx' => $this->extractXlsx($absolutePath, $fileName),
            'pptx' => $this->extractPptx($absolutePath, $fileName),
            default => [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => $ext,
                'message' => 'Pratinjau isi otomatis belum tersedia untuk format .'.strtoupper($ext).'. Silakan gunakan tombol Unduh Berkas untuk membuka file ini.',
            ],
        };
    }

    /**
     * Read plain UTF-8 text preview capped cleanly to protect memory.
     *
     * @return array<string, mixed>
     */
    private function extractPlainText(string $absolutePath, string $fileName, string $ext): array
    {
        $maxBytes = 204800;
        $fileSize = (int) (@filesize($absolutePath) ?: 0);
        $raw = (string) @file_get_contents($absolutePath, false, null, 0, $maxBytes);
        $text = $this->normalizeUtf8($raw);

        return [
            'mode' => 'text',
            'file_name' => $fileName,
            'extension' => $ext,
            'text' => $text,
            'truncated' => $fileSize > $maxBytes,
        ];
    }

    /**
     * Parse CSV rows cleanly with automatic comma/semicolon delimiter detection.
     *
     * @return array<string, mixed>
     */
    private function extractCsvTable(string $absolutePath, string $fileName, string $ext): array
    {
        $handle = @fopen($absolutePath, 'r');
        if ($handle === false) {
            return [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => $ext,
                'message' => 'Gagal membaca berkas CSV dari penyimpanan.',
            ];
        }

        $firstLine = (string) fgets($handle);
        rewind($handle);
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        $truncated = false;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($rows) >= 200) {
                $truncated = true;
                break;
            }
            $rows[] = array_map(fn (?string $cell): string => $this->normalizeUtf8((string) $cell), array_slice($row, 0, 25));
        }
        fclose($handle);

        return [
            'mode' => 'table',
            'file_name' => $fileName,
            'extension' => $ext,
            'sheets' => [
                [
                    'name' => 'Data CSV',
                    'rows' => $rows,
                ],
            ],
            'truncated' => $truncated,
        ];
    }

    /**
     * Extract ordered paragraphs and tables from a DOCX archive.
     *
     * @return array<string, mixed>
     */
    private function extractDocx(string $absolutePath, string $fileName): array
    {
        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => 'docx',
                'message' => 'Berkas DOCX tidak dapat dibuka untuk pratinjau.',
            ];
        }

        $xml = $zip->getFromName('word/document.xml');
        $zip->close();

        if (! is_string($xml) || trim($xml) === '') {
            return [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => 'docx',
                'message' => 'Isi dokumen DOCX tidak terbaca atau kosong.',
            ];
        }

        $dom = new DOMDocument;
        $prevErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        if (! $loaded) {
            return [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => 'docx',
                'message' => 'Struktur XML dokumen DOCX tidak valid.',
            ];
        }

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return [
                'mode' => 'document',
                'file_name' => $fileName,
                'extension' => 'docx',
                'blocks' => [],
                'truncated' => false,
            ];
        }

        $blocks = [];
        $truncated = false;
        foreach ($body->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            if (count($blocks) >= 350) {
                $truncated = true;
                break;
            }

            $localName = $child->localName;
            if ($localName === 'p') {
                $text = $this->extractWordParagraphText($child);
                if ($text !== '') {
                    $blocks[] = [
                        'type' => 'paragraph',
                        'text' => $text,
                    ];
                }
            } elseif ($localName === 'tbl') {
                $tableRows = $this->extractWordTableRows($child);
                if (! empty($tableRows)) {
                    $blocks[] = [
                        'type' => 'table',
                        'rows' => $tableRows,
                    ];
                }
            }
        }

        return [
            'mode' => 'document',
            'file_name' => $fileName,
            'extension' => 'docx',
            'blocks' => $blocks,
            'truncated' => $truncated,
        ];
    }

    /**
     * Extract text runs inside a Word XML paragraph element.
     */
    private function extractWordParagraphText(DOMElement $paragraph): string
    {
        $parts = [];
        foreach ($paragraph->getElementsByTagName('t') as $textNode) {
            $parts[] = $textNode->textContent;
        }

        return trim(preg_replace('/\s+/u', ' ', implode('', $parts)) ?? '');
    }

    /**
     * Extract table grid rows from a Word XML table element.
     *
     * @return list<list<string>>
     */
    private function extractWordTableRows(DOMElement $table): array
    {
        $rows = [];
        foreach ($table->childNodes as $tr) {
            if (! $tr instanceof DOMElement || $tr->localName !== 'tr') {
                continue;
            }
            if (count($rows) >= 80) {
                break;
            }

            $cells = [];
            foreach ($tr->childNodes as $tc) {
                if (! $tc instanceof DOMElement || $tc->localName !== 'tc') {
                    continue;
                }
                if (count($cells) >= 15) {
                    break;
                }

                $cellParagraphs = [];
                foreach ($tc->getElementsByTagName('p') as $p) {
                    $pText = $this->extractWordParagraphText($p);
                    if ($pText !== '') {
                        $cellParagraphs[] = $pText;
                    }
                }
                $cells[] = implode("\n", $cellParagraphs);
            }

            if (! empty($cells)) {
                $rows[] = $cells;
            }
        }

        return $rows;
    }

    /**
     * Extract worksheet tables from an XLSX workbook archive.
     *
     * @return array<string, mixed>
     */
    private function extractXlsx(string $absolutePath, string $fileName): array
    {
        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => 'xlsx',
                'message' => 'Berkas XLSX tidak dapat dibuka untuk pratinjau.',
            ];
        }

        $sharedStrings = $this->parseXlsxSharedStrings($zip->getFromName('xl/sharedStrings.xml'));
        $sheetNames = $this->parseXlsxSheetNames($zip->getFromName('xl/workbook.xml'));

        $sheetEntries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = (string) $zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet(\d+)\.xml$#i', $entryName, $m)) {
                $sheetEntries[(int) $m[1]] = $entryName;
            }
        }
        ksort($sheetEntries);

        $sheets = [];
        $truncated = false;
        foreach (array_slice($sheetEntries, 0, 8, true) as $sheetNum => $entryPath) {
            $xml = $zip->getFromName($entryPath);
            if (! is_string($xml)) {
                continue;
            }

            $parsedSheet = $this->parseXlsxWorksheet($xml, $sharedStrings);
            if ($parsedSheet['truncated']) {
                $truncated = true;
            }

            $sheets[] = [
                'name' => $sheetNames[$sheetNum - 1] ?? 'Sheet '.$sheetNum,
                'rows' => $parsedSheet['rows'],
            ];
        }

        if (count($sheetEntries) > 8) {
            $truncated = true;
        }

        $zip->close();

        return [
            'mode' => 'table',
            'file_name' => $fileName,
            'extension' => 'xlsx',
            'sheets' => $sheets,
            'truncated' => $truncated,
        ];
    }

    /**
     * @return list<string>
     */
    private function parseXlsxSharedStrings(string|false $xml): array
    {
        if (! is_string($xml) || $xml === '') {
            return [];
        }

        $prev = libxml_use_internal_errors(true);
        $sxml = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($sxml === false) {
            return [];
        }

        $strings = [];
        foreach ($sxml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $parts = [];
                foreach ($si->r as $run) {
                    $parts[] = (string) $run->t;
                }
                $strings[] = implode('', $parts);
            }
        }

        return $strings;
    }

    /**
     * @return list<string>
     */
    private function parseXlsxSheetNames(string|false $xml): array
    {
        if (! is_string($xml) || $xml === '') {
            return [];
        }

        $prev = libxml_use_internal_errors(true);
        $sxml = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($sxml === false || ! isset($sxml->sheets->sheet)) {
            return [];
        }

        $names = [];
        foreach ($sxml->sheets->sheet as $sheet) {
            $names[] = (string) ($sheet['name'] ?? '');
        }

        return $names;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return array{rows: list<list<string>>, truncated: bool}
     */
    private function parseXlsxWorksheet(string $xml, array $sharedStrings): array
    {
        $prev = libxml_use_internal_errors(true);
        $sxml = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        if ($sxml === false || ! isset($sxml->sheetData->row)) {
            return ['rows' => [], 'truncated' => false];
        }

        $rows = [];
        $maxCols = 0;
        $truncated = false;

        foreach ($sxml->sheetData->row as $rowEl) {
            if (count($rows) >= 150) {
                $truncated = true;
                break;
            }

            $rowCells = [];
            foreach ($rowEl->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIndex = $this->xlsxColumnRefToIndex($ref);
                if ($colIndex === null) {
                    $colIndex = count($rowCells);
                }
                if ($colIndex >= 20) {
                    $truncated = true;

                    continue;
                }

                $type = (string) ($cell['t'] ?? '');
                $value = '';
                if ($type === 's') {
                    $idx = (int) ((string) ($cell->v ?? 0));
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($cell->is->t ?? '');
                } else {
                    $value = (string) ($cell->v ?? '');
                }

                $rowCells[$colIndex] = $value;
                $maxCols = max($maxCols, $colIndex + 1);
            }

            if (! empty($rowCells)) {
                $normalizedRow = [];
                for ($c = 0; $c < $maxCols; $c++) {
                    $normalizedRow[] = $rowCells[$c] ?? '';
                }
                $rows[] = $normalizedRow;
            }
        }

        // Pad earlier rows so every table row has identical column length
        foreach ($rows as $idx => $row) {
            if (count($row) < $maxCols) {
                $rows[$idx] = array_pad($row, $maxCols, '');
            }
        }

        return ['rows' => $rows, 'truncated' => $truncated];
    }

    private function xlsxColumnRefToIndex(string $cellRef): ?int
    {
        if (! preg_match('/^([A-Z]+)\d+$/i', $cellRef, $matches)) {
            return null;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    /**
     * Extract slide texts slide-by-slide from a PPTX archive.
     *
     * @return array<string, mixed>
     */
    private function extractPptx(string $absolutePath, string $fileName): array
    {
        $zip = new ZipArchive;
        if ($zip->open($absolutePath) !== true) {
            return [
                'mode' => 'unsupported',
                'file_name' => $fileName,
                'extension' => 'pptx',
                'message' => 'Berkas PPTX tidak dapat dibuka untuk pratinjau.',
            ];
        }

        $slideFiles = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (preg_match('#^ppt/slides/slide(\d+)\.xml$#i', $name, $m)) {
                $slideFiles[(int) $m[1]] = $name;
            }
        }
        ksort($slideFiles);

        $slides = [];
        $truncated = count($slideFiles) > 50;
        foreach (array_slice($slideFiles, 0, 50, true) as $slideNum => $entry) {
            $xml = $zip->getFromName($entry);
            if (! is_string($xml)) {
                continue;
            }

            $dom = new DOMDocument;
            $prev = libxml_use_internal_errors(true);
            $loaded = $dom->loadXML($xml);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            if (! $loaded) {
                continue;
            }

            $lines = [];
            foreach ($dom->getElementsByTagName('p') as $paragraph) {
                $parts = [];
                foreach ($paragraph->getElementsByTagName('t') as $tNode) {
                    $parts[] = $tNode->textContent;
                }
                $line = trim(preg_replace('/\s+/u', ' ', implode('', $parts)) ?? '');
                if ($line !== '') {
                    $lines[] = $line;
                }
            }

            $slides[] = [
                'number' => $slideNum,
                'lines' => $lines,
            ];
        }

        $zip->close();

        return [
            'mode' => 'slides',
            'file_name' => $fileName,
            'extension' => 'pptx',
            'slides' => $slides,
            'truncated' => $truncated,
        ];
    }

    private function normalizeUtf8(string $value): string
    {
        if ($value === '') {
            return '';
        }

        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'Windows-1252, ISO-8859-1');
        }

        return str_replace(["\r\n", "\r"], "\n", $value);
    }
}
