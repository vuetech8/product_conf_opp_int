#!/bin/bash

echo "Cleaning up old conference system configurations..."

# Remove old content types
echo "Removing old content types..."
lando drush config:delete node.type.abstract -y 2>/dev/null || echo "abstract content type already removed"
lando drush config:delete node.type.conference_abstract -y 2>/dev/null || echo "conference_abstract content type already removed"  
lando drush config:delete node.type.conference_committee -y 2>/dev/null || echo "conference_committee content type already removed"
lando drush config:delete node.type.conference_speaker -y 2>/dev/null || echo "conference_speaker content type already removed"

# Remove field storage configurations
echo "Removing field storage configurations..."
lando drush config:delete field.storage.node.field_abstract_authors -y 2>/dev/null || echo "field_abstract_authors storage already removed"
lando drush config:delete field.storage.node.field_abstract_content -y 2>/dev/null || echo "field_abstract_content storage already removed"
lando drush config:delete field.storage.node.field_abstract_keywords -y 2>/dev/null || echo "field_abstract_keywords storage already removed"
lando drush config:delete field.storage.node.field_abstract_status -y 2>/dev/null || echo "field_abstract_status storage already removed"
lando drush config:delete field.storage.node.field_abstract_webform -y 2>/dev/null || echo "field_abstract_webform storage already removed"
lando drush config:delete field.storage.node.field_committee_bio -y 2>/dev/null || echo "field_committee_bio storage already removed"
lando drush config:delete field.storage.node.field_committee_designation -y 2>/dev/null || echo "field_committee_designation storage already removed"
lando drush config:delete field.storage.node.field_committee_email -y 2>/dev/null || echo "field_committee_email storage already removed"
lando drush config:delete field.storage.node.field_committee_info -y 2>/dev/null || echo "field_committee_info storage already removed"
lando drush config:delete field.storage.node.field_committee_organization -y 2>/dev/null || echo "field_committee_organization storage already removed"
lando drush config:delete field.storage.node.field_committee_photo -y 2>/dev/null || echo "field_committee_photo storage already removed"
lando drush config:delete field.storage.node.field_committee_role -y 2>/dev/null || echo "field_committee_role storage already removed"
lando drush config:delete field.storage.node.field_speaker_biography -y 2>/dev/null || echo "field_speaker_biography storage already removed"
lando drush config:delete field.storage.node.field_speaker_designation -y 2>/dev/null || echo "field_speaker_designation storage already removed"
lando drush config:delete field.storage.node.field_speaker_email -y 2>/dev/null || echo "field_speaker_email storage already removed"
lando drush config:delete field.storage.node.field_speaker_expertise -y 2>/dev/null || echo "field_speaker_expertise storage already removed"
lando drush config:delete field.storage.node.field_speaker_organization -y 2>/dev/null || echo "field_speaker_organization storage already removed"
lando drush config:delete field.storage.node.field_speaker_photo -y 2>/dev/null || echo "field_speaker_photo storage already removed"
lando drush config:delete field.storage.node.field_speaker_website -y 2>/dev/null || echo "field_speaker_website storage already removed"
lando drush config:delete field.storage.node.field_speakers_info -y 2>/dev/null || echo "field_speakers_info storage already removed"

# Remove user roles
echo "Removing old user roles..."
lando drush config:delete user.role.conference_speaker -y 2>/dev/null || echo "conference_speaker role already removed"

# Remove webforms
echo "Removing old webforms..."
lando drush config:delete webform.webform.conference_abstract_submission -y 2>/dev/null || echo "conference_abstract_submission webform already removed"

echo "Cleanup completed!"
echo "Rebuilding cache..."
lando drush cache:rebuild

echo "All old configurations have been cleaned up!"