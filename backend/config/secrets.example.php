<?php

// Copy this file to secrets.php and fill in the real values.
// secrets.php is ignored by git, so the keys and passwords never leave this server.
// Every computer / host has its own secrets.php (laptop, hosting...).

return [
    // Gemini API key from https://aistudio.google.com/apikey
    'gemini_api_key' => 'PUT-YOUR-KEY-HERE',

    // Database connection (on the hosting: the values shown in its control panel)
    'db_host' => '127.0.0.1',
    'db_port' => 3306,
    'db_name' => 'coins_app',
    'db_user' => 'root',
    'db_pass' => '',
];
