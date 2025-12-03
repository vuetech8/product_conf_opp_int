#!/bin/bash

echo "=== Testing Multi-Preference Detection ==="
echo ""

# Get faculty preferences using drush
lando drush ev "\$service = \Drupal::service('avt_internship.multi_preference_review'); \$prefs = \$service->getFacultyPreferences(122, 7); echo 'Preferences found: ' . count(\$prefs) . PHP_EOL; print_r(\$prefs);"

echo ""
echo "=== Check Topic Field Names ==="
lando drush sqlq "SELECT n.nid, n.title, GROUP_CONCAT(fd.field_name) as fields FROM node_field_data n LEFT JOIN field_config fc ON fc.entity_type = 'node' LEFT JOIN field_config_instance fci ON fci.field_name = fc.field_name LEFT JOIN field_data_field_faculty_supervisor fd ON fd.entity_id = n.nid WHERE n.nid IN (455, 456, 457) GROUP BY n.nid, n.title;"
