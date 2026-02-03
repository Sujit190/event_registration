<?php

namespace Drupal\event_registration\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Language\LanguageManagerInterface;
use Drupal\Core\Mail\MailManagerInterface;

/**
 * Service for sending event registration emails.
 */
class EventRegistrationMailService {

  /**
   * The mail manager.
   *
   * @var \Drupal\Core\Mail\MailManagerInterface
   */
  protected $mailManager;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The language manager.
   *
   * @var \Drupal\Core\Language\LanguageManagerInterface
   */
  protected $languageManager;

  /**
   * Constructs an EventRegistrationMailService object.
   *
   * @param \Drupal\Core\Mail\MailManagerInterface $mail_manager
   *   The mail manager.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\Language\LanguageManagerInterface $language_manager
   *   The language manager.
   */
  public function __construct(
    MailManagerInterface $mail_manager,
    ConfigFactoryInterface $config_factory,
    LanguageManagerInterface $language_manager
  ) {
    $this->mailManager = $mail_manager;
    $this->configFactory = $config_factory;
    $this->languageManager = $language_manager;
  }

  /**
   * Sends registration confirmation emails.
   *
   * @param array $registration_data
   *   The registration data.
   * @param string $event_name
   *   The event name.
   *
   * @return bool
   *   TRUE if emails sent successfully, FALSE otherwise.
   */
  public function sendConfirmationEmail(array $registration_data, $event_name) {
    $config = $this->configFactory->get('event_registration.settings');
    $langcode = $this->languageManager->getDefaultLanguage()->getId();

    // Prepare email body.
    $body = $this->prepareEmailBody($registration_data, $event_name);
    $subject = 'Event Registration Confirmation - ' . $event_name;

    $params = [
      'subject' => $subject,
      'body' => $body,
    ];

    // Send email to user.
    $user_result = $this->mailManager->mail(
      'event_registration',
      'registration_confirmation',
      $registration_data['email'],
      $langcode,
      $params,
      NULL,
      TRUE
    );

    // Send email to admin if enabled.
    $admin_result = TRUE;
    if ($config->get('admin_notification_enabled')) {
      $admin_email = $config->get('admin_notification_email');
      if ($admin_email) {
        $admin_result = $this->mailManager->mail(
          'event_registration',
          'registration_confirmation',
          $admin_email,
          $langcode,
          $params,
          NULL,
          TRUE
        );
      }
    }

    return $user_result['result'] && $admin_result;
  }

  /**
   * Prepares the email body.
   *
   * @param array $registration_data
   *   The registration data.
   * @param string $event_name
   *   The event name.
   *
   * @return string
   *   The formatted email body.
   */
  protected function prepareEmailBody(array $registration_data, $event_name) {
    $body = "Dear " . $registration_data['full_name'] . ",\n\n";
    $body .= "Thank you for registering for the event. Here are your registration details:\n\n";
    $body .= "Name: " . $registration_data['full_name'] . "\n";
    $body .= "Event Name: " . $event_name . "\n";
    $body .= "Event Date: " . $registration_data['event_date'] . "\n";
    $body .= "Category: " . $registration_data['category'] . "\n";
    $body .= "College: " . $registration_data['college_name'] . "\n";
    $body .= "Department: " . $registration_data['department'] . "\n\n";
    $body .= "We look forward to seeing you at the event!\n\n";
    $body .= "Best regards,\n";
    $body .= "Event Registration Team";

    return $body;
  }

}
