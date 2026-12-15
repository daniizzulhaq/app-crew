<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor identitas pelaut HPO-00001:
 * - pelamar langsung mendapat nomor saat diinput (kolom applicants.crew_no),
 * - nomor kru lama CRW-xxxxx diganti menjadi HPO-xxxxx (urutan sama),
 * - pelamar lama yang sudah jadi kru memakai nomor kru-nya, sisanya diberi nomor baru.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->string('crew_no', 20)->nullable()->unique()->after('id');
        });

        DB::table('crews')->where('crew_no', 'like', 'CRW-%')->orderBy('id')->get(['id', 'crew_no'])
            ->each(fn ($c) => DB::table('crews')->where('id', $c->id)->update(['crew_no' => 'HPO-'.substr($c->crew_no, 4)]));

        $crewNos = DB::table('crews')->pluck('crew_no', 'id');
        $last = (int) substr((string) DB::table('crews')->where('crew_no', 'like', 'HPO-%')->max('crew_no'), 4);

        DB::table('applicants')->orderBy('id')->get(['id', 'crew_id'])->each(function ($a) use ($crewNos, &$last) {
            $no = ($a->crew_id && isset($crewNos[$a->crew_id])) ? $crewNos[$a->crew_id] : 'HPO-'.str_pad((string) ++$last, 5, '0', STR_PAD_LEFT);
            DB::table('applicants')->where('id', $a->id)->update(['crew_no' => $no]);
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropUnique(['crew_no']);
            $table->dropColumn('crew_no');
        });

        DB::table('crews')->where('crew_no', 'like', 'HPO-%')->orderBy('id')->get(['id', 'crew_no'])
            ->each(fn ($c) => DB::table('crews')->where('id', $c->id)->update(['crew_no' => 'CRW-'.substr($c->crew_no, 4)]));
    }
};
