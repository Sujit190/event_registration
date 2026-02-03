<?php

namespace Drupal\event_registration\Service;

use Drupal\event_registration\Service\EventRegistrationStorage;

/**
 * Service for validating event registration data.
 */
class EventRegistrationValidator {

  /**
   * The storage service.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationStorage
   */
  protected $storage;

  /**
   * Constructs an EventRegistrationValidator object.
   *
   * @param \Drupal\event_registration\Service\EventRegistrationStorage $storage
   *   The storage service.
   */
  public function __construct(EventRegistrationStorage $storage) {
    $this->storage = $storage;
  }

  /**
   * Validates email format.
   *
   * @param string $email
   *   The email address to validate.
   *
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  public function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== FALSE;
  }

  /**
   * Validates text field for special characters.
   *
   * @param string $text
   *   The text to validate.
   *
   * @return bool
   *   TRUE if valid (no special characters), FALSE otherwise.
   */
  public function validateTextField($text) {
    // Allow only letters, numbers, spaces, hyphens, and apostrophes.
    return preg_match("/^[a-zA-Z0-9\s\-']+$/", $text) === 1;
  }

  /**
   * Checks for duplicate registration.
   *
   * @param string $email
   *   The email address.
   * @param string $event_date
   *   The event date.
   *
   * @return bool
   *   TRUE if duplicate exists, FALSE otherwise.
   */
  public function isDuplicateRegistration($email, $event_date) {
    return $this->storage->registrationExists($email, $event_date);
  }

  /**
   * Validates date format (YYYY-MM-DD).
   *
   * @param string $date
   *   The date string to validate.
   *
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  public function validateDateFormat($date) {
    $d = \DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
  }

  /**
   * Validates that end date is after start date.
   *
   * @param string $start_date
   *   The start date.
   * @param string $end_date
   *   The end date.
   *
   * @return bool
   *   TRUE if valid, FALSE otherwise.
   */
  public function validateDateRange($start_date, $end_date) {
    $start = strtotime($start_date);
    $end = strtotime($end_date);
    return $end >= $start;
  }

}
