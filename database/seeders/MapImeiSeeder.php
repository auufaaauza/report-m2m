<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Store;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class MapImeiSeeder extends Seeder
{
    public function run(): void
    {
        $customer = Customer::query()->where('customer_code', '6637000001')->first();
        if (! $customer) {
            return;
        }

        $jsonPath = database_path('seeders/data/map_imeis.json');
        if (! file_exists($jsonPath)) {
            return;
        }

        /** @var array{items: list<array{store_code: string, serial_number_modem: string, imei: string, mac_address: string, is_new_store: bool, name: string, monthly_quota: string}>} $data */
        $data = json_decode((string) file_get_contents($jsonPath), true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data, $customer): void {
            foreach ($data['items'] as $item) {
                $store = Store::query()->firstOrNew([
                    'customer_id' => $customer->id,
                    'store_code' => $item['store_code'],
                ]);

                if (! $store->exists) {
                    if (! $item['is_new_store']) {
                        throw new RuntimeException("MAP store {$item['store_code']} tidak ditemukan.");
                    }

                    $store->name = $item['name'];
                    $store->monthly_quota = $item['monthly_quota'] ?: null;
                    $store->is_active = true;
                }

                $store->serial_number_modem = $item['serial_number_modem'];
                $store->imei = $item['imei'];
                $store->mac_address = $item['mac_address'];
                $store->save();
            }
        });
    }
}
