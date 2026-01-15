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
        Schema::table('invoices', function (Blueprint $table) {
            // Add unique index on invoice_number and organization_id
            // This ensures invoice numbers are unique within each organization
            $table->unique(['invoice_number', 'organization_id'], 'invoices_number_org_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            // Drop the unique index
            $table->dropUnique('invoices_number_org_unique');
        });
    }
};
