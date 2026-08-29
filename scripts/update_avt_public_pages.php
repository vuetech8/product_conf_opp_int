<?php

declare(strict_types=1);

/**
 * Removes legacy branding from the known public opportunity-page blocks.
 *
 * Run after sanitize_avt_branding.php with:
 * drush php:script scripts/update_avt_public_pages.php
 */

if (!function_exists('avt_public_sanitize')) {
  function avt_public_sanitize(string $value): string {
    $value = str_ireplace(
      [
        'Indian Institute of Space Science and Technology (IIST)',
        'Indian Institute of Space Science and Technology',
      ],
      'AVT Institute',
      $value,
    );
    $value = preg_replace(
      '/[A-Z0-9._%+\-]+(?:@|\s*\[at\]\s*)[A-Z0-9.\-]+\.[A-Z]{2,}/i',
      'contact@avtinstitute.example',
      $value,
    ) ?? $value;
    $value = str_ireplace('iist.ac.in', 'avtinstitute.example', $value);
    $value = str_replace('IIST/', 'AVT/', $value);

    return str_replace('IIST', 'AVT Institute', $value);
  }
}

/**
 * Sanitize one precisely identified Layout Builder inline block.
 */
function avt_update_inline_block(int $node_id, string $component_uuid): bool {
  $node = \Drupal\node\Entity\Node::load($node_id);
  if (!$node) {
    throw new \RuntimeException("Expected node {$node_id} was not found.");
  }

  $component = $node->get('layout_builder__layout')
    ->getSection(0)
    ->getComponent($component_uuid);
  $configuration = $component->toArray()['configuration'];
  $revision_id = (int) ($configuration['block_revision_id'] ?? 0);
  $block_storage = \Drupal::entityTypeManager()->getStorage('block_content');
  $block = $revision_id ? $block_storage->loadRevision($revision_id) : NULL;

  if (!$block) {
    throw new \RuntimeException("Expected block revision for node {$node_id} was not found.");
  }

  $changed = FALSE;
  $new_label = avt_public_sanitize($block->label());
  if ($new_label !== $block->label()) {
    $block->setInfo($new_label);
    $configuration['label'] = $new_label;
    $changed = TRUE;
  }

  if ($block->hasField('body') && !$block->get('body')->isEmpty()) {
    $body = $block->get('body')->first();
    $old_value = (string) $body->value;
    $new_value = match ($node_id) {
      431 => '<p>AVT Institute welcomes accomplished educators and researchers who are committed to excellent teaching, meaningful scholarship, and collaborative innovation.</p><p>Review the current faculty notifications for eligibility, department requirements, supporting documents, and application deadlines.</p>',
      432 => '<p>Administrative professionals at AVT Institute support academic programmes, research operations, campus services, finance, human resources, and institutional development.</p><p>Open roles and complete application instructions are published in the current recruitment notices.</p>',
      433 => '<p>AVT Institute offers professional and technical opportunities across laboratories, student services, facilities, information technology, and general administration.</p><p>Review each current notification for role-specific qualifications, experience requirements, and closing dates.</p>',
      435 => '<p>Explore faculty, administrative, technical, and professional opportunities at AVT Institute. Each recruitment notice includes the required qualifications, experience, documents, and application deadline.</p>',
      436 => '<p>Discover doctoral, post-doctoral, project, and research pathways at AVT Institute. Select a category below to review programme information and current official notices.</p>',
      440 => '<div class="avt-contact-details"><p><strong>Email</strong><br><a href="mailto:contact@avtinstitute.example">contact@avtinstitute.example</a></p><p><strong>Phone</strong><br><a href="tel:+910000000000">+91 00000 00000</a></p></div>',
      default => avt_public_sanitize($old_value),
    };
    if ($new_value !== $old_value) {
      $body->value = $new_value;
      $changed = TRUE;
    }
  }

  $new_title = avt_public_sanitize($node->getTitle());
  if ($new_title !== $node->getTitle()) {
    $node->setTitle($new_title);
    $changed = TRUE;
  }

  if (!$changed) {
    return FALSE;
  }

  $block->setNewRevision(TRUE);
  $block->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $block->setRevisionLogMessage('Replace legacy public branding with AVT Institute.');
  $block->save();

  $configuration['block_id'] = (string) $block->id();
  $configuration['block_revision_id'] = (string) $block->getRevisionId();
  $component->setConfiguration($configuration);

  if ($node->hasField('metatag') && !$node->get('metatag')->isEmpty()) {
    $metatags = $node->get('metatag')->getValue();
    array_walk_recursive($metatags, static function (&$value): void {
      if (is_string($value)) {
        $value = avt_public_sanitize($value);
      }
    });
    $node->set('metatag', $metatags);
  }

  $node->setNewRevision(TRUE);
  $node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $node->setRevisionLogMessage('Replace legacy public branding with AVT Institute.');
  $node->save();

  return TRUE;
}

$targets = [
  [431, 'e53ca005-4534-4b68-9d3b-b7a0f7920f6f'],
  [432, 'e53ca005-4534-4b68-9d3b-b7a0f7920f6f'],
  [433, 'e53ca005-4534-4b68-9d3b-b7a0f7920f6f'],
  [435, 'c4f13ab4-3ea1-4f30-ad5d-063a564a3415'],
  [436, 'c4f13ab4-3ea1-4f30-ad5d-063a564a3415'],
  [437, 'c401676e-102f-4da3-acaf-4ce43e618b67'],
  [437, '99d6af6c-df2a-43f0-8566-65a70ff10b53'],
  [438, 'c401676e-102f-4da3-acaf-4ce43e618b67'],
  [439, 'c401676e-102f-4da3-acaf-4ce43e618b67'],
  [434, 'e53ca005-4534-4b68-9d3b-b7a0f7920f6f'],
  [440, 'c401676e-102f-4da3-acaf-4ce43e618b67'],
];

$updated = 0;
foreach ($targets as [$node_id, $component_uuid]) {
  $updated += avt_update_inline_block($node_id, $component_uuid) ? 1 : 0;
}

// This reusable sidebar is shared only by the four research information pages.
$sidebar_storage = \Drupal::entityTypeManager()->getStorage('block_content');
$sidebar_ids = $sidebar_storage->getQuery()
  ->accessCheck(FALSE)
  ->condition('uuid', 'ac90aca7-18aa-43a4-9d55-f8bd435dabe7')
  ->execute();
$sidebar = $sidebar_storage->load(reset($sidebar_ids));

if (!$sidebar) {
  throw new \RuntimeException('The expected research sidebar block was not found.');
}

$sidebar_body = '<div class="left-menubar"><ul>'
  . '<li><a href="/research-positions/post-doctoral-programme">AVT Institute Post-doctoral Programme</a></li>'
  . '<li><a href="/research-positions/how-apply">How to Apply</a></li>'
  . '<li><a href="/research-positions/selection-procedure">Selection Procedure</a></li>'
  . '<li><a href="/research-positions/contacts">Contact Us</a></li>'
  . '</ul></div>';

if ((string) $sidebar->get('body')->value !== $sidebar_body) {
  $sidebar->set('body', [
    'value' => $sidebar_body,
    'summary' => '',
    'format' => 'full_html',
  ]);
  $sidebar->setNewRevision(TRUE);
  $sidebar->setRevisionCreationTime(\Drupal::time()->getRequestTime());
  $sidebar->setRevisionLogMessage('Update AVT Institute branding and research-page links.');
  $sidebar->save();
  $updated++;
}

echo "Updated {$updated} precisely identified public content records.\n";
