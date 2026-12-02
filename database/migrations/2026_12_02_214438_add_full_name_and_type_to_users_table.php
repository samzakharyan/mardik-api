<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_NAME_COLUMN = 'name';

    public function up(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->renameColumn(self::OLD_NAME_COLUMN, User::FULL_NAME);
        });

        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->string(User::TYPE)->after(User::FULL_NAME)->index();
        });
    }

    public function down(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->dropIndex([User::TYPE]);
            $table->dropColumn(User::TYPE);
        });

        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->renameColumn(User::FULL_NAME, self::OLD_NAME_COLUMN);
        });
    }
};
