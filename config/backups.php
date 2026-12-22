<?php

return [
    'local_path' => env('BACKUP_LOCAL_PATH', storage_path('app/backups')),
    'offsite_path' => env('BACKUP_OFFSITE_PATH'),
    'passphrase' => env('BACKUP_ENCRYPTION_PASSPHRASE'),
    'alert_email' => env('BACKUP_ALERT_EMAIL'),
    'retention_months' => (int) env('BACKUP_RETENTION_MONTHS', 6),
    'gpg_binary' => env('BACKUP_GPG_BINARY', 'gpg'),
    'tar_binary' => env('BACKUP_TAR_BINARY', 'tar'),
    'mysqldump_binary' => env('BACKUP_MYSQLDUMP_BINARY', 'mysqldump'),
];
