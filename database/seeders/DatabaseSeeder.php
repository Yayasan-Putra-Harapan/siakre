<?php

namespace Database\Seeders;

use App\Enums\Jenjang;
use App\Enums\UserRole;
use App\Models\SchoolUnit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed only the clean baseline data (6 canonical school units + fallback local Admin when MDM is disabled).
     *
     * Operator accounts are provisioned from Master Data Yayasan (MDM), while BAN-PDM regulations
     * and school accreditation documents are uploaded directly with authentic documents.
     */
    public function run(): void
    {
        foreach (Jenjang::cases() as $jenjang) {
            SchoolUnit::resolveForJenjang($jenjang);
        }

        if (! config('services.mdm.enabled')) {
            User::updateOrCreate(
                ['email' => 'admin@putraharapan.sch.id'],
                [
                    'name' => 'Administrator Yayasan',
                    'password' => Hash::make('password'),
                    'role' => UserRole::Admin,
                    'jenjang' => null,
                    'school_name' => 'Lembaga Pengembangan Anak Putra Harapan',
                    'phone' => '081234567890',
                    'is_active' => true,
                ]
            );
        }
    }
}
