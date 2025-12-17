<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Models\ChatMessage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Determine chat partner label for header
        if ($user->role === 'admin') {
            $partner = User::where('role', 'user')->first();

            // Admin sees messages with all users
            $messages = ChatMessage::with(['sender', 'receiver'])
                ->where('sender_id', $user->id)
                ->orWhere('receiver_id', $user->id)
                ->orderBy('created_at')
                ->get();
        } else {
            $partner = User::where('role', 'admin')->first();

            // Normal user only sees their own conversation with admin
            $messages = ChatMessage::with(['sender', 'receiver'])
                ->where(function ($q) use ($user, $partner) {
                    $q->where('sender_id', $user->id)
                        ->where('receiver_id', $partner->id);
                })
                ->orWhere(function ($q) use ($user, $partner) {
                    $q->where('sender_id', $partner->id)
                        ->where('receiver_id', $user->id);
                })
                ->orderBy('created_at')
                ->get();
        }

        return view('chat.index', [
            'messages' => $messages,
            'partner' => $partner,
        ]);
    }

    public function send(Request $request)
    {
        $request->validate([
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $user = Auth::user();

        if ($user->role === 'admin') {
            $receiver = User::where('role', 'user')->first();
        } else {
            $receiver = User::where('role', 'admin')->first();
        }

        $message = ChatMessage::create([
            'sender_id' => $user->id,
            'receiver_id' => $receiver->id,
            'message' => $request->input('message'),
        ]);

        $message->load('sender', 'receiver');

        broadcast(new MessageSent($message))->toOthers();

        return response()->json([
            'status' => 'ok',
            'message' => [
                'id' => $message->id,
                'sender_id' => $message->sender_id,
                'receiver_id' => $message->receiver_id,
                'message' => $message->message,
                'sender_name' => $message->sender->name,
                'created_at' => $message->created_at->toDateTimeString(),
            ],
        ]);
    }
}


