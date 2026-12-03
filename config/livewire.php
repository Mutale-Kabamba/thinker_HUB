<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Temporary file uploads
    |--------------------------------------------------------------------------
    | Raise Livewire's temporary upload validation cap so video lessons and
    | SCORM/xAPI ZIP packages up to 64 MB succeed. Ensure php.ini (and
    | public/.user.ini on PHP-FPM) sets upload_max_filesize >= 64M and
    | post_max_size >= 72M.
    */
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TMP_DISK', 'local'),
        'rules' => 'required|file|max:65536',
    ],
    'navigate' => [
    'show_progress_bar' => true,
],
];
