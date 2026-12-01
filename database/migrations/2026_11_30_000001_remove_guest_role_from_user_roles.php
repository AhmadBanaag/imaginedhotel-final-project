<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $guestRoleId = DB::table('user_roles')->where('role_name', 'guest')->value('role_id');

        if ($guestRoleId === null) {
            return;
        }

        $accountUserRoleId = DB::table('user_roles')->where('role_name', 'account_user')->value('role_id');

        DB::table('users')
            ->where('role_id', $guestRoleId)
            ->update(['role_id' => $accountUserRoleId]);

        DB::table('user_roles')->where('role_id', $guestRoleId)->delete();
    }

    public function down(): void
    {
        DB::table('user_roles')->updateOrInsert(
            ['role_name' => 'guest'],
            ['created_at' => now(), 'updated_at' => now()]
        );
    }
};
