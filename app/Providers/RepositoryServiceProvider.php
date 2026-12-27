<?php

namespace App\Providers;

use App\Repositories\Contracts\BookingRepositoryInterface;
use App\Repositories\Contracts\MomentRepositoryInterface;
use App\Repositories\Contracts\PostRepositoryInterface;
use App\Repositories\Contracts\SlideRepositoryInterface;
use App\Repositories\Contracts\TourRepositoryInterface;
use App\Repositories\Eloquent\BookingRepository;
use App\Repositories\Eloquent\MomentRepository;
use App\Repositories\Eloquent\PostRepository;
use App\Repositories\Eloquent\SlideRepository;
use App\Repositories\Eloquent\TourRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Binds repository contracts to their concrete implementations so the
 * container can inject the right class wherever an interface is type-hinted
 * (Dependency Inversion). Swap an implementation here, not across the app.
 */
class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        TourRepositoryInterface::class => TourRepository::class,
        PostRepositoryInterface::class => PostRepository::class,
        BookingRepositoryInterface::class => BookingRepository::class,
        MomentRepositoryInterface::class => MomentRepository::class,
        SlideRepositoryInterface::class => SlideRepository::class,
    ];
}
