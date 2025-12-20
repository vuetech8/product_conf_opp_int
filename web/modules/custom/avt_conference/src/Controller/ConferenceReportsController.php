<?php

namespace Drupal\avt_conference\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Link;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\avt_conference\Service\ReportAssignmentService;
use Drupal\avt_conference\Service\CsvExportService;
use Drupal\avt_conference\Service\PdfExportService;
use Drupal\avt_conference\Helper\ReportManagerHelper;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpFoundation\Request;
use Drupal\webform\Entity\Webform;
use Drupal\webform\Entity\WebformSubmission;

/**
 * Controller for conference reports and export functionality.
 */
class ConferenceReportsController extends ControllerBase {

  /**
   * The report assignment service.
   *
   * @var \Drupal\avt_conference\Service\ReportAssignmentService
   */
  protected $reportAssignment;

  /**
   * The CSV export service.
   *
   * @var \Drupal\avt_conference\Service\CsvExportService
   */
  protected $csvExport;

  /**
   * The PDF export service.
   *
   * @var \Drupal\avt_conference\Service\PdfExportService
   */
  protected $pdfExport;

  /**
   * Constructs a ConferenceReportsController.
   */
  public function __construct(
    ReportAssignmentService $report_assignment,
    CsvExportService $csv_export,
    PdfExportService $pdf_export
  ) {
    $this->reportAssignment = $report_assignment;
    $this->csvExport = $csv_export;
    $this->pdfExport = $pdf_export;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('avt_conference.report_assignment'),
      $container->get('avt_conference.csv_export'),
      $container->get('avt_conference.pdf_export')
    );
  }

  /**
   * View reports for a specific conference.
   */
  public function conferenceReports($conference_id) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Check access
    if (!ReportManagerHelper::hasConferenceAccess($uid, $conference_id)) {
      throw new AccessDeniedHttpException('You do not have access to this conference.');
    }

    $conference = \Drupal\node\Entity\Node::load($conference_id);
    if (!$conference || $conference->bundle() !== 'conference') {
      throw new NotFoundHttpException('Conference not found.');
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header report-manager-header">
        <div class="title-block">
          <h1>📊 Conference Reports</h1>
          <p>' . htmlspecialchars($conference->getTitle()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">📊</span>
          <span class="role-text">Report Manager</span>
        </div>
      </div>',
    ];

    // Back button
    $back_url = Url::fromRoute('avt_conference.report_manager_dashboard')->toString();
    $build['back'] = [
      '#markup' => '<div class="mb-3">
        <a href="' . $back_url . '" class="btn btn-secondary">← Back to Dashboard</a>
      </div>',
    ];

    // Get webforms for this conference
    $webform_field = $conference->get('field_conference_webforms');
    
    if ($webform_field->isEmpty()) {
      $build['no_webforms'] = [
        '#markup' => '<div class="alert alert-info">
          <h3>No Webforms Found</h3>
          <p>This conference does not have any webforms configured yet.</p>
        </div>',
      ];
      return $build;
    }

    // Export all button
    $export_all_url = Url::fromRoute('avt_conference.report_export_conference_csv', [
      'conference_id' => $conference_id,
    ])->toString();
    
    $build['export_all'] = [
      '#markup' => '<div class="mb-4">
        <a href="' . $export_all_url . '" class="btn btn-success btn-lg">📥 Export All Conference Data (CSV)</a>
      </div>',
    ];

    // Webforms section
    $build['webforms_section'] = [
      '#markup' => '<div class="dashboard-section">
        <h2>📋 Webforms in this Conference</h2>
        <div class="webforms-grid">',
    ];

    foreach ($webform_field as $item) {
      $webform_id = $item->target_id;
      $webform = Webform::load($webform_id);
      
      if (!$webform) {
        continue;
      }

      $submission_count = ReportManagerHelper::getSubmissionCount($webform_id);
      
      $view_url = Url::fromRoute('avt_conference.report_manager_webform', [
        'webform_id' => $webform_id,
      ])->toString();

      $export_csv_url = Url::fromRoute('avt_conference.report_export_csv', [
        'webform_id' => $webform_id,
      ])->toString();

      $build['webforms_section']['#markup'] .= '
      <div class="webform-card">
        <div class="webform-card-header">
          <h3>📝 ' . htmlspecialchars($webform->label()) . '</h3>
        </div>
        <div class="webform-card-body">
          <div class="webform-stats">
            <div class="stat-large">' . $submission_count . '</div>
            <div class="stat-label">Total Submissions</div>
          </div>
          <div class="webform-description">
            ' . ($webform->get('description') ? '<p>' . htmlspecialchars($webform->get('description')) . '</p>' : '') . '
          </div>
        </div>
        <div class="webform-card-footer">
          <a href="' . $view_url . '" class="btn btn-primary">👁️ View Data</a>
          <a href="' . $export_csv_url . '" class="btn btn-success">📥 Export CSV</a>
        </div>
      </div>';
    }

    $build['webforms_section']['#markup'] .= '</div></div>';

    return $build;
  }

  /**
   * View submissions for a specific webform.
   */
  public function webformSubmissions($webform_id, Request $request) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Check access
    if (!ReportManagerHelper::canExportCsv($uid, $webform_id)) {
      throw new AccessDeniedHttpException('You do not have access to this webform.');
    }

    $webform = Webform::load($webform_id);
    if (!$webform) {
      throw new NotFoundHttpException('Webform not found.');
    }

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header report-manager-header">
        <div class="title-block">
          <h1>📋 ' . htmlspecialchars($webform->label()) . '</h1>
          <p>Webform Submissions</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">📊</span>
          <span class="role-text">Report Manager</span>
        </div>
      </div>',
    ];

    // Back button
    $conference_id = ReportManagerHelper::getConferenceIdFromWebform($webform_id);
    $back_url = $conference_id 
      ? Url::fromRoute('avt_conference.report_manager_conference', ['conference_id' => $conference_id])->toString()
      : Url::fromRoute('avt_conference.report_manager_dashboard')->toString();
    
    $build['back'] = [
      '#markup' => '<div class="mb-3">
        <a href="' . $back_url . '" class="btn btn-secondary">← Back</a>
      </div>',
    ];

    // Export buttons
    $export_csv_url = Url::fromRoute('avt_conference.report_export_csv', [
      'webform_id' => $webform_id,
    ])->toString();

    $build['export_buttons'] = [
      '#markup' => '<div class="mb-4">
        <a href="' . $export_csv_url . '" class="btn btn-success">📥 Export All as CSV</a>
      </div>',
    ];

    // Get submissions
    $page = $request->query->get('page', 0);
    $limit = 50;
    $offset = $page * $limit;
    
    $submissions = ReportManagerHelper::getWebformSubmissions($webform_id, $limit, $offset);
    $total_count = ReportManagerHelper::getSubmissionCount($webform_id);

    // Submissions table
    if (!empty($submissions)) {
      $rows = [];
      
      foreach ($submissions as $submission_data) {
        $submission = $submission_data['entity'];
        $user = $submission_data['user'];
        
        $view_url = Url::fromRoute('avt_conference.report_manager_submission', [
          'submission_id' => $submission->id(),
        ])->toString();

        $export_pdf_url = Url::fromRoute('avt_conference.report_export_pdf', [
          'submission_id' => $submission->id(),
        ])->toString();

        $rows[] = [
          $submission->id(),
          $user ? htmlspecialchars($user->getDisplayName()) : 'Anonymous',
          $user ? htmlspecialchars($user->getEmail()) : 'N/A',
          date('M d, Y H:i', $submission_data['created']),
          '<a href="' . $view_url . '" class="btn btn-sm btn-primary">👁️ View</a> ' .
          '<a href="' . $export_pdf_url . '" class="btn btn-sm btn-danger">📄 PDF</a>',
        ];
      }

      $build['submissions_table'] = [
        '#type' => 'table',
        '#header' => ['ID', 'Name', 'Email', 'Submitted', 'Actions'],
        '#rows' => $rows,
        '#attributes' => ['class' => ['table', 'table-striped']],
      ];

      // Pagination info
      $build['pagination_info'] = [
        '#markup' => '<div class="mt-3">
          <p>Showing ' . ($offset + 1) . ' - ' . min($offset + $limit, $total_count) . ' of ' . $total_count . ' submissions</p>
        </div>',
      ];
    }
    else {
      $build['no_submissions'] = [
        '#markup' => '<div class="alert alert-info">
          <h3>No Submissions Yet</h3>
          <p>This webform has not received any submissions.</p>
        </div>',
      ];
    }

    return $build;
  }

  /**
   * View a single submission.
   */
  public function viewSubmission($submission_id) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    $submission = WebformSubmission::load($submission_id);
    if (!$submission) {
      throw new NotFoundHttpException('Submission not found.');
    }

    $webform_id = $submission->getWebform()->id();
    
    // Check access
    if (!ReportManagerHelper::canExportCsv($uid, $webform_id)) {
      throw new AccessDeniedHttpException('You do not have access to this submission.');
    }

    $webform = $submission->getWebform();
    $data = $submission->getData();
    $elements = $webform->getElementsDecodedAndFlattened();

    $build = [];
    $build['#attached']['library'][] = 'avt_conference/dashboard-styles';

    // Header
    $build['header'] = [
      '#markup' => '<div class="dashboard-header report-manager-header">
        <div class="title-block">
          <h1>📄 Submission Details</h1>
          <p>' . htmlspecialchars($webform->label()) . '</p>
        </div>
        <div class="dashboard-role-badge">
          <span class="role-icon">📊</span>
          <span class="role-text">Report Manager</span>
        </div>
      </div>',
    ];

    // Back button
    $back_url = Url::fromRoute('avt_conference.report_manager_webform', [
      'webform_id' => $webform_id,
    ])->toString();
    
    $build['back'] = [
      '#markup' => '<div class="mb-3">
        <a href="' . $back_url . '" class="btn btn-secondary">← Back to Submissions</a>
      </div>',
    ];

    // Export buttons
    $export_pdf_url = Url::fromRoute('avt_conference.report_export_pdf', [
      'submission_id' => $submission_id,
    ])->toString();

    $build['export_buttons'] = [
      '#markup' => '<div class="mb-4">
        <a href="' . $export_pdf_url . '" class="btn btn-danger">📄 Export as PDF</a>
      </div>',
    ];

    // Meta information
    $user = $submission->getOwner();
    $build['meta'] = [
      '#markup' => '<div class="submission-meta card mb-4">
        <div class="card-body">
          <h3>Submission Information</h3>
          <p><strong>Submission ID:</strong> ' . $submission->id() . '</p>
          <p><strong>Submitted by:</strong> ' . htmlspecialchars($user->getDisplayName()) . '</p>
          <p><strong>Email:</strong> ' . htmlspecialchars($user->getEmail()) . '</p>
          <p><strong>Submission Date:</strong> ' . date('F d, Y H:i:s', $submission->getCreatedTime()) . '</p>
        </div>
      </div>',
    ];

    // Submission data
    $data_html = '<div class="submission-data card">
      <div class="card-body">
        <h3>Submission Data</h3>';

    foreach ($elements as $key => $element) {
      if (isset($element['#type']) && !in_array($element['#type'], ['webform_markup', 'processed_text'])) {
        $label = $element['#title'] ?? $key;
        $value = $data[$key] ?? '';

        if (is_array($value)) {
          $value = implode(', ', $value);
        }

        if (empty($value)) {
          $value = '<em>(Not provided)</em>';
        }

        $data_html .= '<div class="field-group mb-3">
          <div class="field-label"><strong>' . htmlspecialchars($label) . '</strong></div>
          <div class="field-value">' . nl2br(htmlspecialchars($value)) . '</div>
        </div>';
      }
    }

    $data_html .= '</div></div>';

    $build['submission_data'] = [
      '#markup' => $data_html,
    ];

    return $build;
  }

  /**
   * Export webform submissions to CSV.
   */
  public function exportCsv($webform_id) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Check access
    if (!ReportManagerHelper::canExportCsv($uid, $webform_id)) {
      throw new AccessDeniedHttpException('You do not have permission to export this data.');
    }

    return $this->csvExport->exportToCsv($webform_id);
  }

  /**
   * Export entire conference data to CSV.
   */
  public function exportConferenceCsv($conference_id) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Check access
    if (!ReportManagerHelper::hasConferenceAccess($uid, $conference_id)) {
      throw new AccessDeniedHttpException('You do not have access to this conference.');
    }

    return $this->csvExport->exportConferenceToCsv($conference_id);
  }

  /**
   * Export single submission to PDF.
   */
  public function exportPdf($submission_id) {
    $current_user = $this->currentUser();
    $uid = $current_user->id();

    // Check access
    if (!ReportManagerHelper::canExportPdf($uid, $submission_id)) {
      throw new AccessDeniedHttpException('You do not have permission to export this submission.');
    }

    return $this->pdfExport->exportSubmissionToPdf($submission_id);
  }

  /**
   * Get conference title for route title callback.
   */
  public function getConferenceTitle($conference_id) {
    $conference = \Drupal\node\Entity\Node::load($conference_id);
    if ($conference) {
      return $this->t('Reports: @title', ['@title' => $conference->getTitle()]);
    }
    return $this->t('Conference Reports');
  }

  /**
   * Get webform title for route title callback.
   */
  public function getWebformTitle($webform_id) {
    $webform = Webform::load($webform_id);
    if ($webform) {
      return $this->t('Submissions: @title', ['@title' => $webform->label()]);
    }
    return $this->t('Webform Submissions');
  }

}
