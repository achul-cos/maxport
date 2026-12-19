<?php

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('conversations.{conversation}', fn (User $user, Conversation $conversation) => $conversation->hasParticipant($user));

Broadcast::channel('users.{id}', fn (User $user, int $id) => $user->id === $id);
