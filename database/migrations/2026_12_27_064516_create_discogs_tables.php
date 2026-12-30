<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Entity tables

        Schema::create('discogs_releases', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('master_id')->nullable()->index();
            $table->string('title');
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('country')->nullable();
            $table->mediumText('notes')->nullable();
            $table->string('cover_image')->nullable();
            $table->string('url')->nullable();
            $table->string('released')->nullable();
            $table->unsignedSmallInteger('format_quantity')->nullable();
            $table->string('data_quality')->nullable();
            $table->float('community_rating_average')->nullable();
            $table->unsignedInteger('community_rating_count')->nullable();
            $table->unsignedInteger('community_have')->nullable();
            $table->unsignedInteger('community_want')->nullable();
            $table->timestamps();
        });

        Schema::create('discogs_artists', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->string('name')->index();
            $table->string('realname')->nullable();
            $table->mediumText('profile')->nullable();
            $table->string('image')->nullable();
            $table->string('url')->nullable();
        });

        Schema::create('discogs_labels', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->string('name')->index();
            $table->mediumText('profile')->nullable();
            $table->mediumText('contact_info')->nullable();
            $table->string('image')->nullable();
            $table->string('url')->nullable();
        });

        Schema::create('discogs_genres', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->string('name')->unique();
        });

        Schema::create('discogs_styles', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->string('name')->unique();
        });

        Schema::create('discogs_companies', function (Blueprint $table): void {
            $table->unsignedInteger('id')->primary();
            $table->string('name')->index();
            $table->string('entity_type_name')->nullable();
            $table->string('url')->nullable();
        });

        // Child tables

        Schema::create('discogs_tracks', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->unsignedInteger('discogs_release_id');
            $table->string('position')->nullable();
            $table->string('title');
            $table->string('duration')->nullable();
            $table->string('type')->default('track');
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_formats', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->unsignedInteger('discogs_release_id');
            $table->string('name');
            $table->string('qty')->nullable();
            $table->string('descriptions')->nullable();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_identifiers', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->unsignedInteger('discogs_release_id');
            $table->string('type');
            $table->string('value');
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_videos', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->unsignedInteger('discogs_release_id');
            $table->string('title')->nullable();
            $table->string('uri')->nullable();
            $table->unsignedInteger('duration')->nullable();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        // Pivot tables

        Schema::create('discogs_artist_discogs_release', function (Blueprint $table): void {
            $table->unsignedInteger('discogs_artist_id');
            $table->unsignedInteger('discogs_release_id');
            $table->string('anv')->nullable();
            $table->string('join_field')->nullable();
            $table->string('role')->nullable();
            $table->primary(['discogs_artist_id', 'discogs_release_id']);
            $table->foreign('discogs_artist_id')
                ->references('id')
                ->on('discogs_artists')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_extraartist_discogs_release', function (Blueprint $table): void {
            $table->unsignedInteger('id')->autoIncrement();
            $table->unsignedInteger('discogs_artist_id');
            $table->unsignedInteger('discogs_release_id');
            $table->string('anv')->nullable();
            $table->string('role')->nullable();
            $table->foreign('discogs_artist_id')
                ->references('id')
                ->on('discogs_artists')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_label_discogs_release', function (Blueprint $table): void {
            $table->unsignedInteger('discogs_label_id');
            $table->unsignedInteger('discogs_release_id');
            $table->string('catno')->nullable();
            $table->primary(['discogs_label_id', 'discogs_release_id']);
            $table->foreign('discogs_label_id')
                ->references('id')
                ->on('discogs_labels')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_company_discogs_release', function (Blueprint $table): void {
            $table->unsignedInteger('discogs_company_id');
            $table->unsignedInteger('discogs_release_id');
            $table->string('catno')->nullable();
            $table->string('entity_type')->nullable();
            $table->string('entity_type_name')->nullable();
            $table->primary(['discogs_company_id', 'discogs_release_id']);
            $table->foreign('discogs_company_id')
                ->references('id')
                ->on('discogs_companies')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_genre_discogs_release', function (Blueprint $table): void {
            $table->unsignedInteger('discogs_genre_id');
            $table->unsignedInteger('discogs_release_id');
            $table->primary(['discogs_genre_id', 'discogs_release_id']);
            $table->foreign('discogs_genre_id')
                ->references('id')
                ->on('discogs_genres')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });

        Schema::create('discogs_release_discogs_style', function (Blueprint $table): void {
            $table->unsignedInteger('discogs_release_id');
            $table->unsignedInteger('discogs_style_id');
            $table->primary(['discogs_release_id', 'discogs_style_id']);
            $table->foreign('discogs_release_id')
                ->references('id')
                ->on('discogs_releases')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreign('discogs_style_id')
                ->references('id')
                ->on('discogs_styles')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discogs_release_discogs_style');
        Schema::dropIfExists('discogs_genre_discogs_release');
        Schema::dropIfExists('discogs_company_discogs_release');
        Schema::dropIfExists('discogs_label_discogs_release');
        Schema::dropIfExists('discogs_extraartist_discogs_release');
        Schema::dropIfExists('discogs_artist_discogs_release');
        Schema::dropIfExists('discogs_videos');
        Schema::dropIfExists('discogs_identifiers');
        Schema::dropIfExists('discogs_formats');
        Schema::dropIfExists('discogs_tracks');
        Schema::dropIfExists('discogs_companies');
        Schema::dropIfExists('discogs_styles');
        Schema::dropIfExists('discogs_genres');
        Schema::dropIfExists('discogs_labels');
        Schema::dropIfExists('discogs_artists');
        Schema::dropIfExists('discogs_releases');
    }
};
