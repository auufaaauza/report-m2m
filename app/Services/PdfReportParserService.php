<?php

namespace App\Services;

use Carbon\Carbon;
use RuntimeException;
use Smalot\PdfParser\Parser;
use Throwable;

class PdfReportParserService
{
    public function __construct(
        private readonly Parser $parser = new Parser(),
    ) {}

    /**
     * Parse an SLA Monthly Report PDF file into structured metadata and ticket rows.
     *
     * @return array{
     *     metadata: array<string, mixed>,
     *     pages: int,
     *     tickets: array<int, array<string, mixed>>
     * }
     */
    public function parse(string $filePath): array
    {
        if (! is_file($filePath)) {
            throw new RuntimeException("PDF file tidak ditemukan: {$filePath}");
        }

        $pdf = $this->parser->parseFile($filePath);
        $pages = $pdf->getPages();
        $pageCount = count($pages);

        if ($pageCount === 0) {
            throw new RuntimeException('File PDF tidak memiliki halaman yang dapat dibaca.');
        }

        $page1Text = $pages[0]->getText();
        $metadata = $this->extractMetadata($page1Text);

        $tickets = $this->extractTicketsFromContentStreams($pages);

        if ($tickets === []) {
            $tickets = $this->extractTicketsFallbackFromText($pages);
        }

        return $this->sanitizeUtf8([
            'metadata' => $metadata,
            'pages' => $pageCount,
            'tickets' => $tickets,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractMetadata(string $page1Text): array
    {
        $customerCode = null;
        if (preg_match('/ID\s*Customer\s*:\s*(\d+)/i', $page1Text, $m)) {
            $customerCode = trim($m[1]);
        }

        $customerName = null;
        if (preg_match('/Customer\s*:\s*(.+?)(?:\s+Thru\s*:|\R)/i', $page1Text, $m)) {
            $customerName = trim($m[1]);
        }

        $fromDate = null;
        if (preg_match('/From\s*:\s*(\d{1,2}\s+[A-Za-z]+\s+\d{4})/i', $page1Text, $m)) {
            $fromDate = $this->safeParseDate($m[1]);
        }

        $thruDate = null;
        if (preg_match('/Thru\s*:\s*(\d{1,2}\s+[A-Za-z]+\s+\d{4})/i', $page1Text, $m)) {
            $thruDate = $this->safeParseDate($m[1]);
        }

        $address = null;
        if (preg_match('/Address\s*:\s*(.+?)(?:\R\s*General Info|\R\s*Detail Tickets)/is', $page1Text, $m)) {
            $address = trim(preg_replace('/\s+/', ' ', $m[1]) ?? '');
        }

        $totalTickets = null;
        $totalDuration = null;
        $performance = null;
        if (preg_match('/Service\s+Total Ticket Loss\s*Duration\s*\(minute\)\s*Performance\s+(\d+)\s+(\d+)\s+(-?\d+(?:\.\d+)?)/is', $page1Text, $m)) {
            $totalTickets = (int) $m[1];
            $totalDuration = (int) $m[2];
            $performance = (float) $m[3];
        }

        $periodYear = $fromDate?->year ?? (int) now()->year;
        $periodMonth = $fromDate?->month ?? (int) now()->month;
        $periodLabel = $fromDate ? $fromDate->translatedFormat('F Y') : now()->translatedFormat('F Y');

        return [
            'customer_code' => $customerCode,
            'customer_name' => $customerName,
            'address' => $address,
            'period_from' => $fromDate?->toDateString(),
            'period_thru' => $thruDate?->toDateString(),
            'period_month' => $periodMonth,
            'period_year' => $periodYear,
            'period_label' => $periodLabel,
            'pdf_total_tickets' => $totalTickets,
            'pdf_total_duration_minutes' => $totalDuration,
            'pdf_performance_percent' => $performance,
        ];
    }

    /**
     * Extract rows using exact FPDF content stream X/Y coordinates.
     *
     * @param  array<int, \Smalot\PdfParser\Page>  $pages
     * @return array<int, array<string, mixed>>
     */
    private function extractTicketsFromContentStreams(array $pages): array
    {
        $tickets = [];
        $current = null;
        $pendingNo = '';
        $inNote = false;

        foreach ($pages as $index => $page) {
            $pageNumber = $index + 1;
            $contents = $page->get('Contents');
            if (! $contents || ! method_exists($contents, 'getContent')) {
                continue;
            }

            $rawStream = $contents->getContent();
            if (! preg_match_all('/BT\s+([\d.-]+)\s+([\d.-]+)\s+Td\s+\((.*?)\)\s+Tj\s+ET/s', $rawStream, $matches, PREG_SET_ORDER)) {
                continue;
            }

            $inTable = $pageNumber > 1;

            foreach ($matches as $match) {
                $x = (float) $match[1];
                $y = (float) $match[2];
                $text = $this->decodePdfLiteral($match[3]);

                if ($text === '') {
                    continue;
                }

                if (preg_match('/^Page \d+\/\d+$/i', $text)) {
                    continue;
                }

                if (preg_match('/^Note\s*:$/i', $text)) {
                    $inNote = true;

                    continue;
                }

                if ($inNote) {
                    continue;
                }

                if ($pageNumber === 1 && ! $inTable) {
                    if ($text === 'Duration' && $x > 500) {
                        $inTable = true;
                    }

                    continue;
                }

                if ($y > 780 && in_array($text, ['No', 'Ticket No', 'Problem', 'Reason', 'Solution', 'Start', 'Finish', 'Duration'], true)) {
                    continue;
                }

                $col = $this->resolveColumnByX($x);

                if ($col === 'ticket_no' && preg_match('/^\d{6,15}$/', $text)) {
                    if ($current !== null) {
                        $tickets[] = $this->finalizeStreamTicket($current);
                    }

                    $current = [
                        'source_page' => $pageNumber,
                        'sequence_no' => $pendingNo,
                        'ticket_number' => $text,
                        'problem' => [],
                        'reason' => [],
                        'solution' => [],
                        'start' => [],
                        'finish' => [],
                        'duration' => '',
                        'row_y' => $y,
                    ];
                    $pendingNo = '';

                    continue;
                }

                if ($col === 'no') {
                    if ($current !== null && abs($y - $current['row_y']) < 20 && $current['sequence_no'] === '') {
                        $current['sequence_no'] .= $text;
                    } elseif ($current !== null && abs($y - $current['row_y']) < 20 && preg_match('/^\d+$/', $text) && $pendingNo === '') {
                        // Multi-line sequence number like "16" + "7" on row start
                        $current['sequence_no'] .= $text;
                    } else {
                        $pendingNo .= $text;
                    }

                    continue;
                }

                if ($current !== null) {
                    if ($pendingNo !== '' && $current['sequence_no'] === '') {
                        $current['sequence_no'] = $pendingNo;
                        $pendingNo = '';
                    }

                    if ($col === 'duration') {
                        $current['duration'] .= $text;
                    } else {
                        $current[$col][] = $text;
                    }
                }
            }
        }

        if ($current !== null) {
            if ($pendingNo !== '' && $current['sequence_no'] === '') {
                $current['sequence_no'] = $pendingNo;
            }
            $tickets[] = $this->finalizeStreamTicket($current);
        }

        return $tickets;
    }

    /**
     * Fallback parser when PDF uses non-FPDF stream structure (e.g. synthetic test PDFs).
     *
     * @param  array<int, \Smalot\PdfParser\Page>  $pages
     * @return array<int, array<string, mixed>>
     */
    private function extractTicketsFallbackFromText(array $pages): array
    {
        $lines = [];
        foreach ($pages as $index => $page) {
            $pageNum = $index + 1;
            $rawLines = preg_split('/\R/', $page->getText()) ?: [];
            foreach ($rawLines as $rawLine) {
                $trimmed = trim($rawLine);
                if ($trimmed === '' || preg_match('/^Page \d+\/\d+$/i', $trimmed)) {
                    continue;
                }
                $lines[] = ['page' => $pageNum, 'text' => $trimmed];
            }
        }

        $anchors = [];
        $expectedNo = 1;
        $count = count($lines);

        for ($i = 0; $i < $count; $i++) {
            $l0 = $lines[$i]['text'];
            $l1 = $lines[$i + 1]['text'] ?? '';
            $l2 = $lines[$i + 2]['text'] ?? '';

            if (preg_match('/^' . $expectedNo . '(\d{9})(.*)$/', $l0, $m)) {
                $anchors[] = ['no' => $expectedNo, 'ticket' => $m[1], 'rest' => trim($m[2]), 'line' => $i, 'skip' => 0, 'page' => $lines[$i]['page']];
                $expectedNo++;
            } elseif (preg_match('/^\d{1,3}$/', $l0) && preg_match('/^(\d{9})(.*)$/', $l1, $m) && (int) $l0 === $expectedNo) {
                $anchors[] = ['no' => $expectedNo, 'ticket' => $m[1], 'rest' => trim($m[2]), 'line' => $i, 'skip' => 1, 'page' => $lines[$i]['page']];
                $expectedNo++;
            } elseif (preg_match('/^\d{1,2}$/', $l0) && preg_match('/^\d{1,2}$/', $l1) && preg_match('/^(\d{9})(.*)$/', $l2, $m) && (int) ($l0 . $l1) === $expectedNo) {
                $anchors[] = ['no' => $expectedNo, 'ticket' => $m[1], 'rest' => trim($m[2]), 'line' => $i, 'skip' => 2, 'page' => $lines[$i]['page']];
                $expectedNo++;
            }
        }

        $tickets = [];
        $anchorCount = count($anchors);

        for ($a = 0; $a < $anchorCount; $a++) {
            $startIdx = $anchors[$a]['line'] + $anchors[$a]['skip'];
            $endIdx = ($a + 1 < $anchorCount) ? $anchors[$a + 1]['line'] - 1 : $count - 1;

            $blockLines = [];
            for ($k = $startIdx; $k <= $endIdx; $k++) {
                $lineText = $k === $startIdx ? $anchors[$a]['rest'] : $lines[$k]['text'];
                if ($lineText !== '') {
                    $blockLines[] = $lineText;
                }
            }

            $blockText = preg_replace('/\nNote\s*:.*$/is', '', implode("\n", $blockLines)) ?? '';
            $startedAt = null;
            $finishedAt = null;
            $duration = null;
            $parseError = false;

            $dateRegex = '/(\d{4}-\d{2}-)\s*\R\s*(\d{2})\s+(?:\R\s*)?(\d{2}:\d{2}(?::\d{2})?)\s*\R\s*(\d{4}-\d{2}-)\s*\R\s*(\d{2})\s+(?:\R\s*)?(\d{2}:\d{2}(?::\d{2})?)\s*\R\s*(\d+)\s*$/s';
            if (preg_match($dateRegex, $blockText, $dm)) {
                $startedAt = $this->normalizeDateTime("{$dm[1]}{$dm[2]} {$dm[3]}");
                $finishedAt = $this->normalizeDateTime("{$dm[4]}{$dm[5]} {$dm[6]}");
                $duration = (int) $dm[7];
                $bodyText = trim(substr($blockText, 0, strlen($blockText) - strlen($dm[0])));
            } elseif (preg_match('/(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}(?::\d{2})?)\s+(\d{4}-\d{2}-\d{2}\s+\d{2}:\d{2}(?::\d{2})?)\s+(\d+)\s*$/s', $blockText, $dm)) {
                $startedAt = $this->normalizeDateTime($dm[1]);
                $finishedAt = $this->normalizeDateTime($dm[2]);
                $duration = (int) $dm[3];
                $bodyText = trim(substr($blockText, 0, strlen($blockText) - strlen($dm[0])));
            } else {
                $bodyText = trim($blockText);
                $parseError = true;
            }

            $tickets[] = [
                'sequence_no' => $anchors[$a]['no'],
                'ticket_number' => $anchors[$a]['ticket'],
                'source_page' => $anchors[$a]['page'],
                'raw_problem' => $bodyText,
                'raw_reason' => '',
                'raw_solution' => '',
                'raw_text' => trim($anchors[$a]['no'] . ' ' . $anchors[$a]['ticket'] . "\n" . $blockText),
                'started_at' => $startedAt,
                'finished_at' => $finishedAt,
                'duration_minutes' => $duration ?? 0,
                'parse_error' => $parseError || $startedAt === null,
            ];
        }

        return $tickets;
    }

    private function resolveColumnByX(float $x): string
    {
        if ($x < 48.0) {
            return 'no';
        }
        if ($x < 100.0) {
            return 'ticket_no';
        }
        if ($x < 213.0) {
            return 'problem';
        }
        if ($x < 326.0) {
            return 'reason';
        }
        if ($x < 440.0) {
            return 'solution';
        }
        if ($x < 483.0) {
            return 'start';
        }
        if ($x < 524.0) {
            return 'finish';
        }

        return 'duration';
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    private function finalizeStreamTicket(array $raw): array
    {
        $problem = trim(implode("\n", $raw['problem']));
        $reason = trim(implode("\n", $raw['reason']));
        $solution = trim(implode("\n", $raw['solution']));

        $startRaw = $this->joinWrappedDateParts($raw['start']);
        $finishRaw = $this->joinWrappedDateParts($raw['finish']);

        $startedAt = $this->normalizeDateTime($startRaw);
        $finishedAt = $this->normalizeDateTime($finishRaw);
        $durationDigits = preg_replace('/\D+/', '', (string) $raw['duration']) ?? '';
        $duration = $durationDigits !== '' ? (int) $durationDigits : null;

        $parseError = $startedAt === null || $duration === null;

        $rawText = trim(implode("\n", array_filter([
            "No: {$raw['sequence_no']} | Ticket: {$raw['ticket_number']}",
            $problem !== '' ? "Problem: {$problem}" : null,
            $reason !== '' ? "Reason: {$reason}" : null,
            $solution !== '' ? "Solution: {$solution}" : null,
            "Start: {$startRaw} | Finish: {$finishRaw} | Duration: {$durationDigits}",
        ])));

        return [
            'sequence_no' => is_numeric($raw['sequence_no']) ? (int) $raw['sequence_no'] : null,
            'ticket_number' => $raw['ticket_number'],
            'source_page' => (int) $raw['source_page'],
            'raw_problem' => $problem,
            'raw_reason' => $reason,
            'raw_solution' => $solution,
            'raw_text' => $rawText,
            'started_at' => $startedAt,
            'finished_at' => $finishedAt,
            'duration_minutes' => $duration ?? 0,
            'parse_error' => $parseError,
        ];
    }

    /**
     * @param  array<int, string>  $parts
     */
    private function joinWrappedDateParts(array $parts): string
    {
        $joined = trim(implode(' ', $parts));
        $joined = preg_replace('/-\s+/', '-', $joined) ?? $joined;

        return preg_replace('/\s+/', ' ', $joined) ?? $joined;
    }

    private function normalizeDateTime(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    private function safeParseDate(string $value): ?Carbon
    {
        try {
            return Carbon::parse(trim($value));
        } catch (Throwable) {
            return null;
        }
    }

    private function decodePdfLiteral(string $text): string
    {
        $decoded = str_replace(
            ['\\(', '\\)', '\\\\', '\\r', '\\n', '\\t'],
            ['(', ')', '\\', "\r", "\n", "\t"],
            $text,
        );

        return trim($decoded);
    }

    /**
     * @param  array<string, mixed>|array<int, mixed>  $value
     * @return array<string, mixed>|array<int, mixed>
     */
    private function sanitizeUtf8(array $value): array
    {
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $value[$key] = $this->sanitizeUtf8($item);
            } elseif (is_string($item)) {
                $value[$key] = mb_scrub($item, 'UTF-8');
            }
        }

        return $value;
    }
}

