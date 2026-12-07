<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Store;
use Illuminate\Database\Seeder;

class CustomerAndStoreSeeder extends Seeder
{
    public function run(): void
    {
        $jsonPath = database_path('seeders/data/master_stores.json');
        if (! file_exists($jsonPath)) {
            return;
        }

        /** @var array<int, array<string, mixed>> $items */
        $items = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        foreach ($items as $customerData) {
            $customer = Customer::query()->updateOrCreate(
                ['customer_code' => $customerData['customer_code']],
                [
                    'name' => $customerData['name'],
                    'short_name' => $customerData['short_name'],
                    'master_sheet_name' => $customerData['master_sheet_name'],
                    'address' => $customerData['address'] ?? null,
                    'is_active' => true,
                ],
            );

            foreach ($customerData['stores'] ?? [] as $storeData) {
                if (empty($storeData['store_code'])) {
                    continue;
                }

                Store::query()->updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'store_code' => $storeData['store_code'],
                    ],
                    [
                        'alias_codes' => $storeData['alias_codes'] ?? null,
                        'name' => $storeData['name'],
                        'monthly_quota' => $storeData['monthly_quota'] ?? null,
                        'notes' => $storeData['notes'] ?? null,
                        'is_active' => true,
                    ],
                );
            }
        }
    }
}

