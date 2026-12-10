<?php

namespace App\Services;

use App\Models\ClassificationRule;
use Illuminate\Support\Collection;

class TicketClassifierService
{
    /** @var Collection<int, ClassificationRule>|null */
    private ?Collection $cachedRules = null;

    /**
     * Classify a parsed ticket into a category, build clean summaries, and evaluate SLA eligibility separately.
     *
     * @param  array<string, mixed>  $ticketData
     * @return array{
     *     category_id: int|null,
     *     category_name: string|null,
     *     problem_summary: string,
     *     solution_summary: string,
     *     is_sla_eligible: bool,
     *     sla_classification_note: string,
     *     validation_status: string,
     *     validation_notes: string|null
     * }
     */
    public function classify(array $ticketData, bool $hasNoStore): array
    {
        $problem = (string) ($ticketData['raw_problem'] ?? '');
        $reason = (string) ($ticketData['raw_reason'] ?? '');
        $solution = (string) ($ticketData['raw_solution'] ?? '');
        $duration = (int) ($ticketData['duration_minutes'] ?? 0);
        $parseError = (bool) ($ticketData['parse_error'] ?? false);

        $rules = $this->getActiveRules();

        $fields = [
            'problem' => mb_strtolower($problem),
            'reason' => mb_strtolower($reason),
            'solution' => mb_strtolower($solution),
            'all' => mb_strtolower(implode(' ', [$problem, $reason, $solution])),
        ];

        $matchedCategoryId = null;
        $matchedCategoryName = null;

        foreach ($rules as $rule) {
            $haystack = $fields[$rule->target_field] ?? $fields['all'];
            $needle = mb_strtolower($rule->keyword);

            if ($needle !== '' && str_contains($haystack, $needle)) {
                $matchedCategoryId = $rule->category_id;
                $matchedCategoryName = $rule->category?->name;

                break;
            }
        }

        // Evaluate SLA eligibility independently from category (PDF note: only "totally unavailable service")
        $allLower = $fields['all'];
        $isNonSlaKeyword = str_contains($allLower, 'false input')
            || str_contains($allLower, 'double ticket')
            || str_contains($allLower, 'no issue found')
            || str_contains($allLower, 'tidak ditemukan kendala')
            || str_contains($allLower, 'aktivasi')
            || str_contains($allLower, 'add main')
            || str_contains($allLower, 'add booster')
            || str_contains($allLower, 'add boost');

        $isIntermittentKeyword = str_contains($allLower, 'bad signal')
            || str_contains($allLower, 'bad siignal')
            || str_contains($allLower, 'intermit')
            || str_contains($allLower, 'putus nyambung')
            || str_contains($allLower, 'putus-nyambung')
            || str_contains($allLower, 'signal unstable')
            || str_contains($allLower, 'sinyal tidak stabil');

        $isOutageKeyword = str_contains($allLower, 'down')
            || str_contains($allLower, 'offline')
            || str_contains($allLower, 'no signal')
            || preg_match('/\\blos\\b/u', $allLower) === 1
            || str_contains($allLower, 'lost connection')
            || str_contains($allLower, 'internet putus')
            || str_contains($allLower, 'putus')
            || str_contains($allLower, 'koneksi terputus')
            || str_contains($allLower, 'no internet')
            || str_contains($allLower, 'totally unavailable')
            || str_contains($allLower, 'mati total');

        $isSlaEligible = $duration > 0 && ! $isNonSlaKeyword && ! $isIntermittentKeyword && $isOutageKeyword;
        $slaNote = $isSlaEligible
            ? 'Totally unavailable / gangguan layanan terhitung SLA'
            : ($duration === 0
                ? 'Durasi 0 menit (non-SLA)'
                : ($isIntermittentKeyword
                    ? 'Gangguan intermiten / bad signal (non-SLA)'
                    : 'Non-outage / pengecualian SLA (perlu konfirmasi jika gangguan)'));

        $notes = [];
        if ($parseError) {
            $notes[] = 'Format tanggal/durasi pada PDF gagal dibaca sempurna.';
        }
        if ($matchedCategoryId === null) {
            $notes[] = 'Kategori tidak terdeteksi otomatis, mohon tentukan manual.';
        }
        if ($hasNoStore) {
            $notes[] = 'Kode store tidak ditemukan di teks tiket.';
        }

        return [
            'category_id' => $matchedCategoryId,
            'category_name' => $matchedCategoryName,
            'problem_summary' => $this->summarizeProblem($problem, $reason, $solution),
            'solution_summary' => $this->summarizeSolution($solution),
            'is_sla_eligible' => $isSlaEligible,
            'sla_classification_note' => $slaNote,
            'validation_status' => $notes === [] ? 'valid' : 'needs_validation',
            'validation_notes' => $notes === [] ? null : implode(' ', $notes),
        ];
    }

    /**
     * @return Collection<int, ClassificationRule>
     */
    private function getActiveRules(): Collection
    {
        if ($this->cachedRules === null) {
            $this->cachedRules = ClassificationRule::query()
                ->with('category')
                ->where('is_active', true)
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->orderBy('priority')
                ->get();
        }

        return $this->cachedRules;
    }

    private function summarizeProblem(string $problem, string $reason, string $solution): string
    {
        $cleanProblem = preg_replace('/\b(?:PIC|CP|Sumber|Source)\s*[:;]?\s*.*$/im', '', $problem) ?? $problem;
        $cleanProblem = trim((string) preg_replace('/\s+/', ' ', $cleanProblem));
        $cleanReason = trim((string) preg_replace('/\s+/', ' ', $reason));

        if ($cleanProblem !== '' && $cleanReason !== '') {
            return mb_strimwidth("{$cleanProblem} ({$cleanReason})", 0, 220, '...');
        }

        $combined = $cleanProblem !== '' ? $cleanProblem : $cleanReason;
        $quotaContext = mb_strtolower(implode(' ', [$problem, $reason, $solution]));
        $quotaKeywords = [
            'penambahan kuota',
            'tambah kuota',
            'perpanjang masa kuota',
            'perpanjangan kuota',
            'add booster',
            'add boost',
            'top up kuota',
            'inject kuota',
            'kuota bulanan',
        ];
        $isQuotaAddition = collect($quotaKeywords)->contains(fn (string $keyword): bool => str_contains($quotaContext, $keyword));

        if ($isQuotaAddition) {
            $quotaAmount = preg_match('/(?<![\\p{L}\\p{N}])(\\d+(?:[.,]\\d+)?)\\s*(?:gb|gigabytes?|giga\\s*bytes?)(?![\\p{L}])/iu', $quotaContext, $matches) === 1
                ? str_replace(',', '.', $matches[1]) . ' GB'
                : 'jumlah tidak tercantum';
            $combined = "Penambahan kuota {$quotaAmount}" . ($combined !== '' ? ": {$combined}" : '');
        }

        return $combined !== '' ? mb_strimwidth($combined, 0, 220, '...') : '-';
    }

    private function summarizeSolution(string $solution): string
    {
        $clean = trim((string) preg_replace('/\s+/', ' ', $solution));

        return $clean !== '' ? mb_strimwidth($clean, 0, 220, '...') : '-';
    }
}

