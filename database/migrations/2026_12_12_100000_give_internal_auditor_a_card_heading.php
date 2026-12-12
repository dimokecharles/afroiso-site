<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** The home page cards and the footer list courses that have a code, so the Internal Auditor course needs one. Only set while it is empty, so an admin edit is kept. */
    public function up(): void
    {
        DB::table('courses')->where('slug', 'internal-auditor')->whereNull('code')->update(['code' => 'Internal Auditor']);
    }

    public function down(): void
    {
        DB::table('courses')->where('slug', 'internal-auditor')->where('code', 'Internal Auditor')->update(['code' => null]);
    }
};
