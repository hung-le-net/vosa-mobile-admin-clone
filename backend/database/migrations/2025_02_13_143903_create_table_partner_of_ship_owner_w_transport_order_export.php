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
        Schema::create('partner_of_ship_owner_w_transport_order_exports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_w_transport_order')->nullable();
            $table->foreign('id_w_transport_order', 'fk_partner_order')
                ->references('id')
                ->on('w_transport_orders')
                ->onDelete('cascade');
            $table->json('ids_ship_owner')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partner_of_ship_owner_w_transport_order_exports');
    }
};
