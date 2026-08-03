<?php

declare(strict_types=1);

return [
    /*
    | Размер окна цен в календарных днях, заканчивается днём запуска отчёта.
    */
    'period_days' => (int) env('REPORT_PERIOD_DAYS', 7),

    /*
    | Диск и каталог, куда сохраняются сгенерированные CSV-файлы.
    */
    'disk' => env('REPORT_DISK', 'local'),

    'directory' => env('REPORT_DIRECTORY', 'reports'),

    /*
    | Количество строк на странице контроля процессов.
    */
    'page_size' => (int) env('REPORT_PAGE_SIZE', 25),

    'csv' => [
        'delimiter' => env('REPORT_CSV_DELIMITER', ','),

        /*
        | Добавлять UTF-8 BOM, чтобы табличные редакторы правильно читали кириллицу.
        */
        'bom' => (bool) env('REPORT_CSV_BOM', true),
    ],
];
