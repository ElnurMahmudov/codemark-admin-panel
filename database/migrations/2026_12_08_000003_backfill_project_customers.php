<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $customersByName = DB::table('customer_logos')->get(['id', 'name'])
            ->groupBy(fn ($customer) => trim($customer->name));

        DB::table('projects')->whereNull('customer_logo_id')->select(['id', 'client'])
            ->chunkById(500, function ($projects) use ($customersByName) {
                foreach ($projects as $project) {
                    $matches = $customersByName->get(trim($project->client));

                    if ($matches?->count() === 1) {
                        DB::table('projects')->where('id', $project->id)->whereNull('customer_logo_id')
                            ->update(['customer_logo_id' => $matches->first()->id]);
                    }
                }
            });
    }

    public function down(): void
    {
        // The relationship may have been edited by an administrator after the backfill.
    }
};
