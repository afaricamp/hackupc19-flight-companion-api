<?php

use Illuminate\Support\Facades\Schedule;

// Deletes expired boarding passes (BoardingPass::prunable()).
Schedule::command('model:prune')->daily();
