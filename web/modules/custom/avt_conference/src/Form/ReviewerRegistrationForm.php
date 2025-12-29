<?php

namespace Drupal\avt_conference\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\user\Entity\User;
use Drupal\Core\Url;
use Drupal\node\Entity\Node;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Password\PasswordGeneratorInterface;
use Drupal\Core\Mail\MailManagerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Provides a reviewer registration form.
 *
 * This form creates a new user account with the 'reviewer' role.
 * It can be shared via URL for reviewers to self-register.
 */
class ReviewerRegistrationForm extends FormBase {

  /**
   * The password generator service.
   *
   * @var \Drupal\Core\Password\PasswordGeneratorInterface
   */
  protected $passwordGenerator;

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a new ReviewerRegistrationForm.
   */
  public function __construct(PasswordGeneratorInterface $password_generator, MailManagerInterface $mail_manager, LoggerChannelFactoryInterface $logger_factory) {
    $this->passwordGenerator = $password_generator;
    $this->mailManager = $mail_manager;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('password_generator'),
      $container->get('plugin.manager.mail'),
      $container->get('logger.factory')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'avt_conference_reviewer_registration_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Check if user is already logged in
    if (\Drupal::currentUser()->isAuthenticated()) {
      $form['already_logged_in'] = [
        '#type' => 'markup',
        '#markup' => '<div class="messages messages--warning">' . $this->t('You are already logged in. If you want to register as a reviewer, please <a href="@logout">log out</a> first.', [
          '@logout' => Url::fromRoute('user.logout')->toString(),
        ]) . '</div>',
      ];
      return $form;
    }

    $form['#prefix'] = '<div class="container my-4"><div class="row justify-content-center"><div class="col-lg-9 col-xl-8">';
    $form['#suffix'] = '</div></div></div>';
    $form['#attributes']['class'][] = 'reviewer-registration-form';

    $form['intro'] = [
      '#type' => 'markup',
      '#markup' => '<div class="alert alert-info registration-intro mb-4"><p class="mb-0">' . $this->t('Register as a reviewer to participate in the abstract review process for conferences. After registration, you will be assigned to specific conferences by the conference administrators.') . '</p></div>',
    ];

    // Personal Information
    $form['personal_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Personal Information'),
      '#attributes' => [
        'class' => ['border', 'rounded', 'p-3', 'mb-4', 'bg-white', 'shadow-sm'],
      ],
    ];

    $form['personal_info']['first_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('First Name'),
      '#required' => TRUE,
      '#maxlength' => 64,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="row"><div class="col-md-6 mb-3">',
      '#suffix' => '</div>',
    ];

    $form['personal_info']['last_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Last Name'),
      '#required' => TRUE,
      '#maxlength' => 64,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="col-md-6 mb-3">',
      '#suffix' => '</div></div>',
    ];

    $form['personal_info']['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#description' => $this->t('This will be your username and used for all communications.'),
      '#required' => TRUE,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="row"><div class="col-12 mb-3">',
      '#suffix' => '</div></div>',
    ];

    // Account Password
    $form['account'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Account Security'),
      '#attributes' => [
        'class' => ['border', 'rounded', 'p-3', 'mb-4', 'bg-white', 'shadow-sm'],
      ],
    ];

    $form['account']['pass'] = [
      '#type' => 'password_confirm',
      '#title' => $this->t('Password'),
      '#description' => $this->t('Password must be at least 8 characters long.'),
      '#required' => TRUE,
      '#title_display' => 'invisible',
    ];

    // Professional Information
    $form['professional_info'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Professional Information'),
      '#attributes' => [
        'class' => ['border', 'rounded', 'p-3', 'mb-4', 'bg-white', 'shadow-sm'],
      ],
    ];

    $form['professional_info']['organization'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Organization/Institution'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="row"><div class="col-md-6 mb-3">',
      '#suffix' => '</div>',
    ];

    $form['professional_info']['designation'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Designation/Title'),
      '#maxlength' => 128,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="col-md-6 mb-3">',
      '#suffix' => '</div></div>',
    ];

    $form['professional_info']['expertise'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Areas of Expertise'),
      '#description' => $this->t('Please list your research areas or expertise relevant to reviewing abstracts (one per line or comma-separated).'),
      '#rows' => 3,
      '#attributes' => ['class' => ['form-control']],
      '#prefix' => '<div class="row"><div class="col-12 mb-3">',
      '#suffix' => '</div></div>',
    ];

    // Conference Interest (Optional)
    $form['conference_interest'] = [
      '#type' => 'fieldset',
      '#title' => $this->t('Conference Interest'),
      '#description' => $this->t('Select conferences you are interested in reviewing for. The conference admin will confirm your assignment.'),
      '#attributes' => [
        'class' => ['border', 'rounded', 'p-3', 'mb-4', 'bg-white', 'shadow-sm'],
      ],
    ];

    // Load active conferences
    $conference_options = $this->getActiveConferences();
    if (!empty($conference_options)) {
      $form['conference_interest']['interested_conferences'] = [
        '#type' => 'checkboxes',
        '#title' => $this->t('Interested Conferences'),
        '#options' => $conference_options,
        '#description' => $this->t('You can select multiple conferences.'),
      ];
    }
    else {
      $form['conference_interest']['no_conferences'] = [
        '#type' => 'markup',
        '#markup' => '<p><em>' . $this->t('No active conferences available at the moment.') . '</em></p>',
      ];
    }

    // Terms
    $form['terms'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('I agree to serve as a reviewer and provide fair and unbiased reviews of submitted abstracts.'),
      '#required' => TRUE,
      '#prefix' => '<div class="mb-3">',
      '#suffix' => '</div>',
    ];

    $form['actions'] = [
      '#type' => 'actions',
      '#attributes' => [
        'class' => ['mt-4', 'd-flex', 'gap-2', 'align-items-center'],
      ],
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register as Reviewer'),
      '#button_type' => 'primary',
      '#attributes' => ['class' => ['btn', 'btn-primary', 'px-4']],
    ];

    $form['login_link'] = [
      '#type' => 'markup',
      '#markup' => '<div class="login-link mt-3 text-muted"><p class="mb-0">' . $this->t('Already have an account? <a href="@login">Log in here</a>', [
        '@login' => Url::fromRoute('user.login')->toString(),
      ]) . '</p></div>',
    ];

    return $form;
  }

  /**
   * Get active conferences for selection.
   */
  protected function getActiveConferences() {
    $options = [];
    
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'conference')
      ->condition('status', 1)
      ->sort('title', 'ASC')
      ->accessCheck(FALSE);
    
    $conference_ids = $query->execute();
    
    if (!empty($conference_ids)) {
      $conferences = Node::loadMultiple($conference_ids);
      foreach ($conferences as $conference) {
        $options[$conference->id()] = $conference->getTitle();
      }
    }
    
    return $options;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $email = $form_state->getValue('email');
    
    // Check if email is already registered
    $existing_user = user_load_by_mail($email);
    if ($existing_user) {
      $form_state->setErrorByName('email', $this->t('This email address is already registered. Please <a href="@login">log in</a> or use a different email.', [
        '@login' => Url::fromRoute('user.login')->toString(),
      ]));
    }
    
    // Check if username (email) is already taken
    $existing_username = user_load_by_name($email);
    if ($existing_username) {
      $form_state->setErrorByName('email', $this->t('This email address is already in use as a username.'));
    }
    
    // Validate password length
    $pass = $form_state->getValue('pass');
    if (strlen($pass) < 8) {
      $form_state->setErrorByName('pass', $this->t('Password must be at least 8 characters long.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();
    
    try {
      // Create the user account
      $user = User::create([
        'name' => $values['email'],
        'mail' => $values['email'],
        'pass' => $values['pass'],
        'status' => 1, // Active
        'roles' => ['reviewer'], // Assign reviewer role
      ]);
      
      // Set additional fields if they exist
      if ($user->hasField('field_first_name')) {
        $user->set('field_first_name', $values['first_name']);
      }
      if ($user->hasField('field_last_name')) {
        $user->set('field_last_name', $values['last_name']);
      }
      if ($user->hasField('field_organization')) {
        $user->set('field_organization', $values['organization']);
      }
      if ($user->hasField('field_designation')) {
        $user->set('field_designation', $values['designation']);
      }
      
      $user->save();
      
      // Store expertise and conference interests in the reviewer table
      $database = \Drupal::database();
      $interested_conferences = array_filter($values['interested_conferences'] ?? []);
      $expertise = $values['expertise'] ?? '';
      
      if (!empty($interested_conferences) && $database->schema()->tableExists('avt_conference_reviewer_conferences')) {
        foreach ($interested_conferences as $conference_id) {
          // Insert as pending - admin will approve
          $database->merge('avt_conference_reviewer_conferences')
            ->keys([
              'reviewer_uid' => $user->id(),
              'conference_id' => $conference_id,
            ])
            ->fields([
              'reviewer_uid' => $user->id(),
              'conference_id' => $conference_id,
              'status' => 'pending', // Pending admin approval
              'expertise_areas' => $expertise,
              'notes' => $this->t('Self-registered reviewer - pending approval'),
              'assigned_by' => 0, // Self-registered
              'assigned_at' => \Drupal::time()->getRequestTime(),
            ])
            ->execute();
        }
      }
      
      // Log the registration
      $this->loggerFactory->get('avt_conference')->notice('Reviewer registered: @email (UID: @uid)', [
        '@email' => $values['email'],
        '@uid' => $user->id(),
      ]);
      
      // Send welcome email
      $this->sendWelcomeEmail($user, $values);
      
      // Show success message
      $this->messenger()->addStatus($this->t('Thank you for registering as a reviewer! Your account has been created. You can now <a href="@login">log in</a> with your email and password.', [
        '@login' => Url::fromRoute('user.login')->toString(),
      ]));
      
      // Redirect to thank you page or login
      $form_state->setRedirect('user.login');
      
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_conference')->error('Reviewer registration failed: @error', [
        '@error' => $e->getMessage(),
      ]);
      $this->messenger()->addError($this->t('An error occurred during registration. Please try again or contact the administrator.'));
    }
  }

  /**
   * Send welcome email to the newly registered reviewer.
   */
  protected function sendWelcomeEmail(User $user, array $values) {
    $site_config = \Drupal::config('system.site');
    $site_name = $site_config->get('name');
    $login_url = Url::fromRoute('user.login', [], ['absolute' => TRUE])->toString();
    
    $params = [
      'subject' => $this->t('Welcome to @site - Reviewer Registration Confirmed', ['@site' => $site_name]),
      'body' => $this->t("Dear @first_name @last_name,

Thank you for registering as a reviewer at @site.

Your account has been created successfully. You can log in using:
- Email: @email
- Password: (the password you chose during registration)

Login URL: @login_url

As a reviewer, you will be able to:
- Review abstracts assigned to you
- Provide scores and comments on submissions
- Help evaluate academic contributions

The conference administrators will assign you to specific conferences. You will receive notifications when abstracts are assigned for your review.

If you have any questions, please contact the conference organizers.

Best regards,
@site Team", [
        '@first_name' => $values['first_name'],
        '@last_name' => $values['last_name'],
        '@site' => $site_name,
        '@email' => $values['email'],
        '@login_url' => $login_url,
      ]),
    ];
    
    try {
      $this->mailManager->mail('avt_conference', 'reviewer_welcome', $user->getEmail(), $user->getPreferredLangcode(), $params);
    }
    catch (\Exception $e) {
      $this->loggerFactory->get('avt_conference')->warning('Failed to send reviewer welcome email: @error', [
        '@error' => $e->getMessage(),
      ]);
    }
  }

}
