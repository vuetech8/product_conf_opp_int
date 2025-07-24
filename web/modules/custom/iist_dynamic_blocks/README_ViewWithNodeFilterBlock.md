# View with Node Filter Block

## Overview
The View with Node Filter Block is part of the IIST Dynamic Blocks module. It allows you to display any Drupal view with optional node ID filtering, making it perfect for showing filtered content from existing views.

## Features
- **View Selection**: Choose from any enabled view and its displays
- **Optional Node Filtering**: Filter results by a specific node ID or show all results
- **Contextual Filter Support**: Use node ID as contextual filter or regular filter
- **Flexible Display**: Control items per page and custom titles
- **Performance Optimized**: Configurable caching with proper cache invalidation
- **AJAX Form Updates**: Display options update dynamically based on view selection

## Use Cases
1. **Student Welfare Content**: Show content filtered by specific student welfare categories
2. **Department-Specific Content**: Display department content filtered by department node
3. **Related Content**: Show content related to a specific node/page
4. **Category Filtering**: Filter any content by category or taxonomy term node
5. **Dynamic Listings**: Create dynamic content lists that change based on context

## Configuration Options

### View Configuration
- **View**: Select from any enabled view in your Drupal site
- **Display**: Choose which display of the view to use (updates dynamically)
- Available displays include: Page, Block, Feed, Attachment, etc.

### Filtering Options
- **Filter by Node**: 
  - Use autocomplete to search for nodes by title
  - Or enter Node ID manually for exact matching
  - Leave empty to show all view results
- **Use as Contextual Filter**: 
  - Option to pass node ID as contextual filter argument
  - Specify the position of the contextual filter (0 for first, 1 for second, etc.)
  - Or use as regular node ID filter
- **Show All When No Filter**: Control whether to show all results or nothing when no filter is applied

### Display Options
- **Items per Page**: Override the view's default pagination (0 = use view default)
- **Custom Block Title**: Override with custom title or use view's title

### Performance Settings
- **Cache Duration**: From 5 minutes to 24 hours, no cache, or permanent cache

## Technical Details

### Filtering Methods

#### Regular Filter (Default)
When "Use as Contextual Filter" is unchecked:
- Adds a `nid` filter to the view
- Filters results to show only the specified node ID
- Best for simple node ID filtering

#### Contextual Filter
When "Use as Contextual Filter" is checked:
- Passes node ID as view argument
- Allows for more complex filtering logic in the view
- Position determines which contextual filter receives the value
- Best when view has contextual filters configured

### AJAX Integration
- Display dropdown updates automatically when view is selected
- Smooth user experience with fade effects
- Form validation ensures selected combinations are valid

### Cache Management
- Includes view cache tags for proper invalidation
- Includes node cache tags when filtering by node
- Respects user permissions in cache contexts
- Configurable cache duration for performance

### Template System
- Uses `view-with-node-filter-block.html.twig` template
- Includes CSS styling via `view_with_node_filter_block` library
- Preprocess function adds useful variables:
  - `result_count`: Number of results in the view
  - `has_results`: Boolean indicating if results exist
  - `is_filtered`: Whether filtering is applied
  - `filter_info`: Human-readable filter information

## Usage Examples

### Example 1: Student Welfare Content by Category
```
View: student_welfare (Student Welfare Content)
Display: block_1 (Block)
Filter by Node: Select student welfare category node
Use as Contextual Filter: No
Show All When No Filter: Yes
Items per Page: 5
Cache: 1 hour
```

### Example 2: Department-Specific News
```
View: news (News Articles)
Display: department_block (Department Block)
Filter by Node: Select department node (ID: 123)
Use as Contextual Filter: Yes
Contextual Filter Position: 0
Items per Page: 3
Custom Title: "Department News"
Cache: 30 minutes
```

### Example 3: Related Content Display
```
View: related_content (Related Content)
Display: default (Master)
Filter by Node: Current page node (ID: 456)
Use as Contextual Filter: Yes
Contextual Filter Position: 0
Show All When No Filter: No
Cache: 2 hours
```

## Integration Examples

### With Student Welfare View
If you have a view that shows student welfare content with filter criteria like:
- Content: Content type (= Student Welfare)
- Content: Published (= Yes)

You can use this block to:
1. Show all student welfare content (no node filter)
2. Show content related to a specific welfare category (with node filter)

### With Department Content
For views filtering by department:
- Content: Department reference field (= [contextual filter])

Use contextual filter mode to pass department node ID as argument.

## Troubleshooting

### Block Shows "No view selected"
- Ensure you've selected a view in the block configuration
- Check that the view exists and is enabled

### Display Dropdown Empty
- Verify the selected view has available displays
- Check if the view is properly configured

### No Results Shown
- Verify the node ID filter matches existing content
- Check if the filtered node has associated content in the view
- Ensure the view's base filters don't conflict with the node filter

### Contextual Filter Not Working
- Verify the view has contextual filters configured
- Check the contextual filter position matches your configuration
- Ensure the contextual filter accepts the correct argument type

### Performance Issues
- Use appropriate cache duration for your content update frequency
- Consider the complexity of the view query
- Check if the view has proper database indexing

## Advanced Configuration

### Custom Contextual Filters
When using contextual filters, your view should be configured with:
1. Add contextual filter for the field you want to filter by
2. Configure "When the filter value is NOT available" behavior
3. Set validation criteria if needed
4. Configure multiple contextual filters for complex filtering

### View Optimization
For best performance:
1. Add database indexes for filtered fields
2. Use appropriate view caching settings
3. Limit result sets with reasonable items per page
4. Use Views query optimization techniques
