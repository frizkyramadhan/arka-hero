<?php

use App\Models\LetterCategory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $ownedTables = [
        'employees',
        'administrations',
        'projects',
        'letter_numbers',
        'supply_item_categories',
        'supply_items',
        'supply_orders',
        'supply_stock_ins',
        'supply_stock_outs',
        'meeting_rooms',
        'disciplinary_criteria',
        'fuel_bot_subscribers',
        'leave_requests',
        'overtime_requests',
        'officialtravels',
        'recruitment_requests',
        'recruitment_candidates',
        'flight_requests',
        'flight_request_issuances',
        'vehicle_assignments',
        'room_consumption_requests',
        'employee_bonds',
        'employee_disciplinaries',
        'man_power_plans',
        'rosters',
        'vehicles',
    ];

    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->nullable()->unique();
            $table->timestamps();
        });

        $arkaId = DB::table('companies')->insertGetId([
            'name' => 'PT. Arkananta Apta Pratista',
            'code' => 'ARKA',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::create('company_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['company_id', 'user_id']);
        });

        Schema::create('document_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('letter_category_id')->constrained('letter_categories')->cascadeOnDelete();
            $table->text('letterhead')->nullable();
            $table->longText('body')->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'letter_category_id']);
        });

        $now = now();
        foreach (DB::table('users')->pluck('id') as $userId) {
            DB::table('company_user')->insert([
                'company_id' => $arkaId,
                'user_id' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('last_active_company_id')->nullable()->after('id')->constrained('companies')->nullOnDelete();
        });
        DB::table('users')->update(['last_active_company_id' => $arkaId]);

        foreach (array_merge($this->ownedTables, ['activity_log']) as $table) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'company_id')) {
                continue;
            }
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('company_id')->nullable()->constrained('companies');
            });
            DB::table($table)->update(['company_id' => $arkaId]);
            if ($table !== 'activity_log') {
                DB::statement("ALTER TABLE `{$table}` MODIFY `company_id` BIGINT UNSIGNED NOT NULL");
            }
        }

        $this->dropUniqueIfExists('employees', 'employees_identity_card_unique');
        Schema::table('employees', function (Blueprint $table) {
            $table->unique(['company_id', 'identity_card']);
        });

        $this->dropUniqueIfExists('administrations', 'administrations_active_nik_unique');
        Schema::table('administrations', function (Blueprint $table) {
            $table->unique(['company_id', 'active_nik']);
        });

        $this->dropUniqueIfExists('supply_item_categories', 'supply_item_categories_prefix_unique');
        Schema::table('supply_item_categories', function (Blueprint $table) {
            $table->unique(['company_id', 'prefix']);
        });

        $this->dropUniqueIfExists('supply_items', 'supply_items_code_unique');
        Schema::table('supply_items', function (Blueprint $table) {
            $table->unique(['company_id', 'code']);
        });

        foreach (LetterCategory::query()->orderBy('id')->get() as $category) {
            DB::table('document_templates')->insert([
                'company_id' => $arkaId,
                'letter_category_id' => $category->id,
                'letterhead' => 'PT. ARKANANTA APTA PRATISTA',
                'body' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('document_templates');
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('last_active_company_id');
        });
        Schema::dropIfExists('company_user');

        foreach (array_merge($this->ownedTables, ['activity_log']) as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'company_id')) {
                Schema::table($table, function (Blueprint $blueprint) {
                    $blueprint->dropConstrainedForeignId('company_id');
                });
            }
        }

        Schema::dropIfExists('companies');
    }

    private function dropUniqueIfExists(string $table, string $index): void
    {
        $names = collect(DB::select("SHOW INDEX FROM `{$table}`"))->pluck('Key_name');
        if ($names->contains($index)) {
            Schema::table($table, function (Blueprint $blueprint) use ($index) {
                $blueprint->dropUnique($index);
            });
        }
    }
};
