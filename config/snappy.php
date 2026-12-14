<?php
return [
    /*
    |--------------------------------------------------------------------------
    | Snappy PDF / Image Configuration
    |--------------------------------------------------------------------------
    |
    | This option contains settings for PDF generation.
    |
    | Enabled:
    |
    |    Whether to load PDF / Image generation.
    |
    | Binary:
    |
    |    The file path of the wkhtmltopdf / wkhtmltoimage executable.
    |
    | Timout:
    |
    |    The amount of time to wait (in seconds) before PDF / Image generation is stopped.
    |    Setting this to false disables the timeout (unlimited processing time).
    |
    | Options:
    |
    |    The wkhtmltopdf command options. These are passed directly to wkhtmltopdf.
    |    See https://wkhtmltopdf.org/usage/wkhtmltopdf.txt for all options.
    |
    | Env:
    |
    |    The environment variables to set while running the wkhtmltopdf process.
    |
    */
    // 'pdf' => [  para windows
    //     'enabled' => true,
    //     'binary'  => env('WKHTML_PDF_BINARY', '/usr/bin/wkhtmltopdf'),
    //     'timeout' => false,
    //     'temporary_folder' => 'C:\php-8.2.27-Win32-vs16-x64\temp',
    //     'options' => [
    //         'no-stop-slow-scripts' => true,
    //         'disable-smart-shrinking' => true,
    //         'enable-local-file-access' => true, // muy importante
    //         'load-error-handling' => 'ignore',
    //         'load-media-error-handling' => 'ignore',
    //     ],
    //     'env'     => [],
    // ],

    'pdf' => [
    'enabled' => true,
    'binary'  => '/usr/bin/wkhtmltopdf',
    'timeout' => false,
    'temporary_folder' => base_path('storage/tmp'), // <-- ruta absoluta
    'options' => [],
],
'image' => [
    'enabled' => true,
    'binary'  => '/usr/bin/wkhtmltoimage',
    'timeout' => false,
    'temporary_folder' => base_path('storage/tmp'), // <-- ruta absoluta
    'options' => [],
    'env'     => [],
],

];

