<?php

namespace Database\Seeders;

use App\Models\District;
use App\Models\Kbihu;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'super_admin',
            'operator_phu',
            'petugas_kua',
            'admin_kbihu',
            'pimpinan',
        ];

        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $admin = User::updateOrCreate(
            ['email' => 'admin@kemenhaj-pasuruan.go.id'],
            [
                'name' => 'Operator Kemenhaj (Super Admin)',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'phone' => '6281234567890',
                'is_active' => true,
            ]
        );
        $admin->syncRoles(['super_admin']);

        $operator = User::updateOrCreate(
            ['email' => 'verifikator@kemenhaj-pasuruan.go.id'],
            [
                'name' => 'Petugas Verifikator PHU',
                'password' => Hash::make('password'),
                'role' => 'operator_phu',
                'phone' => '6281234567891',
                'is_active' => true,
            ]
        );
        $operator->syncRoles(['operator_phu']);

        $purworejo = District::where('name', 'PURWOREJO')->first();
        $kuaUser = User::updateOrCreate(
            ['email' => 'kua.purworejo@kemenhaj-pasuruan.go.id'],
            [
                'name' => 'Petugas KUA Purworejo',
                'password' => Hash::make('password'),
                'role' => 'petugas_kua',
                'district_id' => $purworejo?->id,
                'phone' => '6281234567892',
                'is_active' => true,
            ]
        );
        $kuaUser->syncRoles(['petugas_kua']);

        $assalam = Kbihu::where('code', 'ASSALAM')->first();
        $kbihuUser = User::updateOrCreate(
            ['email' => 'admin.assalam@kbihu.test'],
            [
                'name' => 'Admin KBIHU Assalam',
                'password' => Hash::make('password'),
                'role' => 'admin_kbihu',
                'kbihu_id' => $assalam?->id,
                'phone' => '6281234567893',
                'is_active' => true,
            ]
        );
        $kbihuUser->syncRoles(['admin_kbihu']);

        $pimpinan = User::updateOrCreate(
            ['email' => 'pimpinan@kemenhaj-pasuruan.go.id'],
            [
                'name' => 'Kepala Kantor Kemenhaj',
                'password' => Hash::make('password'),
                'role' => 'pimpinan',
                'is_active' => true,
            ]
        );
        $pimpinan->syncRoles(['pimpinan']);
    }
}
