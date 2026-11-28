<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('nom')->unique();
            $t->string('description')->nullable();
            // smallint (0/1) plutôt que boolean : compatible avec le pooler Supabase (prepares émulés)
            $t->smallInteger('systeme')->default(0);
            $t->timestamps();
        });

        Schema::create('role_user', function (Blueprint $t) {
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->primary(['role_id', 'user_id']);
        });

        Schema::create('menus', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('menus')->nullOnDelete();
            $t->string('code')->unique();
            $t->string('libelle');
            $t->string('route')->nullable();
            $t->string('icone')->nullable();
            $t->integer('ordre')->default(0);
            $t->smallInteger('actif')->default(1);
            $t->timestamps();
        });

        Schema::create('menu_role', function (Blueprint $t) {
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->foreignId('role_id')->constrained()->cascadeOnDelete();
            $t->smallInteger('can_write')->default(0);
            $t->primary(['menu_id', 'role_id']);
        });

        Schema::table('users', function (Blueprint $t) {
            if (!Schema::hasColumn('users', 'actif')) {
                $t->smallInteger('actif')->default(1);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_role');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');

        Schema::table('users', function (Blueprint $t) {
            if (Schema::hasColumn('users', 'actif')) {
                $t->dropColumn('actif');
            }
        });
    }
};