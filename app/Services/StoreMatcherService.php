<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Store;
use Illuminate\Support\Collection;

class StoreMatcherService
{
    /**
     * Match one or more master stores from ticket text for a specific customer.
     *
     * @return array{
     *     primary_store_id: int|null,
     *     store_ids: array<int, int>,
     *     detected_store_code: string,
     *     store_display_name: string,
     *     has_no_store: bool
     * }
     */
    public function match(?Customer $customer, string $problem, string $reason, string $solution): array
    {
        if (! $customer) {
            return $this->emptyResult();
        }

        /** @var Collection<int, Store> $stores */
        $stores = Store::query()
            ->where('customer_id', $customer->id)
            ->where('is_active', true)
            ->get();

        if ($stores->isEmpty()) {
            return $this->emptyResult();
        }

        $codeIndex = [];
        foreach ($stores as $store) {
            $codeIndex[strtoupper($store->store_code)] = $store;
            if ($store->alias_codes) {
                foreach (explode(',', $store->alias_codes) as $alias) {
                    $cleanAlias = strtoupper(trim($alias));
                    if ($cleanAlias !== '') {
                        $codeIndex[$cleanAlias] = $store;
                    }
                }
            }
        }

        $haystack = strtoupper(implode("\n", [$problem, $reason, $solution]));

        $matchedStores = [];
        foreach ($codeIndex as $code => $store) {
            $pattern = '/(?<![A-Z0-9])(?:STORE\s*)?' . preg_quote($code, '/') . '(?![A-Z0-9])/i';
            if (preg_match($pattern, $haystack) === 1) {
                $matchedStores[$store->id] = $store;
            }
        }

        if ($matchedStores === []) {
            return $this->emptyResult();
        }

        $matchedList = array_values($matchedStores);
        $primary = $matchedList[0];

        $displayNames = array_map(
            static fn (Store $store): string => trim($store->store_code . ' ' . $store->name),
            $matchedList,
        );

        return [
            'primary_store_id' => $primary->id,
            'store_ids' => array_map(static fn (Store $store): int => $store->id, $matchedList),
            'detected_store_code' => $primary->store_code,
            'store_display_name' => implode(' & ', $displayNames),
            'has_no_store' => false,
        ];
    }

    /**
     * @return array{
     *     primary_store_id: null,
     *     store_ids: array<int, int>,
     *     detected_store_code: string,
     *     store_display_name: string,
     *     has_no_store: bool
     * }
     */
    private function emptyResult(): array
    {
        return [
            'primary_store_id' => null,
            'store_ids' => [],
            'detected_store_code' => '-',
            'store_display_name' => '-',
            'has_no_store' => true,
        ];
    }
}

