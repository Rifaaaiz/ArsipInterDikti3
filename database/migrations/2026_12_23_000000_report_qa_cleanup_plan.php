<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * Production only: print the QA cleanup plan (dry-run, nothing is changed) to the runtime log so
 * it can be reviewed before the cleanup itself is deployed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('production')) {
            return;
        }

        Artisan::call('simarsip:cleanup-qa');
        fwrite(STDERR, "[qa-cleanup dry-run]\n".Artisan::output());
    }

    public function down(): void
    {
        // Nothing to undo: the dry-run changes no data.
    }
};
