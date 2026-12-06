<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'tournament_id',
        'match_id',
        'booking_code',
        'buyer_name',
        'buyer_contact',
        'quantity',
        'payment_method',
        'payment_proof_path',
        'status',
        'notes',
        'verified_by',
        'picked_up_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'picked_up_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function paymentProofUrl(): ?string
    {
        if (! $this->payment_proof_path) {
            return null;
        }

        return route('admin.tickets.proof', $this);
    }
}
