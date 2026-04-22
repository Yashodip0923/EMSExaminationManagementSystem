<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Rename model_has_permissions to user_role_has_permissions
        if (Schema::hasTable('model_has_permissions')) {
            Schema::rename('model_has_permissions', 'user_role_has_permissions');
        }

        // Rename model_has_roles to user_has_roles for consistency
        if (Schema::hasTable('model_has_roles')) {
            Schema::rename('model_has_roles', 'user_has_roles');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('user_role_has_permissions')) {
            Schema::rename('user_role_has_permissions', 'model_has_permissions');
        }

        if (Schema::hasTable('user_has_roles')) {
            Schema::rename('user_has_roles', 'model_has_roles');
        }
    }
};
