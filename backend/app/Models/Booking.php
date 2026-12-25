<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    protected $table = 'bookings';
    protected $primaryKey = 'Id';
    public $timestamps = false;

    protected $fillable = [
        'UserId',
        'RoomId',
        'ContactName',
        'ContactEmail',
        'ContactPhone',
        'CheckInDate',
        'CheckOutDate',
        'TotalAmount',
        'BookingStatus',
        'PaymentStatus',
        'BookedAt',
        'CheckedInAt',
        'CheckedOutAt',
    ];

    protected function casts(): array
    {
        return [
            'TotalAmount' => 'decimal:2',
            'CheckInDate' => 'date',
            'CheckOutDate' => 'date',
            'BookedAt' => 'datetime',
            'CheckedInAt' => 'datetime',
            'CheckedOutAt' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'RoomId', 'Id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'UserId', 'Id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('BookingStatus', '<>', 'Cancelled');
    }
}
