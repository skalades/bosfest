<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Models\GameMatch;
use App\Models\TicketBooking;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Support\Str;

class TicketBookingService
{
    public function __construct(
        protected AuditService $audit
    ) {}

    /**
     * Create a new physical ticket booking with unique BOS-XXXXXX code.
     *
     * @param  array<string, mixed>  $data
     */
    public function createBooking(Tournament $tournament, GameMatch $match, array $data, ?User $actor = null): TicketBooking
    {
        do {
            $code = 'BOS-'.strtoupper(Str::random(6)).'-'.random_int(100, 999);
        } while (TicketBooking::where('booking_code', $code)->exists());

        $booking = TicketBooking::create([
            'tournament_id' => $tournament->id,
            'match_id' => $match->id,
            'booking_code' => $code,
            'buyer_name' => trim((string) $data['buyer_name']),
            'buyer_contact' => trim((string) $data['buyer_contact']),
            'quantity' => max(1, min(20, (int) $data['quantity'])),
            'payment_method' => (string) $data['payment_method'],
            'payment_proof_path' => $data['payment_proof_path'] ?? null,
            'status' => ! empty($data['payment_proof_path'])
                ? TicketStatus::AWAITING_VERIFICATION
                : TicketStatus::AWAITING_PAYMENT,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit->log(
            "Booking tiket baru {$booking->booking_code} · Match #{$match->match_number} ({$booking->quantity} tiket)",
            $actor,
            $tournament,
            $booking
        );

        return $booking;
    }

    public function updateStatus(TicketBooking $booking, TicketStatus $status, ?User $actor = null): TicketBooking
    {
        $booking->update([
            'status' => $status,
            'verified_by' => in_array($status, [TicketStatus::VERIFIED, TicketStatus::READY_FOR_PICKUP, TicketStatus::PICKED_UP], true)
                ? ($actor?->id ?? $booking->verified_by)
                : $booking->verified_by,
            'picked_up_at' => $status === TicketStatus::PICKED_UP ? now() : $booking->picked_up_at,
        ]);

        $this->audit->log(
            "Status booking {$booking->booking_code} → {$status->label()}",
            $actor,
            $booking->tournament,
            $booking
        );

        return $booking->fresh();
    }
}
