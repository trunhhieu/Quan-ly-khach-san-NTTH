<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $table = 'rooms';
    protected $primaryKey = 'Id';
    public $timestamps = false;

    protected $fillable = [
        'RoomNumber',
        'RoomType',
        'RoomTier',
        'Address',
        'Location',
        'HasBalcony',
        'Status',
    ];

    protected function casts(): array
    {
        return [
            'HasBalcony' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'RoomId', 'Id');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('Status', 'Available');
    }
}
