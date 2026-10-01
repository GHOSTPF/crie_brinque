<?php

use Illuminate\Support\Facades\Schedule;

// Remove tokens de API expirados diariamente.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
