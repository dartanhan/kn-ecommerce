<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('document', 20)->nullable()->after('phone');
            $table->string('address_zip', 12)->nullable()->after('document');
            $table->string('address_street')->nullable()->after('address_zip');
            $table->string('address_number', 30)->nullable()->after('address_street');
            $table->string('address_complement', 120)->nullable()->after('address_number');
            $table->string('address_neighborhood', 120)->nullable()->after('address_complement');
            $table->string('address_city', 120)->nullable()->after('address_neighborhood');
            $table->string('address_state', 4)->nullable()->after('address_city');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'document',
                'address_zip',
                'address_street',
                'address_number',
                'address_complement',
                'address_neighborhood',
                'address_city',
                'address_state',
            ]);
        });
    }
};
