# Event Registration Module for Drupal 10

A custom Drupal 10 module that allows users to register for events via a custom form, stores registrations in a custom database, and sends email notifications to users and administrators.

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Usage](#usage)
- [Database Tables](#database-tables)
- [URLs and Access](#urls-and-access)
- [Validation Logic](#validation-logic)
- [Email Notification Logic](#email-notification-logic)
- [Architecture](#architecture)
- [Troubleshooting](#troubleshooting)

## Features

- **Event Configuration**: Admin interface to configure events with registration periods, dates, names, and categories
- **User Registration Form**: Public form with dynamic AJAX-powered dropdowns for event selection
- **Validation**: Comprehensive validation including email format, special character checking, and duplicate prevention
- **Email Notifications**: Automatic confirmation emails to users and administrators
- **Admin Dashboard**: Complete registration listing with filtering, search, and CSV export
- **AJAX Integration**: Dynamic form updates based on user selections
- **Custom Permissions**: Role-based access control for admin functions

## Requirements

- Drupal 10.x
- PHP 8.1 or higher
- MySQL/MariaDB database
- No contributed modules required

## Installation

### Step 1: Copy Module Files

1. Copy the `event_registration` directory to your Drupal installation's `modules/custom/` directory:
   ```
   /path/to/drupal/modules/custom/event_registration/
   ```

2. If the `custom` directory doesn't exist, create it first.

### Step 2: Install Database Tables

There are two methods to install the database tables:

#### Method 1: Enable Module (Recommended)
The module will automatically create the tables when enabled:

```bash
drush en event_registration -y
```

Or via the Drupal admin interface:
1. Navigate to **Extend** (`/admin/modules`)
2. Find "Event Registration" in the Custom section
3. Check the box and click "Install"

#### Method 2: Manual SQL Import
Alternatively, you can manually import the SQL file:

```bash
mysql -u [username] -p [database_name] < event_registration_tables.sql
```

### Step 3: Clear Cache

```bash
drush cr
```

Or via admin interface: **Configuration** > **Development** > **Performance** > **Clear all caches**

### Step 4: Configure Permissions

1. Navigate to **People** > **Permissions** (`/admin/people/permissions`)
2. Assign the following permissions:
   - **Administer event registration**: For users who will configure events and settings
   - **View event registrations**: For users who will view registration data and export CSV

## Configuration

### Step 1: Configure Email Settings

1. Navigate to `/admin/config/event-registration/settings`
2. Configure:
   - **Admin Notification Email Address**: Email address to receive registration notifications
   - **Enable Admin Notifications**: Check to enable admin email notifications
3. Click "Save configuration"

### Step 2: Create Events

1. Navigate to `/admin/config/event-registration/event-config`
2. Fill in the event details:
   - **Event Registration Start Date**: When registration opens
   - **Event Registration End Date**: When registration closes
   - **Event Date**: The actual event date
   - **Event Name**: Name of your event
   - **Category**: Select from Online Workshop, Hackathon, Conference, or One-day Workshop
3. Click "Save Event Configuration"
4. Repeat for each event you want to offer

**Note**: Users can only register for events that are within the registration period (between start and end dates).

## Usage

### For Users (Event Registration)

1. Navigate to `/event-registration`
2. Fill in the registration form:
   - Full Name
   - Email Address
   - College Name
   - Department
   - Select Category (this will load available event dates)
   - Select Event Date (this will load available events)
   - Select Event Name
3. Submit the form
4. Receive confirmation email with registration details

### For Administrators (View Registrations)

1. Navigate to `/admin/event-registration/list`
2. Use the filters:
   - Select **Event Date** to filter by date
   - Select **Event Name** to further filter (updates via AJAX)
3. View:
   - Total participant count
   - Detailed registration table
4. Export data by clicking "Export as CSV"

## Database Tables

### Table: event_configuration

Stores event configuration details.

| Column | Type | Description |
|--------|------|-------------|
| id | int(11) | Primary key, auto-increment |
| registration_start_date | varchar(20) | Registration period start date (YYYY-MM-DD) |
| registration_end_date | varchar(20) | Registration period end date (YYYY-MM-DD) |
| event_date | varchar(20) | Actual event date (YYYY-MM-DD) |
| event_name | varchar(255) | Name of the event |
| category | varchar(100) | Event category |
| created | int(11) | Unix timestamp of creation |

**Indexes**: 
- Primary key on `id`
- Index on `category`
- Index on `event_date`

### Table: event_registration

Stores user registration details.

| Column | Type | Description |
|--------|------|-------------|
| id | int(11) | Primary key, auto-increment |
| full_name | varchar(255) | Registrant's full name |
| email | varchar(255) | Registrant's email address |
| college_name | varchar(255) | Registrant's college name |
| department | varchar(255) | Registrant's department |
| category | varchar(100) | Selected event category |
| event_date | varchar(20) | Selected event date (YYYY-MM-DD) |
| event_config_id | int(11) | Foreign key to event_configuration.id |
| created | int(11) | Unix timestamp of registration |

**Indexes**:
- Primary key on `id`
- Unique key on `email` + `event_date` (prevents duplicate registrations)
- Index on `email`
- Index on `event_date`
- Index on `event_config_id`

**Foreign Keys**:
- `event_config_id` references `event_configuration(id)` with CASCADE on delete

## URLs and Access

### Public URLs

| URL | Purpose | Permission Required |
|-----|---------|-------------------|
| `/event-registration` | User registration form | access content |

### Admin URLs

| URL | Purpose | Permission Required |
|-----|---------|-------------------|
| `/admin/config/event-registration/event-config` | Create event configurations | administer event registration |
| `/admin/config/event-registration/settings` | Configure email settings | administer event registration |
| `/admin/event-registration/list` | View all registrations | view event registrations |
| `/admin/event-registration/export-csv` | Export registrations to CSV | view event registrations |

### AJAX Endpoints

| URL | Purpose |
|-----|---------|
| `/event-registration/ajax/event-dates` | Get event dates for selected category |
| `/event-registration/ajax/event-names` | Get event names for selected category and date |
| `/admin/event-registration/ajax/events` | Get events for admin listing by date |
| `/admin/event-registration/ajax/registrations` | Get registrations for admin listing |

## Validation Logic

### Event Configuration Form Validation

1. **Date Format Validation**: All dates must be in YYYY-MM-DD format
2. **Date Range Validation**: Registration end date must be >= registration start date
3. **Event Date Validation**: Event date must be >= registration end date
4. **Event Name Validation**: Only letters, numbers, spaces, hyphens, and apostrophes allowed

**Implementation**: Handled by `EventRegistrationValidator` service in `validateForm()` method of `EventConfigForm`.

### Event Registration Form Validation

1. **Email Validation**: 
   - Uses PHP's `filter_var()` with `FILTER_VALIDATE_EMAIL`
   - Ensures proper email format (e.g., user@example.com)

2. **Text Field Validation**:
   - Validates: Full Name, College Name, Department
   - Pattern: `/^[a-zA-Z0-9\s\-']+$/`
   - Allows: Letters, numbers, spaces, hyphens, apostrophes
   - Rejects: Special characters like @, #, $, %, etc.

3. **Duplicate Registration Prevention**:
   - Checks combination of Email + Event Date
   - Uses unique database constraint
   - Prevents same user from registering for events on the same date

**Implementation**: 
- Email validation: `EventRegistrationValidator::validateEmail()`
- Text validation: `EventRegistrationValidator::validateTextField()`
- Duplicate check: `EventRegistrationValidator::isDuplicateRegistration()`

### Validation Error Messages

User-friendly error messages are displayed for each validation failure:
- "Please enter a valid email address."
- "[Field] contains invalid special characters. Only letters, numbers, spaces, hyphens, and apostrophes are allowed."
- "You have already registered for an event on this date. Duplicate registrations are not allowed."

## Email Notification Logic

### Email Sending Process

1. **Trigger**: Email is sent immediately after successful registration
2. **Recipients**: 
   - User (always)
   - Administrator (if enabled in settings)
3. **Email Components**:
   - Subject: "Event Registration Confirmation - [Event Name]"
   - Body: Personalized with registration details

### Email Content Structure

```
Dear [Full Name],

Thank you for registering for the event. Here are your registration details:

Name: [Full Name]
Event Name: [Event Name]
Event Date: [Event Date]
Category: [Category]
College: [College Name]
Department: [Department]

We look forward to seeing you at the event!

Best regards,
Event Registration Team
```

### Implementation Details

**Service**: `EventRegistrationMailService`

**Methods**:
- `sendConfirmationEmail()`: Main method that sends emails to both user and admin
- `prepareEmailBody()`: Formats the email content

**Dependencies**:
- `MailManagerInterface`: Drupal's mail manager service
- `ConfigFactoryInterface`: Access to module configuration
- `LanguageManagerInterface`: Handles email language settings

**Hook Used**: `hook_mail()` implemented in `event_registration.module`

**Configuration**:
- Admin email and notification status stored in `event_registration.settings` config
- No hard-coded email addresses in the code

## Architecture

### Dependency Injection

The module follows Drupal best practices using dependency injection. **No `\Drupal::service()` calls in business logic.**

**Services Defined** (`event_registration.services.yml`):
1. `event_registration.storage`: Database operations
2. `event_registration.validator`: Validation logic
3. `event_registration.mail_service`: Email operations

**Usage in Classes**:
- All form and controller classes use constructor injection
- Services are injected via `create()` method using ContainerInterface
- Example:
  ```php
  public function __construct(EventRegistrationStorage $storage, ...) {
    $this->storage = $storage;
  }

  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('event_registration.storage'),
      ...
    );
  }
  ```

### PSR-4 Autoloading

The module follows PSR-4 autoloading standards:

**Namespace**: `Drupal\event_registration`

**Directory Structure**:
```
event_registration/
├── src/
│   ├── Controller/
│   │   ├── EventRegistrationAjaxController.php
│   │   └── EventRegistrationController.php
│   ├── Form/
│   │   ├── EventConfigForm.php
│   │   ├── EventRegistrationForm.php
│   │   └── EventRegistrationSettingsForm.php
│   └── Service/
│       ├── EventRegistrationMailService.php
│       ├── EventRegistrationStorage.php
│       └── EventRegistrationValidator.php
```

**Autoload Configuration** (in `composer.json`):
```json
"autoload": {
  "psr-4": {
    "Drupal\\event_registration\\": "event_registration/src/"
  }
}
```

### AJAX Implementation

**Registration Form**:
- Category selection triggers AJAX to load event dates
- Event date selection triggers AJAX to load event names
- Form rebuilds dynamically without page refresh

**Admin Listing**:
- Event date selection triggers AJAX to load event names
- Event name selection triggers AJAX to load registration table
- JavaScript file: `js/admin-listing.js`
- Uses jQuery for AJAX requests to custom controllers

### Drupal Coding Standards

The module follows Drupal coding standards:
- DocBlock comments for all classes and methods
- Proper indentation and formatting
- Type hints for parameters and return values
- Dependency injection pattern
- Configuration API for settings
- Form API for all forms
- Database API for all queries

## Troubleshooting

### Issue: Forms not appearing

**Solution**: 
1. Clear cache: `drush cr`
2. Verify module is enabled: `drush pm-list | grep event_registration`
3. Check permissions for your user role

### Issue: AJAX not working

**Solution**:
1. Clear cache
2. Check browser console for JavaScript errors
3. Verify jQuery is loaded
4. Check that library is attached in controller

### Issue: Email not sending

**Solution**:
1. Verify email settings at `/admin/config/event-registration/settings`
2. Check Drupal's mail system configuration
3. Enable admin notifications checkbox
4. Test with a valid admin email address
5. Check site's mail logs

### Issue: Duplicate registration error

**Solution**: This is expected behavior. Each email can only register once per event date. To register for a different event on the same date, use a different email address.

### Issue: No events showing in registration form

**Solution**:
1. Verify events are configured at `/admin/config/event-registration/event-config`
2. Check that current date is within registration period (between start and end dates)
3. Verify database tables exist and contain data

### Issue: CSV export empty

**Solution**:
1. Verify you have selected an event date
2. Check that registrations exist for the selected event
3. Verify permissions: "view event registrations"

## Development Notes

### Adding New Event Categories

To add new event categories, modify the options in two files:

1. `src/Form/EventConfigForm.php` - Line ~70 (category select options)
2. Ensure consistency across both forms

### Database Schema Changes

If you modify the database schema:
1. Update `event_registration.install` file
2. Create an update hook (e.g., `event_registration_update_8001()`)
3. Run database updates: `drush updb`

### Testing

**Manual Testing Steps**:
1. Create test events with different categories
2. Register as different users
3. Test duplicate registration prevention
4. Verify email notifications
5. Test admin listing filters
6. Export CSV and verify data

## Support

For issues, questions, or contributions, please refer to the project repository or contact the development team.

## License

GPL-2.0-or-later

## Author

Custom Development Team

---

**Version**: 1.0  
**Last Updated**: February 2026  
**Drupal Version**: 10.x
