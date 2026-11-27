<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        try {
            Schema::ensureVectorExtensionExists();
        } catch (Throwable) {
            // Installation may be forbidden by the host's DB role; the health
            // endpoint reports the gap instead of breaking unrelated tables.
        }
    }

    public function down(): void
    {
        // Intentionally left intact: dropping the extension would destroy
        // vector columns owned by other parts of the application.
    }
};
