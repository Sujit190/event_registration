<?php

namespace Drupal\event_registration\Service;

use Drupal\Core\Database\Connection;

/**
 * Service for handling event registration storage operations.
 */
class EventRegistrationStorage {

  /**
   * The database connection.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $database;

  /**
   * Constructs an EventRegistrationStorage object.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   The database connection.
   */
  public function __construct(Connection $database) {
    $this->database = $database;
  }

  /**
   * Saves an event configuration.
   *
   * @param array $data
   *   The event configuration data.
   *
   * @return int
   *   The ID of the saved event configuration.
   */
  public function saveEventConfig(array $data) {
    return $this->database->insert('event_configuration')
      ->fields([
        'registration_start_date' => $data['registration_start_date'],
        'registration_end_date' => $data['registration_end_date'],
        'event_date' => $data['event_date'],
        'event_name' => $data['event_name'],
        'category' => $data['category'],
        'created' => time(),
      ])
      ->execute();
  }

  /**
   * Gets all event categories.
   *
   * @return array
   *   Array of unique categories.
   */
  public function getEventCategories() {
    $query = $this->database->select('event_configuration', 'ec')
      ->fields('ec', ['category'])
      ->distinct()
      ->orderBy('category');

    $result = $query->execute();
    $categories = [];

    foreach ($result as $row) {
      $categories[$row->category] = $row->category;
    }

    return $categories;
  }

  /**
   * Gets event dates for a specific category.
   *
   * @param string $category
   *   The event category.
   *
   * @return array
   *   Array of event dates.
   */
  public function getEventDatesByCategory($category) {
    $current_time = time();

    $query = $this->database->select('event_configuration', 'ec')
      ->fields('ec', ['event_date'])
      ->condition('ec.category', $category)
      ->distinct()
      ->orderBy('event_date');

    // Filter by registration dates.
    $query->where('UNIX_TIMESTAMP(ec.registration_start_date) <= :current_time', [':current_time' => $current_time]);
    $query->where('UNIX_TIMESTAMP(ec.registration_end_date) >= :current_time', [':current_time' => $current_time]);

    $result = $query->execute();
    $dates = [];

    foreach ($result as $row) {
      $dates[$row->event_date] = $row->event_date;
    }

    return $dates;
  }

  /**
   * Gets event names for a specific category and date.
   *
   * @param string $category
   *   The event category.
   * @param string $event_date
   *   The event date.
   *
   * @return array
   *   Array of event configurations.
   */
  public function getEventNamesByCategoryAndDate($category, $event_date) {
    $current_time = time();

    $query = $this->database->select('event_configuration', 'ec')
      ->fields('ec', ['id', 'event_name'])
      ->condition('ec.category', $category)
      ->condition('ec.event_date', $event_date)
      ->orderBy('event_name');

    // Filter by registration dates.
    $query->where('UNIX_TIMESTAMP(ec.registration_start_date) <= :current_time', [':current_time' => $current_time]);
    $query->where('UNIX_TIMESTAMP(ec.registration_end_date) >= :current_time', [':current_time' => $current_time]);

    $result = $query->execute();
    $events = [];

    foreach ($result as $row) {
      $events[$row->id] = $row->event_name;
    }

    return $events;
  }

  /**
   * Checks if a registration already exists.
   *
   * @param string $email
   *   The email address.
   * @param string $event_date
   *   The event date.
   *
   * @return bool
   *   TRUE if registration exists, FALSE otherwise.
   */
  public function registrationExists($email, $event_date) {
    $query = $this->database->select('event_registration', 'er')
      ->fields('er', ['id'])
      ->condition('er.email', $email)
      ->condition('er.event_date', $event_date)
      ->range(0, 1);

    return (bool) $query->execute()->fetchField();
  }

  /**
   * Saves a registration.
   *
   * @param array $data
   *   The registration data.
   *
   * @return int
   *   The ID of the saved registration.
   */
  public function saveRegistration(array $data) {
    return $this->database->insert('event_registration')
      ->fields([
        'full_name' => $data['full_name'],
        'email' => $data['email'],
        'college_name' => $data['college_name'],
        'department' => $data['department'],
        'category' => $data['category'],
        'event_date' => $data['event_date'],
        'event_config_id' => $data['event_config_id'],
        'created' => time(),
      ])
      ->execute();
  }

  /**
   * Gets event configuration by ID.
   *
   * @param int $id
   *   The event configuration ID.
   *
   * @return object|null
   *   The event configuration object or NULL.
   */
  public function getEventConfig($id) {
    return $this->database->select('event_configuration', 'ec')
      ->fields('ec')
      ->condition('ec.id', $id)
      ->execute()
      ->fetchObject();
  }

  /**
   * Gets all registrations with optional filters.
   *
   * @param string|null $event_date
   *   Optional event date filter.
   * @param int|null $event_config_id
   *   Optional event configuration ID filter.
   *
   * @return array
   *   Array of registration records.
   */
  public function getRegistrations($event_date = NULL, $event_config_id = NULL) {
    $query = $this->database->select('event_registration', 'er')
      ->fields('er');

    if ($event_date) {
      $query->condition('er.event_date', $event_date);
    }

    if ($event_config_id) {
      $query->condition('er.event_config_id', $event_config_id);
    }

    $query->orderBy('er.created', 'DESC');

    return $query->execute()->fetchAll();
  }

  /**
   * Gets count of registrations.
   *
   * @param string|null $event_date
   *   Optional event date filter.
   * @param int|null $event_config_id
   *   Optional event configuration ID filter.
   *
   * @return int
   *   Count of registrations.
   */
  public function getRegistrationsCount($event_date = NULL, $event_config_id = NULL) {
    $query = $this->database->select('event_registration', 'er');

    if ($event_date) {
      $query->condition('er.event_date', $event_date);
    }

    if ($event_config_id) {
      $query->condition('er.event_config_id', $event_config_id);
    }

    return (int) $query->countQuery()->execute()->fetchField();
  }

  /**
   * Gets all event dates from configurations.
   *
   * @return array
   *   Array of event dates.
   */
  public function getAllEventDates() {
    $query = $this->database->select('event_configuration', 'ec')
      ->fields('ec', ['event_date'])
      ->distinct()
      ->orderBy('event_date', 'DESC');

    $result = $query->execute();
    $dates = [];

    foreach ($result as $row) {
      $dates[$row->event_date] = $row->event_date;
    }

    return $dates;
  }

  /**
   * Gets event names for admin listing by date.
   *
   * @param string $event_date
   *   The event date.
   *
   * @return array
   *   Array of event configurations.
   */
  public function getEventsByDate($event_date) {
    $query = $this->database->select('event_configuration', 'ec')
      ->fields('ec', ['id', 'event_name', 'category'])
      ->condition('ec.event_date', $event_date)
      ->orderBy('event_name');

    $result = $query->execute();
    $events = [];

    foreach ($result as $row) {
      $events[$row->id] = $row->event_name . ' (' . $row->category . ')';
    }

    return $events;
  }

}
