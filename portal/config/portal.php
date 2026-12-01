<?php

return [
    'limits' => [
        'reason_min_length' => (int) env('PORTAL_REASON_MIN_LENGTH', 10),
        'reason_max_length' => (int) env('PORTAL_REASON_MAX_LENGTH', 2000),
        'long_text_max_length' => (int) env('PORTAL_LONG_TEXT_MAX_LENGTH', 2000),
    ],

    /*
    | Central upload policy (change request item 4). Used by validation rules
    | and file-input `accept` attributes so every role can upload documents,
    | images, audio and video. Sizes are in kilobytes.
    */
    'uploads' => [
        'document_ext' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'rtf'],
        'image_ext'    => ['jpg', 'jpeg', 'png', 'webp', 'gif'],
        'audio_ext'    => ['mp3', 'wav', 'm4a', 'aac', 'ogg'],
        'video_ext'    => ['mp4', 'mov', 'webm', 'avi', 'mkv'],
        'max_kb'       => (int) env('PORTAL_UPLOAD_MAX_KB', 10240),         // standard documents / images
        'max_media_kb' => (int) env('PORTAL_UPLOAD_MAX_MEDIA_KB', 40960),   // audio / video / past-work evidence (must stay under the 50MB server request limit; raise PHP post_max_size / nginx client_max_body_size before increasing)
    ],
];
