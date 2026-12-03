<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Holds an AuthorSphere value; a string column so new spheres need no migration. */
    public function up(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->string(User::SPHERE)->nullable()->after(User::TYPE)->index();
        });
    }

    public function down(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->dropIndex([User::SPHERE]);
            $table->dropColumn(User::SPHERE);
        });
    }
};
