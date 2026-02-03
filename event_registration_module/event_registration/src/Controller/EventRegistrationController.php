<?php

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\event_registration\Service\EventRegistrationStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Returns responses for Event Registration routes.
 */
class EventRegistrationController extends ControllerBase {

  /**
   * The storage service.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationStorage
   */
  protected $storage;

  /**
   * Constructs an EventRegistrationController object.
   *
   * @param \Drupal\event_registration\Service\EventRegistrationStorage $storage
   *   The storage service.
   */
  public function __construct(EventRegistrationStorage $storage) {
    $this->storage = $storage;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('event_registration.storage')
    );
  }

  /**
   * Displays the event registrations listing page.
   *
   * @return array
   *   A render array.
   */
  public function listRegistrations() {
    $build = [];

    // Get all event dates.
    $event_dates = $this->storage->getAllEventDates();

    $build['filters'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'admin-filters-wrapper'],
    ];

    $build['filters']['event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#options' => ['' => $this->t('- Select Event Date -')] + $event_dates,
      '#attributes' => ['id' => 'admin-event-date-filter'],
    ];

    $build['filters']['event_name'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#options' => ['' => $this->t('- Select Event Name -')],
      '#attributes' => ['id' => 'admin-event-name-filter'],
      '#prefix' => '<div id="admin-event-name-wrapper">',
      '#suffix' => '</div>',
    ];

    $build['filters']['export'] = [
      '#type' => 'link',
      '#title' => $this->t('Export as CSV'),
      '#url' => \Drupal\Core\Url::fromRoute('event_registration.export_csv'),
      '#attributes' => [
        'class' => ['button', 'button--primary'],
        'id' => 'export-csv-link',
      ],
    ];

    $build['participant_count'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'participant-count-wrapper'],
      '#markup' => '<div id="participant-count"></div>',
    ];

    $build['registrations_table'] = [
      '#type' => 'container',
      '#attributes' => ['id' => 'registrations-table-wrapper'],
      '#markup' => '<div id="registrations-table"></div>',
    ];

    // Add JavaScript for AJAX functionality.
    $build['#attached']['library'][] = 'event_registration/admin-listing';

    return $build;
  }

  /**
   * Exports registrations as CSV.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\Response
   *   The CSV response.
   */
  public function exportCsv(Request $request) {
    $event_date = $request->query->get('event_date');
    $event_config_id = $request->query->get('event_name');

    $registrations = $this->storage->getRegistrations($event_date, $event_config_id);

    // Prepare CSV content.
    $csv_data = [];
    $csv_data[] = [
      'ID',
      'Full Name',
      'Email',
      'College Name',
      'Department',
      'Category',
      'Event Date',
      'Event Name',
      'Submission Date',
    ];

    foreach ($registrations as $registration) {
      $event_config = $this->storage->getEventConfig($registration->event_config_id);
      $csv_data[] = [
        $registration->id,
        $registration->full_name,
        $registration->email,
        $registration->college_name,
        $registration->department,
        $registration->category,
        $registration->event_date,
        $event_config ? $event_config->event_name : 'N/A',
        date('Y-m-d H:i:s', $registration->created),
      ];
    }

    // Generate CSV content.
    $output = fopen('php://temp', 'r+');
    foreach ($csv_data as $row) {
      fputcsv($output, $row);
    }
    rewind($output);
    $csv_content = stream_get_contents($output);
    fclose($output);

    // Create response.
    $response = new Response($csv_content);
    $response->headers->set('Content-Type', 'text/csv');
    $response->headers->set('Content-Disposition', 'attachment; filename="event_registrations_' . date('Y-m-d_H-i-s') . '.csv"');

    return $response;
  }

}
