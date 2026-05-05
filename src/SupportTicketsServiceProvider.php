<?php

declare(strict_types=1);

namespace Aristonis\LaravelSupportTickets;

use Aristonis\LaravelSupportTickets\Contracts\TicketRepositoryInterface;
use Aristonis\LaravelSupportTickets\Contracts\CommentRepositoryInterface;
use Aristonis\LaravelSupportTickets\Contracts\TicketServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\CommentServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\AssignmentServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\PermissionServiceInterface;
use Aristonis\LaravelSupportTickets\Contracts\UserServiceInterface;
use Aristonis\LaravelSupportTickets\Events\TicketCreated;
use Aristonis\LaravelSupportTickets\Events\TicketUpdated;
use Aristonis\LaravelSupportTickets\Events\TicketAssigned;
use Aristonis\LaravelSupportTickets\Events\TicketStatusChanged;
use Aristonis\LaravelSupportTickets\Events\CommentAdded;
use Aristonis\LaravelSupportTickets\Events\AttachmentUploaded;
use Aristonis\LaravelSupportTickets\Listeners\LogTicketHistory;
use Aristonis\LaravelSupportTickets\Observers\TicketObserver;
use Aristonis\LaravelSupportTickets\Repositories\TicketRepository;
use Aristonis\LaravelSupportTickets\Repositories\CommentRepository;
use Aristonis\LaravelSupportTickets\Services\TicketService;
use Aristonis\LaravelSupportTickets\Services\CommentService;
use Aristonis\LaravelSupportTickets\Services\AssignmentService;
use Aristonis\LaravelSupportTickets\Services\PermissionService;
use Aristonis\LaravelSupportTickets\Services\UserService;
use Aristonis\LaravelSupportTickets\Models\Ticket;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

/**
 * Service provider for the Support Tickets package.
 */
class SupportTicketsServiceProvider extends PackageServiceProvider
{
    /**
     * Configure the package.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-support-tickets')
            ->hasConfigFile('support-tickets')
            ->hasMigrations([
                '2024_01_01_000001_create_tickets_table',
                '2024_01_01_000002_create_ticket_comments_table',
                '2024_01_01_000003_create_ticket_assignments_table',
                '2024_01_01_000004_create_ticket_tags_table',
                '2024_01_01_000005_create_ticket_attachments_table',
                '2024_01_01_000006_create_ticket_histories_table',
            ]);
    }

    /**
     * Register any application services.
     */
    public function register(): void
    {
        parent::register();

        // Merge config
        $this->mergeConfigFrom(
            __DIR__ . '/../config/support-tickets.php',
            'support-tickets'
        );

        // Bind repositories
        $this->app->bind(TicketRepositoryInterface::class, TicketRepository::class);
        $this->app->bind(CommentRepositoryInterface::class, CommentRepository::class);

        // Bind services
        $this->app->bind(UserServiceInterface::class, UserService::class);

        // Bind permission service based on configuration
        $this->bindPermissionService();

        // Bind main services
        $this->app->bind(TicketServiceInterface::class, TicketService::class);
        $this->app->bind(CommentServiceInterface::class, CommentService::class);
        $this->app->bind(AssignmentServiceInterface::class, AssignmentService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Publish assets
        $this->publishes([
            __DIR__ . '/../config/support-tickets.php' => config_path('support-tickets.php'),
        ], 'support-tickets-config');

        $this->publishes([
            __DIR__ . '/../database/migrations' => database_path('migrations'),
        ], 'support-tickets-migrations');

        // Register observer
        $this->registerObserver();

        // Register event listeners
        $this->registerEventListeners();

        // Register policies
        $this->registerPolicies();

        // Detect and register Filament resources
        $this->registerFilamentResources();
    }

    /**
     * Bind the permission service based on configuration.
     */
    protected function bindPermissionService(): void
    {
        $driver = config('support-tickets.permissions.driver', 'config');

        if ($driver === 'spatie' && $this->isSpatiePermissionInstalled()) {
            $this->app->bind(
                PermissionServiceInterface::class,
                \Aristonis\LaravelSupportTickets\Services\SpatiePermissionService::class
            );
        } else {
            $this->app->bind(
                PermissionServiceInterface::class,
                PermissionService::class
            );
        }
    }

    /**
     * Register the ticket observer.
     */
    protected function registerObserver(): void
    {
        Ticket::observe(TicketObserver::class);
    }

    /**
     * Register event listeners.
     */
    protected function registerEventListeners(): void
    {
        $events = [
            TicketCreated::class => 'handleTicketCreated',
            TicketUpdated::class => 'handleTicketUpdated',
            TicketAssigned::class => 'handleTicketAssigned',
            TicketStatusChanged::class => 'handleTicketStatusChanged',
            CommentAdded::class => 'handleCommentAdded',
            AttachmentUploaded::class => 'handleAttachmentUploaded',
        ];

        foreach ($events as $event => $listener) {
            $this->app['events']->listen($event, [LogTicketHistory::class, $listener]);
        }
    }

    /**
     * Register policies.
     */
    protected function registerPolicies(): void
    {
        if (method_exists($this, 'registerPolicy')) {
            $this->registerPolicy(
                \Aristonis\LaravelSupportTickets\Models\Ticket::class,
                \Aristonis\LaravelSupportTickets\Policies\TicketPolicy::class
            );
        }
    }

    /**
     * Register Filament resources if Filament is installed.
     */
    protected function registerFilamentResources(): void
    {
        if (!$this->isFilamentInstalled()) {
            return;
        }

        if (!config('support-tickets.filament.enabled', true)) {
            return;
        }

        // Register Filament resources
        $filamentResources = [
            \Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource::class,
        ];

        // Only register if Filament plugin system is available
        if (class_exists(\Filament\Support\Facades\FilamentView::class)) {
            // Filament v3+ registration
            foreach ($filamentResources as $resource) {
                if (class_exists($resource)) {
                    \Filament\Support\Facades\FilamentView::registerRenderHook(
                        'panels::body.start',
                        fn (): string => '' // Placeholder for future hooks
                    );
                }
            }
        }
    }

    /**
     * Check if Spatie Permission package is installed.
     */
    protected function isSpatiePermissionInstalled(): bool
    {
        return class_exists(\Spatie\Permission\PermissionServiceProvider::class);
    }

    /**
     * Check if Filament is installed.
     */
    protected function isFilamentInstalled(): bool
    {
        return class_exists(\Filament\FilamentServiceProvider::class)
            || class_exists(\Filament\Support\Facades\FilamentView::class);
    }
}
