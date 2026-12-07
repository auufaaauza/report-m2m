<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ClassificationRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategoryAndRuleSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Sinyal Operator', 'color' => '#1F3864', 'sort_order' => 1],
            ['name' => 'Kuota', 'color' => '#2E75B6', 'sort_order' => 2],
            ['name' => 'Perangkat', 'color' => '#D97706', 'sort_order' => 3],
            ['name' => 'Sisi Pelanggan', 'color' => '#64748B', 'sort_order' => 4],
            ['name' => 'Aktivasi', 'color' => '#0D9488', 'sort_order' => 5],
        ];

        $categoryMap = [];
        foreach ($categories as $catData) {
            $category = Category::query()->updateOrCreate(
                ['slug' => Str::slug($catData['name'])],
                [
                    'name' => $catData['name'],
                    'color' => $catData['color'],
                    'is_default' => true,
                    'sort_order' => $catData['sort_order'],
                    'is_active' => true,
                ],
            );
            $categoryMap[$catData['name']] = $category->id;
        }

        // Priority order matters: specific resolutions/reasons (Kuota, Sisi Pelanggan, Perangkat, Aktivasi)
        // take precedence over generic "bad signal" when both appear (e.g. Ticket #1 in MAP PDF).
        $rules = [
            // Kuota (Priority 10-29)
            ['category' => 'Kuota', 'keyword' => 'perpanjang masa kuota', 'field' => 'solution', 'priority' => 10],
            ['category' => 'Kuota', 'keyword' => 'perpanjangan kuota', 'field' => 'all', 'priority' => 11],
            ['category' => 'Kuota', 'keyword' => 'kuota habis', 'field' => 'all', 'priority' => 12],
            ['category' => 'Kuota', 'keyword' => 'add booster', 'field' => 'all', 'priority' => 13],
            ['category' => 'Kuota', 'keyword' => 'add boost', 'field' => 'all', 'priority' => 14],
            ['category' => 'Kuota', 'keyword' => 'top up kuota', 'field' => 'all', 'priority' => 15],
            ['category' => 'Kuota', 'keyword' => 'inject kuota', 'field' => 'all', 'priority' => 16],
            ['category' => 'Kuota', 'keyword' => 'kuota bulanan', 'field' => 'solution', 'priority' => 17],
            ['category' => 'Kuota', 'keyword' => 'quota', 'field' => 'solution', 'priority' => 18],

            // Sisi Pelanggan (Priority 20-39)
            ['category' => 'Sisi Pelanggan', 'keyword' => 'false input ticket', 'field' => 'all', 'priority' => 20],
            ['category' => 'Sisi Pelanggan', 'keyword' => 'double ticket', 'field' => 'all', 'priority' => 21],
            ['category' => 'Sisi Pelanggan', 'keyword' => 'no issue found', 'field' => 'all', 'priority' => 22],
            ['category' => 'Sisi Pelanggan', 'keyword' => 'tidak ditemukan kendala', 'field' => 'all', 'priority' => 23],
            ['category' => 'Sisi Pelanggan', 'keyword' => 'kendala pada sisi pelanggan', 'field' => 'all', 'priority' => 24],
            ['category' => 'Sisi Pelanggan', 'keyword' => 'sisi pelanggan', 'field' => 'all', 'priority' => 25],

            // Perangkat (Priority 30-49)
            ['category' => 'Perangkat', 'keyword' => 'penggantian perangkat', 'field' => 'all', 'priority' => 30],
            ['category' => 'Perangkat', 'keyword' => 'replacement modem', 'field' => 'all', 'priority' => 31],
            ['category' => 'Perangkat', 'keyword' => 'hardware broken', 'field' => 'all', 'priority' => 32],
            ['category' => 'Perangkat', 'keyword' => 'perangkat m2m mati total', 'field' => 'all', 'priority' => 33],
            ['category' => 'Perangkat', 'keyword' => 'modem rusak', 'field' => 'all', 'priority' => 34],
            ['category' => 'Perangkat', 'keyword' => 'ganti perangkat', 'field' => 'all', 'priority' => 35],
            ['category' => 'Perangkat', 'keyword' => 'ganti simcard', 'field' => 'all', 'priority' => 36],

            // Aktivasi (Priority 40-59)
            ['category' => 'Aktivasi', 'keyword' => 'aktivasi & instalasi', 'field' => 'all', 'priority' => 40],
            ['category' => 'Aktivasi', 'keyword' => 'aktivasi perangkat m2m', 'field' => 'all', 'priority' => 41],
            ['category' => 'Aktivasi', 'keyword' => 'aktivasi m2m', 'field' => 'all', 'priority' => 42],
            ['category' => 'Aktivasi', 'keyword' => 'instalasi perangkat', 'field' => 'all', 'priority' => 43],
            ['category' => 'Aktivasi', 'keyword' => 'aktivasi service', 'field' => 'all', 'priority' => 44],
            ['category' => 'Aktivasi', 'keyword' => 'add main', 'field' => 'all', 'priority' => 45],
            ['category' => 'Aktivasi', 'keyword' => 'aktivasi instalasi', 'field' => 'all', 'priority' => 46],

            // Sinyal Operator (Priority 60-99)
            ['category' => 'Sinyal Operator', 'keyword' => 'bad signal', 'field' => 'all', 'priority' => 60],
            ['category' => 'Sinyal Operator', 'keyword' => 'bad siignal', 'field' => 'all', 'priority' => 61],
            ['category' => 'Sinyal Operator', 'keyword' => 'no signal', 'field' => 'all', 'priority' => 62],
            ['category' => 'Sinyal Operator', 'keyword' => 'los signal', 'field' => 'all', 'priority' => 63],
            ['category' => 'Sinyal Operator', 'keyword' => 'signal unstable', 'field' => 'all', 'priority' => 64],
            ['category' => 'Sinyal Operator', 'keyword' => 'device no signal', 'field' => 'all', 'priority' => 65],
            ['category' => 'Sinyal Operator', 'keyword' => 'lost connection', 'field' => 'all', 'priority' => 66],
            ['category' => 'Sinyal Operator', 'keyword' => 'refresh network', 'field' => 'all', 'priority' => 67],
            ['category' => 'Sinyal Operator', 'keyword' => 'refesh network', 'field' => 'all', 'priority' => 68],
            ['category' => 'Sinyal Operator', 'keyword' => 'resfresh network', 'field' => 'all', 'priority' => 69],
            ['category' => 'Sinyal Operator', 'keyword' => 'refresh signal', 'field' => 'all', 'priority' => 70],
            ['category' => 'Sinyal Operator', 'keyword' => 'refresh jaringan', 'field' => 'all', 'priority' => 71],
            ['category' => 'Sinyal Operator', 'keyword' => 'switch operator', 'field' => 'all', 'priority' => 72],
            ['category' => 'Sinyal Operator', 'keyword' => 'pindah sinyal', 'field' => 'all', 'priority' => 73],
            ['category' => 'Sinyal Operator', 'keyword' => 'intermit', 'field' => 'all', 'priority' => 74],
        ];

        foreach ($rules as $rule) {
            ClassificationRule::query()->updateOrCreate(
                [
                    'category_id' => $categoryMap[$rule['category']],
                    'keyword' => $rule['keyword'],
                    'target_field' => $rule['field'],
                ],
                [
                    'priority' => $rule['priority'],
                    'is_active' => true,
                ],
            );
        }
    }
}

