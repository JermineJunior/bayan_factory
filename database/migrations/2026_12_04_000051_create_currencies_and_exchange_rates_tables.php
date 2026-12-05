<?php

use Carbon\Carbon;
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
        $oldCurrency = DB::table('currencies')->orderBy('id')->first();

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id');
            $table->decimal('rate', 18, 8);
            $table->date('effective_date');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['currency_id', 'effective_date']);
        });

        DB::table('currencies')->delete();

        Schema::table('currencies', function (Blueprint $table) {
            $table->dropColumn(['price_usd', 'user_id']);
        });

        Schema::table('currencies', function (Blueprint $table) {
            $table->string('code')->unique();
            $table->string('name_en');
            $table->string('name_ar');
            $table->string('symbol')->nullable();
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->boolean('is_base')->default(false);
            $table->boolean('is_active')->default(true);
        });

        $now = now();

        DB::table('currencies')->insert([
            [
                'code' => 'SDG',
                'name_en' => 'Sudanese Pound',
                'name_ar' => 'الجنيه السوداني',
                'symbol' => 'SDG',
                'decimals' => 2,
                'is_base' => true,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'USD',
                'name_en' => 'US Dollar',
                'name_ar' => 'الدولار الأمريكي',
                'symbol' => '$',
                'decimals' => 2,
                'is_base' => false,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $usdId = DB::table('currencies')->where('code', 'USD')->value('id');

        if ($oldCurrency && $usdId) {
            DB::table('exchange_rates')->insert([
                'currency_id' => $usdId,
                'rate' => $oldCurrency->price_usd,
                'effective_date' => Carbon::parse($oldCurrency->created_at ?? $now)->toDateString(),
                'created_by' => $oldCurrency->user_id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('restrictions', function (Blueprint $table) {
            $table->unsignedBigInteger('base_currency_id')->nullable()->index();
            $table->unsignedBigInteger('currency_id')->nullable()->index();
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->decimal('madin_original', 18, 2)->default(0);
            $table->decimal('dain_original', 18, 2)->default(0);
        });

        $sdgId = DB::table('currencies')->where('code', 'SDG')->value('id');

        DB::table('restrictions')->update([
            'base_currency_id' => $sdgId,
            'currency_id' => $sdgId,
            'exchange_rate' => 1,
            'madin_original' => DB::raw('madin'),
            'dain_original' => DB::raw('dain'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $usdId = DB::table('currencies')->where('code', 'USD')->value('id');

        $latestUsdRate = $usdId
            ? DB::table('exchange_rates')
                ->where('currency_id', $usdId)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->value('rate')
            : null;

        $latestUsdUser = $usdId
            ? DB::table('exchange_rates')
                ->where('currency_id', $usdId)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->value('created_by')
            : null;

        Schema::table('restrictions', function (Blueprint $table) {
            $table->dropColumn([
                'base_currency_id',
                'currency_id',
                'exchange_rate',
                'madin_original',
                'dain_original',
            ]);
        });

        Schema::dropIfExists('exchange_rates');

        DB::table('currencies')->delete();

        Schema::table('currencies', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn([
                'code',
                'name_en',
                'name_ar',
                'symbol',
                'decimals',
                'is_base',
                'is_active',
            ]);
        });

        Schema::table('currencies', function (Blueprint $table) {
            $table->decimal('price_usd', 15, 2)->default(0);
            $table->foreignId('user_id')->nullable()->index();
        });

        DB::table('currencies')->insert([
            'id' => 1,
            'price_usd' => $latestUsdRate ?? 0,
            'user_id' => $latestUsdUser,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
