<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Conversation;
use App\Models\Message;

class ConversationController extends Controller
{
    public function index(Request $request)
    {
        $userId = Auth::id();

        $conversations = Conversation::whereHas('participants', function ($q) use ($userId) {
            $q->where('user_id', $userId);
        });

        // ==============================
        // 🔍 SEARCH
        // ==============================
        if ($request->filled('search')) {
            $search = $request->input('search');

            $conversations->where(function ($q) use ($search, $userId) {
                $q->whereHas('participants.user', function ($q2) use ($search, $userId) {
                    $q2->where('name', 'like', "%{$search}%")
                    ->where('users.id', '!=', $userId);
                })
                ->orWhereHas('messages', function ($q2) use ($search) {
                    $q2->where('message', 'like', "%{$search}%");
                });
            });
        }
        if ($request->filled('filter')) {
            if ($request->filter == 'all') {
                
            } elseif ($request->filter == 'unread') {
                $conversations->whereHas('messages', function ($q) use ($userId) {
                    $q->where('is_read', false)
                    ->where('sender_id', '!=', $userId);
                });

            } elseif ($request->filter == 'sparring') {
                $conversations->whereHas('messages', function ($q) {
                    $q->whereNotNull('sparring_id')
                    ->whereHas('sparring.openSparringDatelist', function ($q2) {
                        $q2->whereDate('date', '>=', now());
                    });
                });
            }
        }

        $conversations = $conversations
            ->withCount([
                'messages as unread' => function ($q) use ($userId) {
                    $q->where('is_read', false)
                    ->where('sender_id', '!=', $userId);
                }
            ])

            ->with([
                'participants.user',
                'lastMessage'
            ])

            ->withMax('messages', 'created_at')
            ->orderByDesc('messages_max_created_at')

            ->get()

            ->map(function ($conversation) use ($userId) {

                $otherUser = $conversation->participants
                    ->pluck('user')
                    ->firstWhere('id', '!=', $userId);

                $lastMessage = $conversation->lastMessage;

                return [
                    'conversation_id' => $conversation->id,
                    'unread' => $conversation->unread,

                    'user' => [
                        'id' => $otherUser?->id,
                        'name' => $otherUser?->name,
                        'profile_image_url' => $otherUser?->profile_image_url,
                    ],

                    'last_message' => $lastMessage ? [
                        'type' => $lastMessage->type,
                        'is_mine' => $lastMessage->sender_id === $userId,
                        'message' => $lastMessage->message,
                        'sparring_id' => $lastMessage->sparring_id,
                        'created_at' => $lastMessage->created_at,

                        'preview' => $lastMessage->message
                            ? $lastMessage->message
                            : 'Sparring invitation' // 🔥 handle null message
                    ] : null,
                ];
            });

        return response()->json($conversations);
    }

    public function show(Request $request, $id)
    {
        $userId = Auth::id();

        $conversation = Conversation::where('id', $id)
            ->whereHas('participants', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->with(['participants.user', 'lastMessage'])
            ->firstOrFail();

        $otherUser = $conversation->participants
            ->pluck('user')
            ->firstWhere('id', '!=', $userId);

        $messages = Message::where('conversation_id', $conversation->id)
            ->with([
                'sender',
                'sparring.openSparring.level',
                'sparring.openSparring.city',
                'sparring.openSparring.sportType',
                'sparring.openSparring.user',
                'sparring.openSparringDatelist',
                'sparring.openSparring.venue',
                'sparring.openSparring.venue.firstImage'
            ])
            ->latest()
            ->get(); // 🔥 langsung ambil semua

        return response()->json([
            'conversation_id' => $conversation->id,
            'user' => [
                'id' => $otherUser->id,
                'name' => $otherUser->name,
                'profile_image_url' => $otherUser->profile_image_url,
                'last_seen' => $otherUser->last_seen
            ],
            'messages' => $messages->map(function ($msg) use ($userId) {
                return [
                    'id' => $msg->id,
                    'type' => $msg->type,
                    'is_read' => $msg->is_read,
                    'message' => $msg->message,
                    'is_mine' => $msg->sender_id === $userId,
                    'sender' => [
                        'id' => $msg->sender->id,
                        'name' => $msg->sender->name,
                        'profile_image_url' => $msg->sender->profile_image_url,
                    ],
                    'sparring' => $msg->sparring ? [
                        'id' => $msg->sparring->id,
                        'status' => $msg->sparring->status,
                        'sparring_date' => $msg->sparring->openSparringDatelist->date,
                        'level' => $msg->sparring->openSparring->level->level,
                        'sport_type' => $msg->sparring->openSparring->sportType,
                        'city' => [
                            'city' => $msg->sparring->openSparring->city->city,
                            'province' => $msg->sparring->openSparring->city->province
                        ],
                        'open_sparring' => [
                            'status' => $msg->sparring->openSparring->status,
                            'description' => $msg->sparring->openSparring->description,
                            'created_at' => $msg->sparring->openSparring->created_at,
                            'user_id' => $msg->sparring->openSparring->user_id,
                            'creator_name' => $msg->sparring->openSparring->user->name,
                            'email' => $msg->sparring->openSparring->user->email,
                            'bod' => $msg->sparring->openSparring->user->bod,
                            'profile_image' => $msg->sparring->openSparring->user->profile_image_url,
                        ],
                        'venue' => $msg->sparring->openSparring->venue_id
                        ? [
                            'id' => $msg->sparring->openSparring->venue->id,
                            'name' => $msg->sparring->openSparring->venue->name,
                            'address' => $msg->sparring->openSparring->venue->address,
                            'image' => optional($msg->sparring->openSparring->venue->firstImage)->image_url,
                        ]
                        : null,
                    ] : null,
                    'created_at' => $msg->created_at,
                ];
            })->values(),
        ]);
    }

    public function sendMessage(Request $request, $id)
    {
        $userId = Auth::id();

        $request->validate([
            'message' => 'required|string',
        ]);

        $conversation = Conversation::where('id', $id)
            ->whereHas('participants', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->with('participants.user')
            ->firstOrFail();

        $otherUser = $conversation->participants
            ->pluck('user')
            ->firstWhere('id', '!=', $userId);

        if (!$otherUser) {
            return response()->json([
                'message' => 'Cannot send message to conversation participant.'
            ], 404);
        }

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $userId,
            'type' => 'text',
            'message' => $request->input('message'),
        ]);

        event(new MessageSent($message, $otherUser->id));

        return response()->json([
            'message' => 'Message sent successfully',
            'data' => [
                'id' => $message->id,
                'conversation_id' => $message->conversation_id,
                'sender_id' => $message->sender_id,
                'type' => $message->type,
                'message' => $message->message,
                'is_read' => $message->is_read,
                'created_at' => $message->created_at,
            ],
        ], 201);
    }

    public function markAsRead($id)
    {
        $userId = Auth::id();

        $conversation = Conversation::where('id', $id)
            ->whereHas('participants', function ($q) use ($userId) {
                $q->where('user_id', $userId);
            })
            ->firstOrFail();

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $userId)
            ->where('is_read', false)
            ->update([
                'is_read' => true
            ]);

        return response()->noContent();
    }

}
