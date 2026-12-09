<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Llaves criptográficas Ed25519 para firma y verificación de códigos QR
    |--------------------------------------------------------------------------
    | Acepta llaves raw en base64 (32 bytes pública, 32 o 64 bytes privada)
    | o en formato PEM PKCS#8 / SubjectPublicKeyInfo.
    */
    'qr_private_key' => env('PARTICIPACION_QR_PRIVATE_KEY'),
    'qr_public_key' => env('PARTICIPACION_QR_PUBLIC_KEY'),

    /*
    |--------------------------------------------------------------------------
    | Prefijo de folio interno (ej. HMX-2026-SEC1563-00001)
    |--------------------------------------------------------------------------
    */
    'folio_prefix' => env('PARTICIPACION_FOLIO_PREFIX', 'HMX'),

    /*
    |--------------------------------------------------------------------------
    | Cola dedicada para despacho de notificaciones (SLA < 5 s)
    |--------------------------------------------------------------------------
    */
    'notifications_queue' => env('PARTICIPACION_NOTIFICATIONS_QUEUE', 'notifications'),

    /*
    |--------------------------------------------------------------------------
    | Paginación de sincronización delta del padrón móvil
    |--------------------------------------------------------------------------
    */
    'padron_sync_per_page' => (int) env('PARTICIPACION_PADRON_SYNC_PER_PAGE', 200),

    'fcm_project_id' => env('PARTICIPACION_FCM_PROJECT_ID'),
    'fcm_credentials' => env('PARTICIPACION_FCM_CREDENTIALS', env('GOOGLE_APPLICATION_CREDENTIALS')),
    'fcm_timeout' => (int) env('PARTICIPACION_FCM_TIMEOUT', 10),
    'fcm_android_channel_id' => env('PARTICIPACION_FCM_ANDROID_CHANNEL_ID', 'participacion-solicitudes'),

    'citizen_notification_channels' => array_values(array_filter(array_map(
        static fn (string $channel): string => strtoupper(trim($channel)),
        explode(',', (string) env('PARTICIPACION_CITIZEN_NOTIFICATION_CHANNELS', '')),
    ))),

    'twilio' => [
        'account_sid' => env('PARTICIPACION_TWILIO_ACCOUNT_SID'),
        'auth_token' => env('PARTICIPACION_TWILIO_AUTH_TOKEN'),
        'sms_from' => env('PARTICIPACION_TWILIO_SMS_FROM'),
        'whatsapp_from' => env('PARTICIPACION_TWILIO_WHATSAPP_FROM'),
        'whatsapp_content_sid' => env('PARTICIPACION_TWILIO_WHATSAPP_CONTENT_SID'),
        'whatsapp_status_content_sid' => env('PARTICIPACION_TWILIO_WHATSAPP_STATUS_CONTENT_SID'),
        'default_country_code' => env('PARTICIPACION_TWILIO_DEFAULT_COUNTRY_CODE', '+52'),
        'timeout' => (int) env('PARTICIPACION_TWILIO_TIMEOUT', 10),
    ],
];
