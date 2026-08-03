<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('report_process', function (Blueprint $table): void {
            $table->bigIncrements('rp_id');
            $table->integer('rp_pid');
            $table->timestamp('rp_start_datetime');
            // Время выполнения в секундах, заполняется после завершения процесса.
            $table->decimal('rp_exec_time', 10, 3)->nullable();
            $table->unsignedSmallInteger('ps_id');
            $table->string('rp_file_save_path')->nullable();

            $table->foreign('ps_id')
                ->references('ps_id')
                ->on('process_status')
                ->restrictOnDelete();

            $table->index('rp_start_datetime');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_process');
    }
};
