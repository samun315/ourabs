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

];
