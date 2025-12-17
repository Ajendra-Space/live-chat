<?php

namespace App\Broadcasting;

use App\Models\User;

class ChatChannel
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user): array|bool
    {
        // Allow only logged-in users (admin or user) to join the chat channel
        return in_array($user->role, ['admin', 'user']);
    }
}
