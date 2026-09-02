<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Sparring;
use Illuminate\Support\Facades\DB;
use App\Models\OpenSparringDatelist;
use App\Models\OpenSparring;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;

class SparringController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 12);

        $query = OpenSparring::where('status', 'Open')
            ->with([
                'user',
                'sportType',
                'city',
                'datelist',
                'sparring',
                'level',

                // 🔥 ini bagian penting
                'venue' => function ($q) {
                    $q->select('id', 'name', 'address')
                    ->with('firstImage')
                    ->withMin('court as min_price', 'price')
                    ->withMax('court as max_price', 'price');
                }
            ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('description', 'LIKE', "%{$search}%")
                ->orWhereHas('user', function ($q2) use ($search) {
                    $q2->where('name', 'LIKE', "%{$search}%");
                });
            });
        }

        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        }

        if ($request->filled('sport_type_id')) {
            $query->where('sport_type_id', $request->sport_type_id);
        }

        if ($request->filled('venue_id')) {
            $query->where('venue_id', $request->venue_id);
        }

        if ($request->filled('level_id')) {
            $query->where('level_id', $request->level_id);
        }

        $query->latest();

        $openSparrings = $query->paginate($perPage);

        return response()->json($openSparrings);
    }


    public function selectDate(Request $request)
    {
        $request->validate([
            'open_sparring_id' => 'required|exists:open_sparrings,id',
            'datelist_id' => 'required|exists:open_sparring_datelists,id',
        ]);

        return DB::transaction(function () use ($request) {
            $userId = Auth::id();

            $selectedDate = OpenSparringDatelist::where('id', $request->datelist_id)
                ->where('open_sparring_id', $request->open_sparring_id)
                ->firstOrFail();

            $openSparring = OpenSparring::findOrFail($request->open_sparring_id);

            // ❗ ga boleh join punya sendiri
            if ($openSparring->user_id === $userId) {
                return response()->json([
                    'message' => 'You cannot join your own sparring'
                ], 400);
            }

            if ($openSparring->status === 'Closed') {
                return response()->json([
                    'message' => 'Sparring already closed'
                ], 400);
            }

            // ✅ create sparring
            $sparring = Sparring::create([
                'open_sparring_id' => $openSparring->id,
                'user_id' => $userId,
                'open_sparring_datelist_id' => $selectedDate->id,
                'status' => 'Pending'
            ]);

            // ✅ delete datelist lain
            OpenSparringDatelist::where('open_sparring_id', $openSparring->id)
                ->where('id', '!=', $selectedDate->id)
                ->delete();

            // ✅ close sparring
            $openSparring->update([
                'status' => 'Closed'
            ]);

            /*
            |--------------------------------------------------------------------------
            | 🔥 NEW: CHAT FLOW
            |--------------------------------------------------------------------------
            */

            $userA = $openSparring->user_id;
            $userB = $userId;

            // 🔍 cari conversation existing
            $conversation = Conversation::whereHas('participants', function ($q) use ($userA) {
                    $q->where('user_id', $userA);
                })
                ->whereHas('participants', function ($q) use ($userB) {
                    $q->where('user_id', $userB);
                })
                ->first();

            // ➕ kalau belum ada → create
            if (!$conversation) {
                $conversation = Conversation::create();

                ConversationParticipant::insert([
                    ['conversation_id' => $conversation->id, 'user_id' => $userA],
                    ['conversation_id' => $conversation->id, 'user_id' => $userB],
                ]);
            }

            // 💬 kirim system message
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $userB,
                'type' => 'sparring_invitation',
                'sparring_id' => $sparring->id,
                'message' => null
            ]);

            return response()->json([
                'message' => 'Date selected successfully',
                'data' => $sparring,
                'conversation_id' => $conversation->id
            ]);
        });
    }

    public function confirmSparring(Request $request)
    {
        $request->validate([
            'sparring_id' => 'required|exists:sparrings,id',
        ]);

        $sparring = Sparring::findOrFail($request->sparring_id);

        if ($sparring->status === 'Accepted') {
            return response()->json([
                'success' => true,
                'message' => 'Sparring already accepted',
                'data' => $sparring,
            ]);
        }

        $sparring->update([
            'status' => 'Accepted',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Sparring accepted successfully',
            'data' => $sparring->fresh(),
        ]);
    }
}
