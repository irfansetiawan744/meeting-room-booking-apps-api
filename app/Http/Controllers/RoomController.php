<?php

namespace App\Http\Controllers;

use App\Models\MeetingRoom;
use App\Models\Booking;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;


class RoomController extends Controller
{
    public function index()
    {
        return response()->json(MeetingRoom::latest()->get());
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'capacity' => 'required|integer|min:1',
            'facilities' => 'nullable|string',
        ]);

        $room = MeetingRoom::create([
            'name' => $request->name,
            'capacity' => $request->capacity,
            'facilities' => $request->facilities,
        ]);

        return response()->json($room, 201);
    }

    public function show(MeetingRoom $room)
    {
        return response()->json($room);
    }

    public function update(Request $request, MeetingRoom $room)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:100',
            'capacity' => 'sometimes|required|integer|min:1',
            'facilities' => 'nullable|string',
        ]);

        $room->update($request->only(['name', 'capacity', 'facilities']));

        return response()->json($room);
    }

    public function destroy(MeetingRoom $room)
    {
        $room->delete();
        return response()->json(['message' => 'Room deleted']);
    }

    public function availability(Request $request, MeetingRoom $room)
    {
    // date wajib
    $request->validate([
        'date' => 'required|date_format:Y-m-d',
        'slot' => 'nullable|in:30,60'
    ]);

    $date = $request->date;
    $slotMinutes = (int) ($request->slot ?? 60); // default 60 menit

    // jam operasional (kamu bisa ubah)
    $startDay = Carbon::createFromFormat('Y-m-d H:i', $date . ' 08:00');
    $endDay   = Carbon::createFromFormat('Y-m-d H:i', $date . ' 17:00');

    // ambil semua booking APPROVED di tanggal tersebut
    $bookings = Booking::where('meeting_room_id', $room->id)
        ->where('status', 'approved')
        ->whereDate('start_time', $date)
        ->orderBy('start_time')
        ->get(['id', 'start_time', 'end_time']);

    // generate slots
    $slots = [];
    $cursor = $startDay->copy();

    while ($cursor < $endDay) {
        $slotStart = $cursor->copy();
        $slotEnd   = $cursor->copy()->addMinutes($slotMinutes);

        if ($slotEnd > $endDay) break;

        // cek apakah slot bentrok booking approved
        $isBooked = $bookings->contains(function ($b) use ($slotStart, $slotEnd) {
            return Carbon::parse($b->start_time) < $slotEnd
                && Carbon::parse($b->end_time) > $slotStart;
        });

        $slots[] = [
            'start'  => $slotStart->format('H:i'),
            'end'    => $slotEnd->format('H:i'),
            'status' => $isBooked ? 'booked' : 'available'
        ];

        $cursor->addMinutes($slotMinutes);
    }

    return response()->json([
        'room_id' => $room->id,
        'date'    => $date,
        'slot'    => $slotMinutes,
        'slots'   => $slots
    ]);
    }

    public function uploadImage(Request $request, MeetingRoom $room)
{
    $request->validate([
        'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048' // max 2MB
    ]);

    // hapus gambar lama kalau ada
    if ($room->image && Storage::disk('public')->exists($room->image)) {
        Storage::disk('public')->delete($room->image);
    }

    // simpan gambar baru
    $path = $request->file('image')->store('rooms', 'public');

    // simpan path ke DB
    $room->image = $path;
    $room->save();

    return response()->json([
        'message' => 'Image uploaded successfully',
        'image_url' => asset('storage/' . $path),
        'room' => $room
    ], 200);
}

public function deleteImage(MeetingRoom $room)
{
    // kalau memang ada file image tersimpan
    if ($room->image && Storage::disk('public')->exists($room->image)) {
        Storage::disk('public')->delete($room->image);
    }

    // kosongkan field image di DB
    $room->image = null;
    $room->save();

    return response()->json([
        'message' => 'Room image deleted successfully',
        'room' => $room
    ], 200);
}



}
