# IIST Dynamic Blocks Module

## Overview

The IIST Dynamic Blocks module provides flexible blocks that can switch content based on various conditions like date ranges, content availability, etc. The primary use case is for events that need to display upcoming events when available, or automatically switch to past events when no upcoming events exist.

## Blocks Provided

### 1. Dynamic Events Block
The original block that shows both upcoming and past events in separate sections.

### 2. Upcoming Events Block (Recommended)
A smart block that shows upcoming events by default, but automatically switches to show past events (with title change) when no upcoming events are available.

### 3. Past Events Block
A dedicated past events block that can optionally hide itself when upcoming events are available.

## Features

- **Intelligent Content Switching**: Automatically switches between upcoming and past events
- **Configurable Views**: Use any view for events display
- **Department Filtering**: Filter events by department
- **Dynamic Titles**: Titles change based on content availability
- **View All Links**: Configurable "View All" links for each state
- **Flexible Configuration**: Customize limits, display options, and behavior
- **Responsive Design**: Mobile-friendly styling included
- **Caching**: Proper cache tags and contexts for performance

## Installation

1. Place the module in `/web/modules/custom/iist_dynamic_blocks/`
2. Enable the module using Drush: `drush en iist_dynamic_blocks`
3. Or enable via the admin interface at `/admin/modules`

## Recommended Usage

### Use the "Upcoming Events Block" for Most Cases

This is the most flexible and user-friendly option:

1. Go to **Structure** > **Block layout** (`/admin/structure/block`)
2. Click **Place block** in the desired region
3. Find and select **Upcoming Events Block**
4. Configure the settings (see configuration details below)

#### How the Upcoming Events Block Works:

**When upcoming events exist:**
- Shows upcoming events
- Uses the "Upcoming Events" title
- Uses the upcoming events "View All" URL

**When NO upcoming events exist:**
- Automatically shows past events instead
- Changes title to "Recent Events" (or custom title)
- Uses the past events "View All" URL
- Provides seamless user experience

## Configuration

### Upcoming Events Block Settings

#### View Configuration
- **View Name**: Machine name of the view to use (default: `events`)
- **Display ID**: Display ID of the view to use (default: `block_1`)
- **Date Field**: Machine name of the date field to filter by (default: `field_event_date`)
  - **Important**: For Date Range fields, use the base field name (e.g., `field_event_date`) without `_value` or `_end_value` suffixes

#### Filtering Options
- **Department Filter**: Optional department selection (leave empty for all departments)

#### Display Options
- **Upcoming Events Title**: Title shown when upcoming events exist (default: "Upcoming Events")
- **No Upcoming Events Title**: Title shown when only past events exist (default: "Recent Events")
- **Number of Items to Show**: Maximum number of events to display (1-50)
- **Upcoming Events View All URL**: Link for "View All" when showing upcoming events
  - Examples: `/events`, `/events?department=63&timing=1`, `https://example.com/upcoming-events`
- **Past Events View All URL**: Link for "View All" when showing past events
  - Examples: `/events?timing=2`, `/events?department=63&timing=2`, `https://example.com/past-events`

### Past Events Block Settings

Use this for dedicated past events sections:

#### Additional Options
- **Hide if upcoming events are available**: Check this to hide the past events block when upcoming events exist

#### Hide Behavior Options
- **Hide when NO upcoming events exist**: When checked, this Past Events block will be hidden when there are NO upcoming events for the selected department. This prevents duplicate past events because the Upcoming Events Block will already show recent events when no upcoming events exist. Use this for clean, non-duplicate layouts:
  - **When upcoming events exist**: Shows upcoming (main block) + past (secondary block)
  - **When NO upcoming events**: Shows only recent events (main block changes to show past events)
  - No duplicate past events are displayed

## Finding View and Display IDs

### Finding the View Name

1. Go to **Structure** > **Views** (`/admin/structure/views`)
2. Find your events view
3. The machine name is shown in parentheses, e.g., "Events (events)"
4. Use the machine name: `events`

### Finding the Display ID

1. Edit your events view
2. Look at the display tabs (Block, Page, etc.)
3. The display ID is shown in the URL when editing a display
   - For example: `/admin/structure/views/view/events/edit/block_1`
   - The display ID is `block_1`

#### Common Display IDs
- `default` - Master display
- `page_1` - First page display
- `block_1` - First block display
- `attachment_1` - First attachment display

## Usage Examples

### For Department Pages

Configure the Upcoming Events Block with department-specific filtering:
```
View Name: events
Display ID: block_1
Department Filter: [Select specific department]
Upcoming Events Title: Upcoming Events
No Upcoming Events Title: Recent Events
Items to Show: 5
```

### For Homepage

Configure for general site-wide events:
```
View Name: events
Display ID: homepage_block
Department Filter: [Leave empty for all departments]
Upcoming Events Title: Upcoming Events
No Upcoming Events Title: Recent Events
Items to Show: 8
```

### Dual Block Setup (Recommended)

Use both blocks together for the cleanest user experience:

1. **Upcoming Events Block**: Main events display with smart switching
2. **Past Events Block**: Secondary past events with "Hide when NO upcoming events exist" checked

**This creates perfect behavior:**
- **When upcoming events exist**: Shows upcoming (main) + past (secondary) side by side
- **When NO upcoming events**: Shows only the main block with recent events (past events)
- **No duplicate content**: Past events never appear in both blocks simultaneously

**Example Layout:**
```
┌─ Upcoming Events ─────┐  ┌─ Past Events ──────────┐
│ • Event 1 (Next Week) │  │ • Event A (Last Week)  │
│ • Event 2 (Next Month)│  │ • Event B (Last Month) │
└───────────────────────┘  └────────────────────────┘
```

**When no upcoming events:**
```
┌─ Recent Events ───────┐  
│ • Event A (Last Week) │  [Past Events Block: Hidden]
│ • Event B (Last Month)│  
└───────────────────────┘  
```

### Example with Query Parameters

For a department page that should link to filtered views:

```
View Name: events
Display ID: block_1
Department Filter: Computer Science (ID: 63)
Upcoming Events Title: Upcoming CS Events
No Upcoming Events Title: Recent CS Events
Items to Show: 5
Upcoming Events View All URL: /events?department=63&timing=1
Past Events View All URL: /events?department=63&timing=2
```

This configuration will:
- Show 5 upcoming events for Computer Science department
- If no upcoming events, show 5 recent past events
- "View All" links will take users to filtered views with the appropriate timing and department parameters

## Custom Styling

The module includes default CSS that can be overridden in your theme:

```css
.upcoming-events-block {
  /* Upcoming events block styling */
}

.upcoming-events-block.has-upcoming {
  /* When showing upcoming events */
}

.upcoming-events-block.showing-past {
  /* When showing past events */
}

.past-events-block {
  /* Past events block styling */
}

.dynamic-events-block {
  /* Original dynamic block styling */
}
```

## Views Requirements

### Event Content Type

Ensure your event content type has:
- A date field (default: `field_event_date`) - **Date Range fields are fully supported**
- A department field (if using department filtering): `field_department_name`
- Published status

**Date Field Types Supported:**
- **Date Range fields**: Uses start date for upcoming events, end date for past events
- **Single Date fields**: Uses the date value for both upcoming and past events
- **DateTime fields**: Supports both date and time components

### Views Configuration

Create or modify views with:
- **Base table**: Content (node)
- **Content type filter**: Events
- **Published filter**: Yes
- **Access check**: Enabled

The module will automatically add:
- Date filters (upcoming: >= current date, past: < current date)
- Date sorting (upcoming: ASC, past: DESC)
- Department filters (if specified)

## API Usage

### Using the Service

```php
// Get the service
$events_service = \Drupal::service('iist_dynamic_blocks.events_service');

// Check if there are upcoming events
$has_upcoming = $events_service->hasUpcomingEvents();

// Get events count
$upcoming_count = $events_service->getEventsCount('upcoming');
$past_count = $events_service->getEventsCount('past');

// Get events with filters
$filters = ['field_department_name' => 'aerospace-engineering'];
$upcoming_events = $events_service->getEvents('upcoming', 'field_event_date', $filters, 5);

// Get department-specific data
$department_data = $events_service->getDepartmentEventsData('aerospace-engineering');
```

### Creating Custom Blocks

You can extend the `DynamicEventsBlock` class or use the service in your own blocks:

```php
use Drupal\iist_dynamic_blocks\Service\DynamicEventsService;

class CustomEventsBlock extends BlockBase {
  // Inject the service and use it in your build() method
}
```

## Troubleshooting

### Block not showing content
1. Check that the specified views exist and are accessible
2. Verify that the date field machine name is correct
3. Ensure events content exists with proper dates
4. Check view permissions

### Wrong events showing
1. Verify the date field format matches the expected format
2. Check timezone settings
3. Confirm the view displays are configured correctly

### Performance issues
1. The block caches for 1 hour by default
2. Clear cache after configuration changes: `drush cr`
3. Optimize your views with appropriate filters and limits

### Form fields showing empty values
1. Clear cache after module updates: `drush cr`
2. Check that the block configuration was saved properly
3. Re-configure the block if values don't persist
4. Verify the form field structure matches the block type

### Block not hiding when expected
1. Verify the "Hide when NO upcoming events exist" checkbox is checked
2. Check that there actually are NO upcoming events for the selected department
3. Understand the logic: block hides when upcoming events are absent (not present)
4. Clear cache and check again
5. Ensure the date field and department filter are correctly configured

## Extending the Module

### Adding New Block Types

1. Create a new block plugin in `src/Plugin/Block/`
2. Extend the base logic or create entirely new functionality
3. Use the service for common event-related operations

### Custom Templates

Override the template by copying `dynamic-events-block.html.twig` to your theme and modifying as needed.

## Supported URL Formats

All "View All" URL fields support flexible URL formats:

### Relative URLs
- `/events` - Simple path
- `/events?timing=1` - With query parameters for upcoming events
- `/events?timing=2` - With query parameters for past events
- `/events?department=63&timing=1` - Multiple query parameters

### Absolute URLs
- `https://example.com/events` - External links
- `https://example.com/events?department=63&timing=2` - External with parameters

### Internal Drupal Paths
- `/node/123` - Direct node links
- `/taxonomy/term/456` - Taxonomy pages
- `/views/events` - Custom view pages

### Common Query Parameters
Based on your example `/events?department=63&timing=2`:
- `department=63` - Filter by department ID
- `timing=1` - Show upcoming events
- `timing=2` - Show past events
- Any other custom parameters your views support

## Support

This module is designed to be flexible and reusable for various content types and scenarios beyond just events. The service layer provides a clean API for building similar functionality for other content types.
