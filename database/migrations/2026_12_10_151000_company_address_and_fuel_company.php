<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('companies', 'address')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->text('address')->nullable()->after('code');
            });

            DB::table('companies')->where('code', 'ARKA')->update([
                'address' => "JI.MT.Haryono No.131 - 133 RT.43 Balikpapan 76126\nTelp.: (0542) 7212 710 Fax.: (0542) 7212 730",
            ]);
            DB::table('companies')->where('code', 'ADIKARA')->update([
                'address' => "Jl. Sultan Hasanudin No. 43 Karang Joang Balikpapan, Kalimantan Timur\n0542 8530101, 8532025\nsales@adikaramulia.co.id",
            ]);
        }

        if (! Schema::hasColumn('fuel_records', 'company_id')) {
            Schema::table('fuel_records', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
                $table->foreign('company_id')->references('id')->on('companies');
            });
        }
        if (! Schema::hasColumn('fuel_claims', 'company_id')) {
            Schema::table('fuel_claims', function (Blueprint $table) {
                $table->unsignedBigInteger('company_id')->nullable()->after('id');
                $table->foreign('company_id')->references('id')->on('companies');
            });
        }

        DB::statement('UPDATE fuel_records fr JOIN vehicles v ON v.id = fr.vehicle_id SET fr.company_id = v.company_id WHERE fr.company_id IS NULL');
        DB::statement('UPDATE fuel_claims fc JOIN (SELECT fuel_claim_id, MIN(company_id) AS company_id FROM fuel_records WHERE fuel_claim_id IS NOT NULL GROUP BY fuel_claim_id) r ON r.fuel_claim_id = fc.id SET fc.company_id = r.company_id WHERE fc.company_id IS NULL');

        $arkaId = DB::table('companies')->where('code', 'ARKA')->value('id');
        if ($arkaId) {
            DB::table('fuel_records')->whereNull('company_id')->update(['company_id' => $arkaId]);
            DB::table('fuel_claims')->whereNull('company_id')->update(['company_id' => $arkaId]);
        }

        $this->forceCompanyIdNotNull('fuel_records');
        $this->forceCompanyIdNotNull('fuel_claims');
    }

    private function forceCompanyIdNotNull(string $table): void
    {
        $column = DB::selectOne("SHOW COLUMNS FROM `{$table}` WHERE Field = 'company_id'");
        if (! $column || $column->Null === 'NO') {
            return;
        }

        $fk = "{$table}_company_id_foreign";
        $exists = DB::selectOne(
            'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND CONSTRAINT_NAME = ?',
            [$table, $fk]
        );
        if ($exists) {
            DB::statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$fk}`");
        }
        DB::statement("ALTER TABLE `{$table}` MODIFY `company_id` BIGINT UNSIGNED NOT NULL");
        DB::statement("ALTER TABLE `{$table}` ADD CONSTRAINT `{$fk}` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`)");
    }

    public function down(): void
    {
        Schema::table('fuel_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
        });
        Schema::table('fuel_claims', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_id');
        });
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('address');
        });
    }
};
