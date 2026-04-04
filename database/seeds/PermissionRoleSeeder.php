<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissionIds = DB::table('permissions')->pluck('id');
        if ($permissionIds->isEmpty()) {
            return;
        }

        $rows = [];
        foreach ($permissionIds as $permissionId) {
            $rows[] = [
                'permission_id' => $permissionId,
                'role_id'       => 1,
            ];
        }

        DB::table('permission_role')->insert($rows);
    }
}
