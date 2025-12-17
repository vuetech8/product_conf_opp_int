<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\PaymentService;
use Drupal\Core\Datetime\DateFormatterInterface;

/**
 * Controller for payment reports and admin interface.
 */
class PaymentReportsController extends ControllerBase {

  /**
   * The payment service.
   *
   * @var \Drupal\avt_conference\Service\PaymentService
   */
  protected $paymentService;

  /**
   * The date formatter service.
   *
   * @var \Drupal\Core\Datetime\DateFormatterInterface
   */
  protected $dateFormatter;

  /**
   * Constructs a PaymentReportsController object.
   *
   * @param \Drupal\avt_conference\Service\PaymentService $payment_service
   *   The payment service.
   * @param \Drupal\Core\Datetime\DateFormatterInterface $date_formatter
   *   The date formatter service.
   */
  public function __construct(PaymentService $payment_service, DateFormatterInterface $date_formatter) {
    $this->paymentService = $payment_service;
    $this->dateFormatter = $date_formatter;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.payment_service'),
      $container->get('date.formatter')
    );
  }

  /**
   * Displays the payment transactions list.
   *
   * @return array
   *   A render array.
   */
  public function transactionsList() {
    $build = [];

    // Filters
    $status = \Drupal::request()->query->get('status');
    $payment_method = \Drupal::request()->query->get('payment_method');
    $conference_id = \Drupal::request()->query->get('conference');

    $build['filters'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['payment-filters']],
    ];

    $build['filters']['form_start'] = [
      '#markup' => '<form method="get" class="filters-form">',
    ];

    $build['filters']['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#options' => [
        '' => $this->t('- All -'),
        'pending' => $this->t('Pending'),
        'success' => $this->t('Success'),
        'failed' => $this->t('Failed'),
        'pending_verification' => $this->t('Pending Verification'),
        'refunded' => $this->t('Refunded'),
      ],
      '#default_value' => $status,
      '#attributes' => ['name' => 'status'],
    ];

    $build['filters']['payment_method'] = [
      '#type' => 'select',
      '#title' => $this->t('Payment Method'),
      '#options' => [
        '' => $this->t('- All -'),
        'razorpay' => $this->t('Razorpay'),
        'paypal' => $this->t('PayPal'),
        'stripe' => $this->t('Stripe'),
        'offline' => $this->t('Offline'),
      ],
      '#default_value' => $payment_method,
      '#attributes' => ['name' => 'payment_method'],
    ];

    // Get all conferences for filter
    $conferences = $this->entityTypeManager()
      ->getStorage('node')
      ->loadByProperties(['type' => 'conference']);
    
    $conference_options = ['' => $this->t('- All Conferences -')];
    foreach ($conferences as $conf) {
      $conference_options[$conf->id()] = $conf->getTitle();
    }

    $build['filters']['conference'] = [
      '#type' => 'select',
      '#title' => $this->t('Conference'),
      '#options' => $conference_options,
      '#default_value' => $conference_id,
      '#attributes' => ['name' => 'conference'],
    ];

    $build['filters']['submit'] = [
      '#markup' => '<button type="submit" class="button">' . $this->t('Filter') . '</button>',
    ];

    $build['filters']['reset'] = [
      '#markup' => ' <a href="' . Url::fromRoute('avt_conference.payment_transactions')->toString() . '" class="button">' . $this->t('Reset') . '</a>',
    ];

    $build['filters']['form_end'] = [
      '#markup' => '</form>',
    ];

    // Build query
    $query = \Drupal::database()->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt')
      ->orderBy('created', 'DESC');

    if ($status) {
      $query->condition('status', $status);
    }
    if ($payment_method) {
      $query->condition('payment_method', $payment_method);
    }
    if ($conference_id) {
      $query->condition('conference_id', $conference_id);
    }

    // Pagination
    $query = $query->extend('Drupal\Core\Database\Query\PagerSelectExtender')
      ->limit(50);

    $transactions = $query->execute()->fetchAll();

    // Build table
    $header = [
      $this->t('ID'),
      $this->t('User'),
      $this->t('Conference'),
      $this->t('Amount'),
      $this->t('Method'),
      $this->t('Status'),
      $this->t('Date'),
      $this->t('Actions'),
    ];

    $rows = [];
    foreach ($transactions as $transaction) {
      $user = $this->entityTypeManager()->getStorage('user')->load($transaction->user_id);
      $conference = $this->entityTypeManager()->getStorage('node')->load($transaction->conference_id);

      $actions = [];
      
      // View details link
      $actions[] = Link::createFromRoute(
        $this->t('View'),
        'avt_conference.transaction_details',
        ['transaction_id' => $transaction->id]
      )->toString();

      // Verify link for pending verification
      if ($transaction->status === 'pending_verification') {
        $actions[] = Link::createFromRoute(
          $this->t('Verify'),
          'avt_conference.verify_payment',
          ['transaction_id' => $transaction->id]
        )->toString();
      }

      $rows[] = [
        $transaction->id,
        $user ? $user->getDisplayName() : $this->t('Unknown'),
        $conference ? $conference->getTitle() : $this->t('Unknown'),
        $transaction->currency . ' ' . number_format($transaction->amount, 2),
        ucfirst($transaction->payment_method),
        [
          'data' => [
            '#markup' => '<span class="status-badge status-' . $transaction->status . '">' . ucfirst(str_replace('_', ' ', $transaction->status)) . '</span>',
          ],
        ],
        $this->dateFormatter->format($transaction->created, 'short'),
        ['data' => ['#markup' => implode(' | ', $actions)]],
      ];
    }

    $build['table'] = [
      '#type' => 'table',
      '#header' => $header,
      '#rows' => $rows,
      '#empty' => $this->t('No transactions found.'),
      '#attributes' => ['class' => ['payment-transactions-table']],
    ];

    $build['pager'] = [
      '#type' => 'pager',
    ];

    // Add export link
    $build['export'] = [
      '#markup' => '<div class="export-links">' . 
        Link::createFromRoute(
          $this->t('Export to CSV'),
          'avt_conference.export_transactions',
          [],
          ['query' => \Drupal::request()->query->all()]
        )->toString() . 
        '</div>',
    ];

    // Add CSS
    $build['#attached']['library'][] = 'avt_conference/payment_reports';

    return $build;
  }

  /**
   * Displays transaction details.
   *
   * @param int $transaction_id
   *   The transaction ID.
   *
   * @return array
   *   A render array.
   */
  public function transactionDetails($transaction_id) {
    $transaction = $this->paymentService->getTransaction($transaction_id);

    if (!$transaction) {
      throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException();
    }

    $user = $this->entityTypeManager()->getStorage('user')->load($transaction->user_id);
    $conference = $this->entityTypeManager()->getStorage('node')->load($transaction->conference_id);

    $build = [
      '#type' => 'container',
      '#attributes' => ['class' => ['transaction-details']],
    ];

    $build['header'] = [
      '#markup' => '<h2>' . $this->t('Transaction #@id', ['@id' => $transaction->id]) . '</h2>',
    ];

    $build['info'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['transaction-info']],
    ];

    $info_items = [
      $this->t('Status') => '<span class="status-badge status-' . $transaction->status . '">' . ucfirst(str_replace('_', ' ', $transaction->status)) . '</span>',
      $this->t('Amount') => $transaction->currency . ' ' . number_format($transaction->amount, 2),
      $this->t('Payment Method') => ucfirst($transaction->payment_method),
      $this->t('User') => $user ? Link::fromTextAndUrl($user->getDisplayName(), $user->toUrl())->toString() : $this->t('Unknown'),
      $this->t('Conference') => $conference ? Link::fromTextAndUrl($conference->getTitle(), $conference->toUrl())->toString() : $this->t('Unknown'),
      $this->t('Registration ID') => $transaction->registration_id,
      $this->t('Transaction ID') => $transaction->transaction_id ?: $this->t('N/A'),
      $this->t('Created') => $this->dateFormatter->format($transaction->created, 'long'),
      $this->t('Last Updated') => $this->dateFormatter->format($transaction->changed, 'long'),
    ];

    if ($transaction->payment_date) {
      $info_items[$this->t('Payment Date')] = $this->dateFormatter->format($transaction->payment_date, 'long');
    }

    if ($transaction->verified_by) {
      $verifier = $this->entityTypeManager()->getStorage('user')->load($transaction->verified_by);
      $info_items[$this->t('Verified By')] = $verifier ? $verifier->getDisplayName() : $this->t('Unknown');
      $info_items[$this->t('Verification Date')] = $this->dateFormatter->format($transaction->verification_date, 'long');
    }

    $list = '<dl>';
    foreach ($info_items as $label => $value) {
      $list .= '<dt>' . $label . '</dt><dd>' . $value . '</dd>';
    }
    $list .= '</dl>';

    $build['info']['list'] = [
      '#markup' => $list,
    ];

    // Show payment proof if available
    if ($transaction->payment_proof_fid) {
      $file = $this->entityTypeManager()->getStorage('file')->load($transaction->payment_proof_fid);
      if ($file) {
        $build['proof'] = [
          '#type' => 'container',
          '#attributes' => ['class' => ['payment-proof']],
        ];

        $build['proof']['title'] = [
          '#markup' => '<h3>' . $this->t('Payment Proof') . '</h3>',
        ];

        $build['proof']['file'] = [
          '#theme' => 'file_link',
          '#file' => $file,
        ];

        // If it's an image, show preview
        if (in_array($file->getMimeType(), ['image/jpeg', 'image/jpg', 'image/png'])) {
          $build['proof']['preview'] = [
            '#theme' => 'image',
            '#uri' => $file->getFileUri(),
            '#alt' => $this->t('Payment proof'),
            '#attributes' => ['class' => ['payment-proof-image']],
          ];
        }
      }
    }

    // Show gateway response if available
    if ($transaction->gateway_response) {
      $response = json_decode($transaction->gateway_response, TRUE);
      if ($response) {
        $build['gateway_response'] = [
          '#type' => 'details',
          '#title' => $this->t('Gateway Response'),
          '#open' => FALSE,
        ];

        $build['gateway_response']['data'] = [
          '#markup' => '<pre>' . htmlspecialchars(json_encode($response, JSON_PRETTY_PRINT)) . '</pre>',
        ];
      }
    }

    // Actions
    if ($transaction->status === 'pending_verification') {
      $build['actions'] = [
        '#type' => 'container',
        '#attributes' => ['class' => ['transaction-actions']],
      ];

      $build['actions']['verify'] = [
        '#type' => 'link',
        '#title' => $this->t('Verify Payment'),
        '#url' => Url::fromRoute('avt_conference.verify_payment', ['transaction_id' => $transaction->id]),
        '#attributes' => ['class' => ['button', 'button--primary']],
      ];

      $build['actions']['reject'] = [
        '#type' => 'link',
        '#title' => $this->t('Reject Payment'),
        '#url' => Url::fromRoute('avt_conference.reject_payment', ['transaction_id' => $transaction->id]),
        '#attributes' => ['class' => ['button', 'button--danger']],
      ];
    }

    $build['back'] = [
      '#type' => 'link',
      '#title' => $this->t('Back to Transactions'),
      '#url' => Url::fromRoute('avt_conference.payment_transactions'),
      '#attributes' => ['class' => ['button']],
    ];

    $build['#attached']['library'][] = 'avt_conference/payment_reports';

    return $build;
  }

  /**
   * Exports transactions to CSV.
   */
  public function exportTransactions() {
    $status = \Drupal::request()->query->get('status');
    $payment_method = \Drupal::request()->query->get('payment_method');
    $conference_id = \Drupal::request()->query->get('conference');

    // Build query
    $query = \Drupal::database()->select('avt_conference_payment_transactions', 'pt')
      ->fields('pt')
      ->orderBy('created', 'DESC');

    if ($status) {
      $query->condition('status', $status);
    }
    if ($payment_method) {
      $query->condition('payment_method', $payment_method);
    }
    if ($conference_id) {
      $query->condition('conference_id', $conference_id);
    }

    $transactions = $query->execute()->fetchAll();

    // Prepare CSV data
    $csv_data = [];
    $csv_data[] = [
      'ID',
      'User ID',
      'User Name',
      'Conference ID',
      'Conference Name',
      'Registration ID',
      'Amount',
      'Currency',
      'Payment Method',
      'Transaction ID',
      'Status',
      'Payment Date',
      'Created Date',
      'Last Updated',
    ];

    foreach ($transactions as $transaction) {
      $user = $this->entityTypeManager()->getStorage('user')->load($transaction->user_id);
      $conference = $this->entityTypeManager()->getStorage('node')->load($transaction->conference_id);

      $csv_data[] = [
        $transaction->id,
        $transaction->user_id,
        $user ? $user->getDisplayName() : '',
        $transaction->conference_id,
        $conference ? $conference->getTitle() : '',
        $transaction->registration_id,
        $transaction->amount,
        $transaction->currency,
        $transaction->payment_method,
        $transaction->transaction_id ?: '',
        $transaction->status,
        $transaction->payment_date ? date('Y-m-d H:i:s', $transaction->payment_date) : '',
        date('Y-m-d H:i:s', $transaction->created),
        date('Y-m-d H:i:s', $transaction->changed),
      ];
    }

    // Create CSV file
    $filename = 'payment-transactions-' . date('Y-m-d-His') . '.csv';
    
    $response = new \Symfony\Component\HttpFoundation\StreamedResponse(function() use ($csv_data) {
      $output = fopen('php://output', 'w');
      foreach ($csv_data as $row) {
        fputcsv($output, $row);
      }
      fclose($output);
    });

    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename . '"');

    return $response;
  }

  /**
   * Displays payment statistics dashboard.
   *
   * @return array
   *   A render array.
   */
  public function dashboard() {
    $build = [];

    $build['title'] = [
      '#markup' => '<h1>' . $this->t('Payment Dashboard') . '</h1>',
    ];

    // Get overall statistics
    $stats = $this->paymentService->getPaymentStatistics();

    $build['overall_stats'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['payment-stats-grid']],
    ];

    $stat_items = [
      'total_revenue' => [
        'label' => $this->t('Total Revenue'),
        'value' => 'INR ' . number_format($stats['total_revenue'] ?? 0, 2),
        'class' => 'stat-revenue',
      ],
      'total_transactions' => [
        'label' => $this->t('Total Transactions'),
        'value' => $stats['total_transactions'] ?? 0,
        'class' => 'stat-transactions',
      ],
      'successful_payments' => [
        'label' => $this->t('Successful Payments'),
        'value' => $stats['successful_payments'] ?? 0,
        'class' => 'stat-success',
      ],
      'pending_verification' => [
        'label' => $this->t('Pending Verification'),
        'value' => $stats['pending_verification'] ?? 0,
        'class' => 'stat-pending',
      ],
      'failed_payments' => [
        'label' => $this->t('Failed Payments'),
        'value' => $stats['failed_payments'] ?? 0,
        'class' => 'stat-failed',
      ],
    ];

    foreach ($stat_items as $key => $item) {
      $build['overall_stats'][$key] = [
        '#markup' => '<div class="stat-card ' . $item['class'] . '">
          <div class="stat-label">' . $item['label'] . '</div>
          <div class="stat-value">' . $item['value'] . '</div>
        </div>',
      ];
    }

    // Quick links
    $build['quick_links'] = [
      '#type' => 'container',
      '#attributes' => ['class' => ['quick-links']],
    ];

    $build['quick_links']['title'] = [
      '#markup' => '<h2>' . $this->t('Quick Links') . '</h2>',
    ];

    $links = [
      Link::createFromRoute($this->t('View All Transactions'), 'avt_conference.payment_transactions'),
      Link::createFromRoute($this->t('Pending Verifications'), 'avt_conference.payment_transactions', [], ['query' => ['status' => 'pending_verification']]),
      Link::createFromRoute($this->t('Failed Payments'), 'avt_conference.payment_transactions', [], ['query' => ['status' => 'failed']]),
      Link::createFromRoute($this->t('Configure Payment Gateways'), 'entity.payment_gateway_config.collection'),
    ];

    $build['quick_links']['list'] = [
      '#theme' => 'item_list',
      '#items' => $links,
    ];

    $build['#attached']['library'][] = 'avt_conference/payment_reports';

    return $build;
  }

}
