<?php

return [
    'path' => storage_path('app/backups'),
    // Keep this key securely outside the backup archive; it is required for recovery.
    'password' => env('BACKUP_PASSWORD', env('APP_KEY')),
];
