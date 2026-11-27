<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Chef Role
    |--------------------------------------------------------------------------
    |
    | Accounts whose email is listed here may log in as Chef. Only Chef accounts
    | can open the Chef room and act on rings they are assigned to.
    |
    */

    'emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CHEF_EMAILS', ''))
    ))),

];
