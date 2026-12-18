<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/* Private Pusher channels. Each person listens only to their own channel. */
Broadcast::channel('user.{id}', fn (User $user, int $id) => $user->id === $id && ! $user->isSuspended());
