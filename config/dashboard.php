<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Role IDs
    |--------------------------------------------------------------------------
    */
    'distributor_role_id' => (int) env('DISTRIBUTOR_ROLE_ID', 2),
    'sub_distributor_role_id' => (int) env('SUB_DISTRIBUTOR_ROLE_ID', 3),

    /*
    |--------------------------------------------------------------------------
    | Transferred Today window
    |--------------------------------------------------------------------------
    |
    | Sum transfers from yesterday START time through today END time.
    | Example: yesterday 22:00:01 → today 09:59:59
    |
    */
    'transferred_today_start' => env('TRANSFERRED_TODAY_START', '22:00:01'),
    'transferred_today_end' => env('TRANSFERRED_TODAY_END', '09:59:59'),
    'transferred_today_timezone' => env('TRANSFERRED_TODAY_TIMEZONE', 'Asia/Dhaka'),

    /*
    |--------------------------------------------------------------------------
    | Daily amount window
    |--------------------------------------------------------------------------
    |
    | The business day starts at 22:00:01 and ends at 21:59:59 the next day.
    | Example before 22:00:01: yesterday 22:00:01 → today 21:59:59.
    |
    */
    'daily_start_time' => env('DAILY_START_TIME', '22:00:01'),
    'daily_end_time' => env('DAILY_END_TIME', '21:59:59'),

    /*
    |--------------------------------------------------------------------------
    | Weekly amount window
    |--------------------------------------------------------------------------
    |
    | Thursday 22:00:01 through the following Thursday 21:59:59.
    | The next cycle starts Thursday 22:00:01.
    |
    */
    'weekly_start_day' => (int) env('WEEKLY_START_DAY', 4),
    'weekly_start_time' => env('WEEKLY_START_TIME', '22:00:01'),
    'weekly_end_time' => env('WEEKLY_END_TIME', '21:59:59'),

];
