<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Contracts\ReportProcessRepositoryInterface;
use App\Repositories\Contracts\ReportRepositoryInterface;
use App\Repositories\ReportProcessRepository;
use App\Repositories\ReportRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        ReportRepositoryInterface::class => ReportRepository::class,
        ReportProcessRepositoryInterface::class => ReportProcessRepository::class,
    ];
}
