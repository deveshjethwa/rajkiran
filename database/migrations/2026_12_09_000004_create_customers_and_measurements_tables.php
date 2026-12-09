<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 20)->unique();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 20)->index();
            $table->string('whatsapp', 20)->nullable();
            $table->string('email')->nullable()->index();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('pincode', 10)->nullable();
            $table->date('birthday')->nullable();
            $table->date('anniversary')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('measurement_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('measurement_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('measurement_template_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->string('key', 60);
            $table->string('hint')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['measurement_template_id', 'key']);
        });

        Schema::create('measurements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('measurement_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('previous_measurement_id')->nullable()->constrained('measurements')->nullOnDelete();
            $table->string('title');
            $table->string('garment_type');
            $table->string('unit', 5)->default('in');
            $table->date('measured_on');
            $table->json('values');
            $table->text('notes')->nullable();
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['customer_id', 'garment_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('measurements');
        Schema::dropIfExists('measurement_fields');
        Schema::dropIfExists('measurement_templates');
        Schema::dropIfExists('customers');
    }
};
