# Laravel Support Tickets

A comprehensive support ticket system for Laravel applications.

## Features

- 🎫 **Complete Ticket Management** - Create, update, assign, and track support tickets
- 🔐 **Flexible Permission System** - Config-based or Spatie Permission integration
- 👥 **Polymorphic User Relations** - Any model can own or be assigned tickets
- 📊 **Rich Statistics** - Built-in widgets and statistics methods
- 🎨 **Filament Integration** - Ready-to-use admin panel resources (optional)
- 📝 **Audit Trail** - Complete history of all ticket changes
- 📎 **Attachments** - File attachments for tickets and comments
- 🏷️ **Tags** - Organize tickets with customizable tags
- ✉️ **Events** - Comprehensive event system for notifications

## Installation

```bash
composer require aristonis/laravel-support-tickets
```

Publish the configuration and migrations:

```bash
php artisan vendor:publish --provider="Aristonis\LaravelSupportTickets\SupportTicketsServiceProvider"
```

Run the migrations:

```bash
php artisan migrate
```

## Configuration

The configuration file `config/support-tickets.php` allows you to customize:

- User model for ticket ownership
- Permission system (config-based or Spatie)
- Default ticket settings (status, priority, type)
- File attachment settings
- Notification preferences
- Filament integration options

## Usage

### Creating Tickets

```php
use Aristonis\LaravelSupportTickets\SupportTickets;
use Aristonis\LaravelSupportTickets\Enums\TicketPriority;
use Aristonis\LaravelSupportTickets\Enums\TicketType;

$ticket = SupportTickets::createTicket([
    'subject' => 'Unable to login to my account',
    'description' => 'I keep getting an error when trying to login...',
    'priority' => TicketPriority::HIGH,
    'type' => TicketType::BUG,
], $user);
```

### Finding Tickets

```php
// Find by ID
$ticket = SupportTickets::findTicket(1);

// Get tickets for a user
$tickets = SupportTickets::getTicketsForUser($user);

// Search tickets
$results = SupportTickets::search('login issue');
```

### Changing Status

```php
use Aristonis\LaravelSupportTickets\Enums\TicketStatus;

SupportTickets::changeTicketStatus($ticketId, TicketStatus::IN_PROGRESS, $user);
```

### Assigning Tickets

```php
SupportTickets::assignTicket($ticketId, $assignee, $assignedBy, 'Customer needs technical help');
```

### Adding Comments

```php
use Aristonis\LaravelSupportTickets\Facades\Comment;

$comment = CommentService::create($ticketId, [
    'content' => 'We are looking into this issue...',
    'is_internal' => false,
], $user);
```

## Facades

- `SupportTickets` - Main ticket service
- Access repositories and services via dependency injection for better testability

## Events

The package dispatches the following events:

- `TicketCreated`
- `TicketUpdated`
- `TicketAssigned`
- `TicketStatusChanged`
- `CommentAdded`
- `AttachmentUploaded`

## Policies

The `TicketPolicy` provides the following abilities:

- `create`
- `view`
- `update`
- `delete`
- `assign`
- `changeStatus`
- `manageTags`
- `addComment`

## Filament Integration

If Filament is installed, the package automatically registers:

- `TicketResource` - Full CRUD for tickets
- `TicketStatsWidget` - Dashboard statistics widget
- Custom columns and relation managers

## Testing

```bash
composer test
```

## License

MIT
