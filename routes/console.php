<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pos:summarize')->hourly()->withoutOverlapping()->onOneServer();
