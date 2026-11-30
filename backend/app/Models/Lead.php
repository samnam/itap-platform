<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Lead extends Model
{
    use HasFactory;
    protected $fillable = [
        'card_id', 
        'name', 
        'email', 
        'phone', 
        'company', 
        'notes',
        'latitude',
        'longitude',
        'connected_with', 
        'connected_email'  
    ];

    /**
     * The card this lead belongs to.
     */
    public function card()
    {
        return $this->belongsTo(Card::class);
    }

    /**
     * Scope: filter leads by proximity to a point, sorted by distance.
     */
    public function scopeNearby(Builder $query, float $lat, float $lng, float $radiusKm = 10): Builder
    {
        $deltaLat = $radiusKm / 111.0;
        $deltaLng = $radiusKm / (111.0 * cos(deg2rad($lat)));

        return $query
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$lat - $deltaLat, $lat + $deltaLat])
            ->whereBetween('longitude', [$lng - $deltaLng, $lng + $deltaLng])
            ->select('leads.*', DB::raw("ST_Distance_Sphere(POINT(longitude, latitude), POINT(?, ?)) / 1000 AS dist_km"))
            ->addBinding([$lng, $lat], 'select')
            ->orderBy('dist_km');
    }
}
