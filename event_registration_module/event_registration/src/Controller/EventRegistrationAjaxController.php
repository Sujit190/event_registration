<?php

namespace Drupal\event_registration\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\event_registration\Service\EventRegistrationStorage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;

/**
 * Returns AJAX responses for Event Registration.
 */
class EventRegistrationAjaxController extends ControllerBase {

  /**
   * The storage service.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationStorage
   */
  protected $storage;

  /**
   * Constructs an EventRegistrationAjaxController object.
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
   * Returns event dates for a given category.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with event dates.
   */
  public function getEventDates(Request $request) {
    $category = $request->query->get('category');

    if (!$category) {
      return new JsonResponse(['error' => 'Category is required'], 400);
    }

    $event_dates = $this->storage->getEventDatesByCategory($category);

    return new JsonResponse($event_dates);
  }

  /**
   * Returns event names for a given category and date.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with event names.
   */
  public function getEventNames(Request $request) {
    $category = $request->query->get('category');
    $event_date = $request->query->get('event_date');

    if (!$category || !$event_date) {
      return new JsonResponse(['error' => 'Category and event date are required'], 400);
    }

    $event_names = $this->storage->getEventNamesByCategoryAndDate($category, $event_date);

    return new JsonResponse($event_names);
  }

  /**
   * Returns event names for admin listing based on date.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with event names.
   */
  public function getAdminEvents(Request $request) {
    $event_date = $request->query->get('event_date');

    if (!$event_date) {
      return new JsonResponse(['error' => 'Event date is required'], 400);
    }

    $events = $this->storage->getEventsByDate($event_date);

    return new JsonResponse($events);
  }

  /**
   * Returns registrations for admin listing.
   *
   * @param \Symfony\Component\HttpFoundation\Request $request
   *   The request object.
   *
   * @return \Symfony\Component\HttpFoundation\JsonResponse
   *   JSON response with registrations and count.
   */
  public function getAdminRegistrations(Request $request) {
    $event_date = $request->query->get('event_date');
    $event_config_id = $request->query->get('event_name');

    $registrations = $this->storage->getRegistrations($event_date, $event_config_id);
    $count = $this->storage->getRegistrationsCount($event_date, $event_config_id);

    $data = [
      'count' => $count,
      'registrations' => [],
    ];

    foreach ($registrations as $registration) {
      $event_config = $this->storage->getEventConfig($registration->event_config_id);
      $data['registrations'][] = [
        'name' => $registration->full_name,
        'email' => $registration->email,
        'event_date' => $registration->event_date,
        'college_name' => $registration->college_name,
        'department' => $registration->department,
        'event_name' => $event_config ? $event_config->event_name : 'N/A',
        'submission_date' => date('Y-m-d H:i:s', $registration->created),
      ];
    }

    return new JsonResponse($data);
  }

}
