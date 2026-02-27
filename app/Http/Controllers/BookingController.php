<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        return Booking::with(['user', 'room'])
            ->latest()
            ->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'meeting_room_id' => 'required|exists:meeting_rooms,id',
            'start_time' => 'required|date',
            'end_time' => 'required|date|after:start_time',
            'notes' => 'nullable|string'
        ]);

        $roomId = $request->meeting_room_id;
        $start  = $request->start_time;
        $end    = $request->end_time;

        // ✅ cek overlap yang benar (rumus standar)
        $exists = Booking::where('meeting_room_id', $roomId)
            ->where('status', 'approved')
            ->where(function ($q) use ($start, $end) {
                $q->where('start_time', '<', $end)
                  ->where('end_time', '>', $start);
            })
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Room already booked'
            ], 409);
        }

        $booking = Booking::create([
            'user_id' => $request->user()->id,
            'meeting_room_id' => $roomId,
            'start_time' => $start,
            'end_time' => $end,
            'notes' => $request->notes,
            'status' => 'pending'
        ]);

        return response()->json($booking, 201);
    }

    public function approve($id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'Booking already processed'
            ], 400);
        }

        // ✅ cek overlap saat approve (penting)
        $conflict = Booking::where('meeting_room_id', $booking->meeting_room_id)
            ->where('status', 'approved')
            ->where('id', '!=', $booking->id)
            ->where(function ($q) use ($booking) {
                $q->where('start_time', '<', $booking->end_time)
                  ->where('end_time', '>', $booking->start_time);
            })
            ->exists();

        if ($conflict) {
            return response()->json([
                'message' => 'Cannot approve: room already booked at that time'
            ], 409);
        }

        $booking->status = 'approved';
        $booking->save();

        return response()->json([
            'message' => 'Booking approved',
            'booking' => $booking
        ]);
    }

    public function decline($id)
    {
        $booking = Booking::findOrFail($id);

        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'Booking already processed'
            ], 400);
        }

        $booking->status = 'declined';
        $booking->save();

        return response()->json([
            'message' => 'Booking declined',
            'booking' => $booking
        ]);
    }

    public function myBookings(Request $request)
    {
        return Booking::with('room')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();
    }
}
