<?php

return [
    'cooldown_days' => (int) env('INVOICE_REMINDER_COOLDOWN_DAYS', 7),
    'daily_limit' => (int) env('INVOICE_REMINDER_DAILY_LIMIT', 25),
];
