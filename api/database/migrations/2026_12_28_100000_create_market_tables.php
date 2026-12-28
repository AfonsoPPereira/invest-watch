<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instruments', function (Blueprint $table) {
            $table->id();
            $table->string('symbol')->unique();
            $table->string('name');
            $table->string('kind');
            $table->string('category');
            $table->char('currency', 3);
            $table->string('news_query');
            $table->char('news_language', 2);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        // Closing prices, adjusted for dividends and splits.
        Schema::create('prices', function (Blueprint $table) {
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->decimal('close', 18, 6);
            $table->decimal('close_eur', 18, 6);
            $table->primary(['instrument_id', 'date']);
        });

        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->text('title');
            $table->char('title_hash', 64);
            $table->text('url');
            $table->string('source');
            $table->float('sentiment');
            $table->timestamp('published_at')->index();
            $table->unique(['instrument_id', 'title_hash']);
        });

        Schema::create('forecasts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->date('date')->index();
            $table->date('price_date');
            $table->float('expected_return');
            $table->float('low_return');
            $table->float('high_return');
            $table->float('loss_probability');
            $table->float('balance');
            $table->float('volatility');
            $table->float('max_drawdown');
            $table->unsignedTinyInteger('risk_level');
            $table->float('momentum');
            $table->float('news_score');
            $table->unsignedSmallInteger('news_count');
            $table->float('gain_week');
            $table->float('gain_month');
            $table->float('gain_year');
            $table->unique(['instrument_id', 'date']);
        });

        Schema::create('market_runs', function (Blueprint $table) {
            $table->id();
            $table->string('status');
            $table->json('failures')->nullable();
            $table->json('backtest')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->index();
            $table->timestamp('finished_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach (['market_runs', 'forecasts', 'news', 'prices', 'instruments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
