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
            Schema::create('honor', function (Blueprint $table) {
                $table->id();
                $table->string('bulan')->nullable();
                $table->unsignedBigInteger('id_program_kerja');
                $table->unsignedBigInteger('id_employee');
                $table->string('ekstrakurikuler')->nullable();
                $table->float('fee')->nullable();
                $table->boolean('transport')->default(0);
                $table->text('catatan')->nullable();
                $table->timestamps();   
            });
        }

        /**
         * Reverse the migrations.
         */
        public function down(): void
        {
            Schema::dropIfExists('honor');
        }
    };
