<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Illuminate\Database\Seeder;

class FacultySeeder extends Seeder
{
    public function run(): void
    {
        $faculties = [
            ['code' => 'E', 'name' => 'Fakultas Teknik', 'is_active' => true],
            ['code' => 'B', 'name' => 'Fakultas Ekonomi dan Bisnis', 'is_active' => true],
            ['code' => 'D', 'name' => 'Fakultas Kesehatan', 'is_active' => true],
            ['code' => 'K', 'name' => 'Fakultas Kedokteran', 'is_active' => true],
            ['code' => 'A', 'name' => 'Fakultas Ilmu Komputer', 'is_active' => true],
        ];

        foreach ($faculties as $data) {
            Faculty::factory()->create($data);
        }
    }
}
