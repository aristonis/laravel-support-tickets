<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Support Tickets Configuration
    |--------------------------------------------------------------------------
    |
    | This configuration file contains all the settings for the support ticket
    | system. You can customize the behavior of the ticket system by modifying
    | these values.
    |
    */

    /*
    |--------------------------------------------------------------------------
    | Ticket Models
    |--------------------------------------------------------------------------
    |
    | Define the models used by the ticket system. You can extend the default
    | models and specify your custom models here.
    |
    */
    'models' => [
        'ticket' => \Aristonis\LaravelSupportTickets\Models\Ticket::class,
        'comment' => \Aristonis\LaravelSupportTickets\Models\Comment::class,
        'assignment' => \Aristonis\LaravelSupportTickets\Models\TicketAssignment::class,
        'tag' => \Aristonis\LaravelSupportTickets\Models\TicketTag::class,
        'attachment' => \Aristonis\LaravelSupportTickets\Models\TicketAttachment::class,
        'history' => \Aristonis\LaravelSupportTickets\Models\TicketHistory::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | The user model to use for ticket ownership and assignments. This should
    | be your application's User model or any other model that can own tickets.
    |
    */
    'user_model' => \App\Models\User::class,

    /*
    |--------------------------------------------------------------------------
    | Database Configuration
    |--------------------------------------------------------------------------
    |
    | Configure database-related settings for the ticket system.
    |
    */
    'database' => [
        'connection' => null, // Use default connection if null

        'use_soft_deletes' => true,

        'timestamps' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Ticket Settings
    |--------------------------------------------------------------------------
    |
    | Configure default ticket behavior and constraints.
    |
    */
    'ticket' => [
        'default_status' => 'open',

        'default_priority' => 'normal',

        'default_type' => 'question',

        'auto_increment_id' => true,

        'id_prefix' => 'TKT-', // e.g., TKT-001

        'id_padding' => 5, // Number of digits

        'allow_self_assignment' => true,

        'allow_reopening' => false, // Allow closed tickets to be reopened

        'max_attachments_per_comment' => 5,

        'max_attachment_size_mb' => 10,

        'allowed_attachment_types' => [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'application/pdf',
            'text/plain',
            'application/json',
            'application/zip',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Storage Configuration
    |--------------------------------------------------------------------------
    |
    | Configure where attachments are stored.
    |
    */
    'storage' => [
        'disk' => 'public',

        'directory' => 'tickets/attachments',

        'delete_on_ticket_delete' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission System
    |--------------------------------------------------------------------------
    |
    | Configure the permission system. Set 'driver' to 'spatie' to use
    | Spatie Laravel Permission package, or 'config' to use the built-in
    | permission system with role callbacks.
    |
    */
    'permissions' => [
        'driver' => 'config', // 'config' or 'spatie'

        // Roles that can manage tickets (used when driver is 'config')
        'roles' => [
            'admin' => [
                'create',
                'view-all',
                'update-all',
                'delete-all',
                'assign-all',
                'manage-tags',
                'change-status-all',
            ],
            'agent' => [
                'create',
                'view-assigned',
                'update-assigned',
                'assign-self',
                'change-status-assigned',
                'add-comment',
            ],
            'user' => [
                'create',
                'view-own',
                'update-own',
                'add-comment',
            ],
        ],

        // Spatie Permission role names (used when driver is 'spatie')
        'spatie_roles' => [
            'admin' => 'admin',
            'agent' => 'support-agent',
            'user' => 'user',
        ],

        // Spatie Permission names
        'spatie_permissions' => [
            'create' => 'ticket.create',
            'view_all' => 'ticket.view-all',
            'view_assigned' => 'ticket.view-assigned',
            'view_own' => 'ticket.view-own',
            'update_all' => 'ticket.update-all',
            'update_assigned' => 'ticket.update-assigned',
            'update_own' => 'ticket.update-own',
            'delete_all' => 'ticket.delete-all',
            'delete_own' => 'ticket.delete-own',
            'assign_all' => 'ticket.assign-all',
            'assign_self' => 'ticket.assign-self',
            'manage_tags' => 'ticket.manage-tags',
            'change_status_all' => 'ticket.change-status-all',
            'change_status_assigned' => 'ticket.change-status-assigned',
            'add_comment' => 'ticket.add-comment',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Notifications
    |--------------------------------------------------------------------------
    |
    | Configure notification settings for ticket events.
    |
    */
    'notifications' => [
        'enabled' => true,

        'channels' => ['database', 'mail'],

        'on_ticket_created' => true,

        'on_ticket_assigned' => true,

        'on_status_changed' => true,

        'on_comment_added' => true,

        'notify_assignee' => true,

        'notify_creator' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Events and Listeners
    |--------------------------------------------------------------------------
    |
    | Configure event listening behavior.
    |
    */
    'events' => [
        'log_history' => true,

        'send_notifications' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Filament Integration
    |--------------------------------------------------------------------------
    |
    | Configure Filament admin panel integration.
    |
    */
    'filament' => [
        'enabled' => true,

        'navigation_group' => 'Support',

        'navigation_icon' => 'heroicon-o-ticket',

        'navigation_sort' => 10,

        'cluster' => null,

        'resources' => [
            'ticket' => \Aristonis\LaravelSupportTickets\Filament\Resources\TicketResource::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    |
    | Configure caching for ticket data.
    |
    */
    'cache' => [
        'enabled' => false,

        'ttl' => 3600, // 1 hour in seconds

        'prefix' => 'support_ticket_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Search Configuration
    |--------------------------------------------------------------------------
    |
    | Configure search behavior for tickets.
    |
    */
    'search' => [
        'searchable_fields' => ['subject', 'description'],

        'min_search_length' => 3,

        'use_full_text_search' => false,
    ],

];
