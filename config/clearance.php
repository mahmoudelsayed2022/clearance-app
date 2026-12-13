<?php

return [
    /*
    | Send workflow notifications by email as well as in the app (bell).
    | Needs working MAIL_* settings. When false, only in-app notifications are kept.
    */
    'mail_notifications' => (bool) env('MAIL_NOTIFICATIONS', true),
];
