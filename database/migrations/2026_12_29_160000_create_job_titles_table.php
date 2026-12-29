<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Job titles used to be typed by hand for every person. Now there is one list to choose from,
     * so a title is always spelled the same way and people can be filtered by it.
     */
    public function up(): void
    {
        Schema::create('job_titles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            // A title that someone still has cannot be deleted.
            $table->foreignId('job_title_id')->nullable()->after('job_title')->constrained()->restrictOnDelete();
        });

        // Keep the titles that people already have.
        foreach (DB::table('users')->whereNotNull('job_title')->distinct()->pluck('job_title') as $name) {
            $id = DB::table('job_titles')->insertGetId(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('users')->where('job_title', $name)->update(['job_title_id' => $id]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('job_title');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('job_title', 100)->nullable()->after('phone');
        });

        foreach (DB::table('job_titles')->get() as $title) {
            DB::table('users')->where('job_title_id', $title->id)->update(['job_title' => $title->name]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_title_id');
        });

        Schema::dropIfExists('job_titles');
    }
};
