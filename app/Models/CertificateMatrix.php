<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class CertificateMatrix extends Model
{
    protected $table = 'certificate_matrix';

    protected $fillable = ['rank_id', 'vessel_type_id', 'certificate_type_id'];

    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    public function vesselType(): BelongsTo
    {
        return $this->belongsTo(VesselType::class);
    }

    public function certificateType(): BelongsTo
    {
        return $this->belongsTo(CertificateType::class);
    }

    /** Sertifikat wajib untuk kombinasi rank + jenis kapal. */
    public static function requiredFor(int $rankId, int $vesselTypeId): Collection
    {
        return CertificateType::query()
            ->whereIn('id', static::where('rank_id', $rankId)->where('vessel_type_id', $vesselTypeId)->select('certificate_type_id'))
            ->orderBy('name')
            ->get();
    }
}
