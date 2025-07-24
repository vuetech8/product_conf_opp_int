# Node View Block

## Overview
The Node View Block is part of the IIST Dynamic Blocks module. It allows you to display any specific node content with all its custom fields, layouts, and view mode configurations within a block.

## Features
- **Node Selection**: Select any node by autocomplete search or enter Node ID manually
- **View Mode Support**: Choose from any available view mode (Full content, Teaser, custom view modes)
- **Flexible Title Options**: Show node title, use custom title, or no title
- **Performance Optimized**: Configurable caching with multiple duration options
- **Access Control**: Respects node access permissions
- **Layout Builder Compatible**: Works with any custom layouts configured for the node

## Use Cases
1. **Featured Content**: Display a specific featured article or page anywhere on your site
2. **Cross-referencing**: Show related content from different sections
3. **Landing Pages**: Create custom landing pages by combining multiple nodes
4. **Department Spotlights**: Highlight specific department information
5. **News/Announcements**: Feature important announcements across different pages

## Configuration Options

### Node Selection
- **Autocomplete Search**: Start typing to find nodes by title
- **Manual Node ID**: Enter the exact node ID if you know it
- The block validates that the selected node exists and you have permission to view it

### Display Options
- **View Mode**: 
  - Full content (shows all fields as configured)
  - Teaser (summary view)
  - Any custom view modes configured for the content type
- **Show Title**: Toggle whether to display the node's title
- **Custom Block Title**: Override with a custom title for the block

### Performance Settings
- **Cache Duration**: 
  - No cache (for frequently changing content)
  - 5 minutes to 24 hours (for stable content)
  - Permanent cache (for static content)

## Technical Details

### Cache Management
- Automatically includes node cache tags for proper invalidation
- Respects user permissions in cache contexts
- Configurable cache duration for performance optimization

### Template System
- Uses `node-view-block.html.twig` template
- Includes CSS styling via `node_view_block` library
- Preprocess function adds useful variables:
  - `node_type`: The content type of the node
  - `node_id`: The node ID
  - `node_url`: The canonical URL of the node

### Security
- Validates node existence before rendering
- Respects Drupal's node access control system
- Form validation prevents selection of inaccessible nodes

## Usage Examples

### Example 1: Department Spotlight
```
Block Title: "Department Spotlight"
Node: Select your department node
View Mode: Full content
Show Title: Yes
Cache: 6 hours
```

### Example 2: Featured Research
```
Block Title: "Current Research Focus"
Node: Select research project node  
View Mode: Teaser
Show Title: No (use custom title)
Cache: 2 hours
```

### Example 3: Quick Links Section
```
Block Title: "Important Links"
Node: Select page with link collection
View Mode: Custom "links_only" view mode
Show Title: No
Cache: 24 hours
```

## Integration with Layout Builder
This block works seamlessly with Layout Builder. When you select a node that has custom layouts configured:
- All layout sections will be rendered
- Custom field arrangements are preserved  
- Block layouts within the node are maintained
- Responsive configurations are respected

## Troubleshooting

### Block Shows "No node selected"
- Ensure you've selected a node in the block configuration
- Check that the node ID is valid if entered manually

### Block Shows "Permission denied"
- Verify you have permission to view the selected node
- Check if the node is published
- Ensure the content type allows the current user role to view

### Content Not Displaying as Expected
- Verify the selected view mode is configured for the content type
- Check if the view mode has the fields you expect to see
- Ensure the node has content in the fields for the selected view mode

### Performance Issues
- Reduce cache duration for frequently updated content
- Use longer cache durations for stable content
- Consider the complexity of the node's view mode and fields
