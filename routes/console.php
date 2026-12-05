<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('salonhub:purge-expired-reservations')->everyFiveMinutes();
