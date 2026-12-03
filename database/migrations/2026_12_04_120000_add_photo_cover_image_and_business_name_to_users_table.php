<?php

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->string(User::PHOTO, ValidationLimit::STRING_MAX_LENGTH)->nullable()->after(User::TYPE);
            $table->string(User::COVER_IMAGE, ValidationLimit::STRING_MAX_LENGTH)->nullable()->after(User::PHOTO);
            $table->string(User::BUSINESS_NAME, ValidationLimit::STRING_MAX_LENGTH)->nullable()->after(User::COVER_IMAGE);
        });
    }

    public function down(): void
    {
        Schema::table(User::TABLE, function (Blueprint $table): void {
            $table->dropColumn([User::PHOTO, User::COVER_IMAGE, User::BUSINESS_NAME]);
        });
    }
};
