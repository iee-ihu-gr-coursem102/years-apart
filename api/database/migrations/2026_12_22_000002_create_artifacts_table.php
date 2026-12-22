<?php

declare(strict_types=1);

use App\Enums\ArtifactStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('artifacts', function (Blueprint $table) {
            $table->id();
            $table->string('europeana_id', 255)->unique();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('title', 500);
            $table->string('title_original', 500)->nullable();
            $table->integer('year');
            $table->string('date_raw', 100)->nullable();
            $table->string('material', 255)->nullable();
            $table->text('description')->nullable();
            $table->text('description_original')->nullable();
            $table->string('image_url', 1000);
            $table->string('source_url', 500)->nullable();
            $table->string('rights_url', 255)->nullable();
            $table->string('data_provider', 255)->nullable();
            $table->enum('status', ArtifactStatus::values())->default(ArtifactStatus::Pending->value);
            $table->timestamps();

            $table->index(['status', 'category_id', 'year'], 'idx_artifacts_gameplay_selection');
        });

        // There is no year 0: negative = BCE, positive = CE.
        DB::statement('ALTER TABLE artifacts ADD CONSTRAINT chk_artifacts_year_not_zero CHECK (`year` <> 0)');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('artifacts');
    }
};
