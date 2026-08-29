<?php

declare(strict_types=1);

/**
 * Updates only the known public AVT branding and contact records.
 *
 * Run with: drush php:script scripts/sanitize_avt_branding.php
 *
 * Internal configuration keys, entity IDs, applicant submissions, and user
 * accounts are intentionally left untouched.
 */

const AVT_DUMMY_EMAIL = 'contact@avtinstitute.example';
const AVT_DUMMY_PHONE = '+91 00000 00000';

/**
 * Sanitize a user-visible string without modifying machine keys.
 */
function avt_sanitize_string(string $value): string {
  $value = str_ireplace(
    [
      'Indian Institute of Space Science and Technology (IIST)',
      'Indian Institute of Space Science and Technology',
      'IIST Opportunity Institute',
    ],
    'AVT Institute',
    $value,
  );

  $value = preg_replace(
    '#https?://(?:www\.)?[a-z0-9.-]*iist[a-z0-9.-]*(?:/[^\s"\'<>]*)?#i',
    'https://avtinstitute.example',
    $value,
  ) ?? $value;

  $value = preg_replace(
    '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
    AVT_DUMMY_EMAIL,
    $value,
  ) ?? $value;

  $value = preg_replace(
    '/[A-Z0-9._%+\-]+\s*(?:\[at\]|\(at\)|\sat\s)[A-Z0-9.\-]+\.[A-Z]{2,}/i',
    AVT_DUMMY_EMAIL,
    $value,
  ) ?? $value;

  $value = str_ireplace(
    ['iist.ac.in', 'iist.cygnusdvlp.in'],
    'avtinstitute.example',
    $value,
  );

  $value = preg_replace(
    '/(?<!\d)(?:\+?\d{1,3}[\s-])?(?:\d{3,5}[\s-])\d{5,}(?:\s*\/\s*\d{5,})?(?!\d)/',
    AVT_DUMMY_PHONE,
    $value,
  ) ?? $value;

  $value = preg_replace('/\b[6-9]\d{9}\b/', AVT_DUMMY_PHONE, $value) ?? $value;
  $value = str_replace('IIST/', 'AVT/', $value);
  $value = str_replace(
    '/themes/custom/iist_theme/assets/images/iist-logo.png',
    '/themes/custom/opportunity_bootstrap/assets/logo.png',
    $value,
  );

  return str_replace('IIST', 'AVT Institute', $value);
}

/**
 * Recursively sanitize configuration values while preserving array keys.
 */
function avt_sanitize_config_value(mixed $value): mixed {
  if (is_string($value)) {
    return avt_sanitize_string($value);
  }

  if (is_array($value)) {
    foreach ($value as $key => $item) {
      $value[$key] = avt_sanitize_config_value($item);
    }
  }

  return $value;
}

$config_names = [
  'system.site',
  'contact.form.feedback',
  'stage_file_proxy.settings',
  'webform.webform.iist_reference_verification_form',
  'webform.webform.job_application_for_faculty_posi',
  'webform.webform.post_doctoral_fellowship_pdf_abd',
  'webform.webform.post_doctoral_fellowship_pdf_ext',
  'webform.webform.post_doctoral_fellowship_pdf_fac',
  'webform.webform.post_doctoral_fellowship_pdf_pos',
  'webform.webform.post_doctoral_fellowship_pdf_sen',
];

$config_factory = \Drupal::configFactory();
$updated_configs = 0;

foreach ($config_names as $config_name) {
  $config = $config_factory->getEditable($config_name);
  $original = $config->getRawData();
  $sanitized = avt_sanitize_config_value($original);

  if ($sanitized !== $original) {
    $config->setData($sanitized)->save(TRUE);
    $updated_configs++;
  }
}

// The Contact Us page contains one known inline block. Create recoverable
// revisions and update only that block and its Layout Builder reference.
$block_storage = \Drupal::entityTypeManager()->getStorage('block_content');
$block = $block_storage->load(43);
$node = \Drupal\node\Entity\Node::load(427);

if (!$block || !$node || $node->getTitle() !== 'Contact Us') {
  throw new \RuntimeException('The expected Contact Us page or inline block was not found.');
}

$block->setInfo('AVT Institute Help Desk');
$block->set('body', [
  'value' => '<div class="avt-contact-details"><p><strong>Email</strong><br><a href="mailto:' . AVT_DUMMY_EMAIL . '">' . AVT_DUMMY_EMAIL . '</a></p><p><strong>Phone</strong><br><a href="tel:+910000000000">' . AVT_DUMMY_PHONE . '</a></p></div>',
  'summary' => '',
  'format' => 'full_html',
]);
$block->setNewRevision(TRUE);
$block->setRevisionCreationTime(\Drupal::time()->getRequestTime());
$block->setRevisionLogMessage('Replace legacy contact details with AVT Institute placeholders.');
$block->save();

$component_uuid = '37d6f6cb-3d87-49be-864c-a92f383ecd01';
$component = $node->get('layout_builder__layout')
  ->getSection(0)
  ->getComponent($component_uuid);
$configuration = $component->toArray()['configuration'];
$configuration['label'] = 'AVT Institute Help Desk';
$configuration['block_id'] = (string) $block->id();
$configuration['block_revision_id'] = (string) $block->getRevisionId();
$component->setConfiguration($configuration);

$node->setNewRevision(TRUE);
$node->setRevisionCreationTime(\Drupal::time()->getRequestTime());
$node->setRevisionLogMessage('Update public AVT Institute contact information.');
$node->save();

echo sprintf(
  "Updated the Contact Us page and %d known public configurations.\n",
  $updated_configs,
);
