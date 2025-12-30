<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('management_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fiscal_year_id')->constrained()->cascadeOnDelete();

            // Allmänt om verksamheten (General business info)
            $table->text('business_description')->nullable();

            // Väsentliga händelser under året (Important events)
            $table->text('significant_events')->nullable();

            // Förväntad framtida utveckling (Expected future development)
            $table->text('future_outlook')->nullable();

            // Ägarstruktur (Ownership)
            $table->text('ownership_structure')->nullable();

            // Antal anställda (Number of employees)
            $table->integer('number_of_employees')->nullable();
            $table->decimal('average_employees', 10, 1)->nullable();

            // Resultatdisposition (Appropriation of profit)
            $table->text('profit_appropriation')->nullable();

            // Övriga upplysningar (Other disclosures)
            $table->text('other_disclosures')->nullable();

            $table->timestamps();

            $table->unique(['organization_id', 'fiscal_year_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('management_reports');
    }
};
