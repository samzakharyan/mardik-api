<?php

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Existing users get "user_<id>", which is unique because ids are. */
    private const BACKFILL_PREFIX = 'user_';

    private const BACKFILL_CHUNK = 500;

    public function up(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->string(User::USERNAME, ValidationLimit::USERNAME_MAX_LENGTH)->nullable()->after(User::ID);
        });

        DB::table(User::TABLE)
            ->whereNull(User::USERNAME)
            ->select(User::ID)
            ->chunkById(self::BACKFILL_CHUNK, function ($users): void {
                foreach ($users as $user) {
                    DB::table(User::TABLE)
                        ->where(User::ID, $user->{User::ID})
                        ->update([User::USERNAME => self::BACKFILL_PREFIX.$user->{User::ID}]);
                }
            }, User::ID);

        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->string(User::USERNAME, ValidationLimit::USERNAME_MAX_LENGTH)->nullable(false)->change();
            $table->unique(User::USERNAME);
        });
    }

    public function down(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->dropUnique([User::USERNAME]);
            $table->dropColumn(User::USERNAME);
        });
    }
};
