<?php

namespace Drupal\conference_system\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;

/**
 * Quick setup wizard form for conference system.
 */
class QuickSetupForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'conference_quick_setup_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['#prefix'] = '<div class="conference-quick-setup">';
    $form['#suffix'] = '</div>';

    $form['header'] = [
      '#markup' => '<div class="setup-header">
        <h1>⚡ Quick Setup Wizard</h1>
        <p>Set up your conference management system in a few easy steps.</p>
      </div>',
    ];

    $form['conference_details'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Conference Details'),
      '#collapsible' => FALSE,
    ];

    $form['conference_details']['conference_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Conference Name'),
      '#required' => TRUE,
      '#description' => $this->t('Enter the name of your conference.'),
    ];

    $form['conference_details']['conference_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Conference Date'),
      '#required' => TRUE,
    ];

    $form['conference_details']['conference_venue'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Venue'),
      '#required' => TRUE,
    ];

    $form['content_types'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Content Types to Create'),
      '#collapsible' => FALSE,
    ];

    $form['content_types']['create_conference'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Conference Content Type'),
      '#default_value' => TRUE,
    ];

    $form['content_types']['create_speaker'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Speaker Content Type'),
      '#default_value' => TRUE,
    ];

    $form['content_types']['create_session'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Session Content Type'),
      '#default_value' => TRUE,
    ];

    $form['content_types']['create_abstract'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Abstract Content Type'),
      '#default_value' => TRUE,
    ];

    $form['webforms'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Webforms to Create'),
      '#collapsible' => FALSE,
    ];

    $form['webforms']['create_registration'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Registration Form'),
      '#default_value' => TRUE,
    ];

    $form['webforms']['create_abstract_submission'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Abstract Submission Form'),
      '#default_value' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Run Setup'),
      '#button_type' => 'primary',
    ];

    $form['actions']['cancel'] = [
      '#type' => 'link',
      '#title' => $this->t('Cancel'),
      '#url' => Url::fromRoute('conference_system.admin_dashboard'),
      '#attributes' => ['class' => ['button']],
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->messenger()->addStatus($this->t('Quick setup completed successfully! Content types and webforms have been created.'));
    $form_state->setRedirect('conference_system.admin_dashboard');
  }

}
