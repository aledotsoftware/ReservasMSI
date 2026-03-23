<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Reservation extends Model
{
    protected $fillable = [
        'customer_email',
        'people_count',
        'reservation_date',
        'start_time',
        'end_time',
        'location_id',
    ];

    protected $casts = [
        'reservation_date' => 'date:Y-m-d',
    ];

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function tables(): BelongsToMany
    {
        return $this->belongsToMany(Table::class, 'reservation_table')
            ->withTimestamps();
    }
}
