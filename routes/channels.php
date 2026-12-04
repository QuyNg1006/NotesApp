<?php
use Illuminate\Support\Facades\Broadcast;
Broadcast::channel('notes.user.{id}', fn ($user,$id) => (string)$user->id === (string)$id);
