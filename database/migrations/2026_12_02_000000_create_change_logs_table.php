<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function getConnection()
    {
        return config('changelog.connection') ?: parent::getConnection();
    }

    public function up(): void
    {
        $table = config('changelog.table', 'change_logs');
        $schema = Schema::connection($this->getConnection());

        // Aman untuk sistem yang sebelumnya sudah punya tabel ini.
        if ($schema->hasTable($table)) {
            return;
        }

        $schema->create($table, function (Blueprint $table) {
            $table->id();
            $table->string('system_name', 100);
            $table->string('type', 20);                       // fix | feature | update
            $table->string('source', 20)->default('manual');  // manual | agent
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('commit_hash', 40)->nullable();
            $table->string('branch')->nullable();
            $table->string('author_name')->nullable();
            $table->string('author_email')->nullable();
            $table->json('files')->nullable();
            $table->unsignedInteger('insertions')->default(0);
            $table->unsignedInteger('deletions')->default(0);
            $table->timestamp('committed_at')->nullable();
            $table->timestamps();

            $table->unique(['system_name', 'commit_hash']);
            $table->index(['type', 'source']);
            $table->index('committed_at');
        });
    }

    public function down(): void
    {
        Schema::connection($this->getConnection())
            ->dropIfExists(config('changelog.table', 'change_logs'));
    }
};
