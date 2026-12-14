<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Mailer
    |--------------------------------------------------------------------------
    |
    | This option controls the default mailer that is used to send any email
    | messages sent by your application. Alternative mailers may be setup
    | and used as needed; however, this mailer will be used by default.
    |
    */

    'default' => env('MAIL_MAILER', 'smtp'),

    /*
    |--------------------------------------------------------------------------
    | Mailer Configurations
    |--------------------------------------------------------------------------
    |
    | Here you may configure all of the mailers used by your application plus
    | their respective settings. Several examples have been configured for
    | you and you are free to add your own as your application requires.
    |
    | Laravel supports a variety of mail "transport" drivers to be used while
    | sending an e-mail. You will specify which one you are using for your
    | mailers below. You are free to add additional mailers as required.
    |
    | Supported: "smtp", "sendmail", "mailgun", "ses",
    |            "postmark", "log", "array", "failover"
    |
    */

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => env('MAIL_HOST', 'smtp.mailgun.org'),
            'port' => env('MAIL_PORT', 587),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],
        'smtp_atencion' => [   // Nueva cuenta
            'transport' => 'smtp',
            'host' => env('MAIL_HOST_ATENCION', 'smtp.office365.com'),
            'port' => env('MAIL_PORT_ATENCION', 587),
            'encryption' => env('MAIL_ENCRYPTION_ATENCION', 'tls'),
            'username' => env('MAIL_USERNAME_ATENCION'),
            'password' => env('MAIL_PASSWORD_ATENCION'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        'smtp_atencion2' => [   // Nueva cuenta
            'transport' => 'smtp',
            'host' => env('MAIL_HOST_ATENCION2', 'smtp.office365.com'),
            'port' => env('MAIL_PORT_ATENCION2', 587),
            'encryption' => env('MAIL_ENCRYPTION_ATENCION2', 'tls'),
            'username' => env('MAIL_USERNAME_ATENCION2'),
            'password' => env('MAIL_PASSWORD_ATENCION2'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN2'),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'mailgun' => [
            'transport' => 'mailgun',
        ],

        'sendgrid' => [
            'transport' => 'sendgrid',
        ],

        'mandrill' => [
            'transport' => 'mandrill',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Global "From" Address
    |--------------------------------------------------------------------------
    |
    | You may wish for all e-mails sent by your application to be sent from
    | the same address. Here, you may specify a name and address that is
    | used globally for all e-mails that are sent by your application.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

    // Remitente de la cuenta de Atención al Ciudadano (mailer smtp_atencion), usado por la API de correo.
    'from_atencion' => [
        'address' => env('MAIL_FROM_ADDRESS_ATENCION'),
        'name' => env('MAIL_FROM_NAME_ATENCION'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Markdown Mail Settings
    |--------------------------------------------------------------------------
    |
    | If you are using Markdown based email rendering, you may configure your
    | theme and component paths here, allowing you to customize the design
    | of the emails. Or, you may simply stick with the Laravel defaults!
    |
    */

    'markdown' => [
        'theme' => 'default',

        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

];
