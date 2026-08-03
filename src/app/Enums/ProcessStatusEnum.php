<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Идентификаторы записей таблицы `process_status`.
 */
enum ProcessStatusEnum: int
{
    case Started = 1;
    case Completed = 2;
    case Failed = 3;

    public function label(): string
    {
        return match ($this) {
            self::Started => 'Запуск',
            self::Completed => 'Завершен',
            self::Failed => 'Ошибка',
        };
    }

}
