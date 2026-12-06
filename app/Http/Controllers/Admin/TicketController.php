<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketStatus;
use App\Http\Controllers\Controller;
use App\Models\GameMatch;
use App\Models\TicketBooking;
use App\Models\Tournament;
use App\Services\TicketBookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TicketController extends Controller
{
    public function index(Request $request): View
    {
        $tournament = Tournament::current();
        $search = trim((string) $request->query('q', ''));
        $statusFilter = (string) $request->query('status', '');

        $bookings = $tournament
            ? $tournament->ticketBookings()
                ->with(['match.homeTeam', 'match.awayTeam'])
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('booking_code', 'like', "%{$search}%")
                            ->orWhere('buyer_name', 'like', "%{$search}%")
                            ->orWhere('buyer_contact', 'like', "%{$search}%");
                    });
                })
                ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
                ->paginate(20)
                ->withQueryString()
            : collect();

        $matches = $tournament ? $tournament->matches()->with(['homeTeam', 'awayTeam'])->get() : collect();

        return view('admin.tickets', [
            'tournament' => $tournament,
            'bookings' => $bookings,
            'matches' => $matches,
            'statuses' => TicketStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function store(Request $request, TicketBookingService $service): RedirectResponse
    {
        $validated = $request->validate([
            'buyer_name' => ['required', 'string', 'max:120'],
            'buyer_contact' => ['required', 'string', 'max:60'],
            'match_id' => ['required', 'integer', 'exists:matches,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'payment_method' => ['required', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $tournament = Tournament::current();
        if (! $tournament) {
            return back()->withErrors(['match_id' => 'Turnamen aktif belum tersedia.']);
        }

        $match = GameMatch::where('tournament_id', $tournament->id)->findOrFail($validated['match_id']);

        $booking = $service->createBooking($tournament, $match, $validated, $request->user());

        return redirect()->route('admin.tickets')
            ->with('toast', "Booking {$booking->booking_code} tersimpan. Tiket fisik diambil pada hari H.");
    }

    public function updateStatus(Request $request, TicketBooking $booking, TicketBookingService $service): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::enum(TicketStatus::class)],
        ]);

        $status = TicketStatus::from($validated['status']);
        $service->updateStatus($booking, $status, $request->user());

        return back()->with('toast', "Status booking {$booking->booking_code} diubah menjadi {$status->label()}.");
    }

    public function paymentProof(TicketBooking $booking): StreamedResponse
    {
        $path = $booking->payment_proof_path;
        if (! $path) {
            abort(404);
        }

        // Serve from private 'local' disk primarily, with legacy fallback to 'public' disk for pre-existing records.
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->response($path);
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->response($path);
        }

        abort(404);
    }
}
