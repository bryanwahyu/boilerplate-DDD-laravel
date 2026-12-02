<?php

use Illuminate\Support\Facades\Schedule;

// Remove expired / revoked Passport tokens and auth codes once a day.
Schedule::command('passport:purge')->daily()->onOneServer();
