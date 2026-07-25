<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingRequest extends Model
{
    use HasFactory;

    public const TYPE_FULL_HOUSE = 'full_house';
    public const TYPE_ROOM = 'room';

    public const MEAL_SELF_CATERING = 'self_catering';
    public const MEAL_RESTAURANT = 'restaurant';
    public const MEAL_MIXED = 'mixed';

    public const STATUS_PENDING = 'pending';
    public const STATUS_CONFIRMED = 'confirmed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'booking_number',
        'apartment_house_id',
        'booking_type',
        'rooms_requested',
        'check_in',
        'check_out',
        'nights',
        'adults',
        'children',
        'guest_name',
        'email',
        'phone',
        'country',
        'arrival_time',
        'meal_plan',
        'meals',
        'services',
        'special_requests',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'rooms_requested' => 'integer',
            'check_in' => 'date:Y-m-d',
            'check_out' => 'date:Y-m-d',
            'nights' => 'integer',
            'adults' => 'integer',
            'children' => 'integer',
            'meals' => 'array',
            'services' => 'array',
        ];
    }

    public function apartmentHouse(): BelongsTo
    {
        return $this->belongsTo(ApartmentHouse::class);
    }
}