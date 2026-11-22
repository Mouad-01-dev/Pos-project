<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Repair migration for databases created before the RBAC fields were added.
 * On a fresh install the users migration already contains these columns, so
 * every add is guarded with hasColumn() and becomes a no-op.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'role')) {
                $table->enum('role', ['admin', 'caissier', 'client'])
                    ->default('client')
                    ->after('password');
            }

            if (! Schema::hasColumn('users', 'permissions')) {
                $table->json('permissions')->nullable()->after('role');
            }

            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('permissions');
            }

            if (! Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('is_active');
            }

            if (! Schema::hasColumn('users', 'avatar_path')) {
                $table->string('avatar_path')->nullable()->after('phone');
            }

            if (! Schema::hasColumn('users', 'max_discount_percent')) {
                $table->decimal('max_discount_percent', 5, 2)->default(0)->after('avatar_path');
            }

            if (! Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('max_discount_percent');
            }
        });
    }

    public function down(): void
    {
        // Intentionally left as a no-op: dropping these columns would break
        // the main users migration on fresh databases.
    }
};
