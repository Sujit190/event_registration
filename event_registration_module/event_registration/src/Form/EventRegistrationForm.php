<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Ajax\AjaxResponse;
use Drupal\Core\Ajax\ReplaceCommand;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\EventRegistrationStorage;
use Drupal\event_registration\Service\EventRegistrationValidator;
use Drupal\event_registration\Service\EventRegistrationMailService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides the event registration form.
 */
class EventRegistrationForm extends FormBase {

  /**
   * The storage service.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationStorage
   */
  protected $storage;

  /**
   * The validator service.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationValidator
   */
  protected $validator;

  /**
   * The mail service.
   *
   * @var \Drupal\event_registration\Service\EventRegistrationMailService
   */
  protected $mailService;

  /**
   * Constructs an EventRegistrationForm object.
   *
   * @param \Drupal\event_registration\Service\EventRegistrationStorage $storage
   *   The storage service.
   * @param \Drupal\event_registration\Service\EventRegistrationValidator $validator
   *   The validator service.
   * @param \Drupal\event_registration\Service\EventRegistrationMailService $mail_service
   *   The mail service.
   */
  public function __construct(
    EventRegistrationStorage $storage,
    EventRegistrationValidator $validator,
    EventRegistrationMailService $mail_service
  ) {
    $this->storage = $storage;
    $this->validator = $validator;
    $this->mailService = $mail_service;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('event_registration.storage'),
      $container->get('event_registration.validator'),
      $container->get('event_registration.mail_service')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'event_registration_registration_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    // Check if there are any events available.
    $categories = $this->storage->getEventCategories();

    if (empty($categories)) {
      $form['no_events'] = [
        '#markup' => '<p>' . $this->t('No events are currently available for registration. Please check back later.') . '</p>',
      ];
      return $form;
    }

    $form['#prefix'] = '<div id="event-registration-form-wrapper">';
    $form['#suffix'] = '</div>';

    $form['full_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Full Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['email'] = [
      '#type' => 'email',
      '#title' => $this->t('Email Address'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['college_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('College Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['department'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Department'),
      '#required' => TRUE,
      '#maxlength' => 255,
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category of the Event'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select Category -')] + $categories,
      '#ajax' => [
        'callback' => '::updateEventDates',
        'wrapper' => 'event-registration-form-wrapper',
        'event' => 'change',
      ],
    ];

    $selected_category = $form_state->getValue('category');
    $event_dates = [];

    if ($selected_category) {
      $event_dates = $this->storage->getEventDatesByCategory($selected_category);
    }

    $form['event_date'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select Event Date -')] + $event_dates,
      '#validated' => TRUE,
      '#ajax' => [
        'callback' => '::updateEventNames',
        'wrapper' => 'event-registration-form-wrapper',
        'event' => 'change',
      ],
    ];

    $selected_date = $form_state->getValue('event_date');
    $event_names = [];

    if ($selected_category && $selected_date) {
      $event_names = $this->storage->getEventNamesByCategoryAndDate($selected_category, $selected_date);
    }

    $form['event_name'] = [
      '#type' => 'select',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#options' => ['' => $this->t('- Select Event Name -')] + $event_names,
      '#validated' => TRUE,
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Register'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * AJAX callback to update event dates.
   */
  public function updateEventDates(array &$form, FormStateInterface $form_state) {
    return $form;
  }

  /**
   * AJAX callback to update event names.
   */
  public function updateEventNames(array &$form, FormStateInterface $form_state) {
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $full_name = $form_state->getValue('full_name');
    $email = $form_state->getValue('email');
    $college_name = $form_state->getValue('college_name');
    $department = $form_state->getValue('department');
    $event_date = $form_state->getValue('event_date');

    // Validate email format.
    if (!$this->validator->validateEmail($email)) {
      $form_state->setErrorByName('email', $this->t('Please enter a valid email address.'));
    }

    // Validate text fields for special characters.
    if (!$this->validator->validateTextField($full_name)) {
      $form_state->setErrorByName('full_name', $this->t('Full name contains invalid special characters. Only letters, numbers, spaces, hyphens, and apostrophes are allowed.'));
    }

    if (!$this->validator->validateTextField($college_name)) {
      $form_state->setErrorByName('college_name', $this->t('College name contains invalid special characters. Only letters, numbers, spaces, hyphens, and apostrophes are allowed.'));
    }

    if (!$this->validator->validateTextField($department)) {
      $form_state->setErrorByName('department', $this->t('Department contains invalid special characters. Only letters, numbers, spaces, hyphens, and apostrophes are allowed.'));
    }

    // Check for duplicate registration.
    if ($this->validator->isDuplicateRegistration($email, $event_date)) {
      $form_state->setErrorByName('email', $this->t('You have already registered for an event on this date. Duplicate registrations are not allowed.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    $data = [
      'full_name' => $values['full_name'],
      'email' => $values['email'],
      'college_name' => $values['college_name'],
      'department' => $values['department'],
      'category' => $values['category'],
      'event_date' => $values['event_date'],
      'event_config_id' => $values['event_name'],
    ];

    try {
      // Save registration.
      $this->storage->saveRegistration($data);

      // Get event details for email.
      $event_config = $this->storage->getEventConfig($values['event_name']);

      // Send confirmation email.
      $this->mailService->sendConfirmationEmail($data, $event_config->event_name);

      $this->messenger()->addStatus($this->t('Thank you for registering! A confirmation email has been sent to @email.', [
        '@email' => $values['email'],
      ]));

      // Reset form.
      $form_state->setRebuild();
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('An error occurred during registration. Please try again.'));
      $this->logger('event_registration')->error('Error saving registration: @error', ['@error' => $e->getMessage()]);
    }
  }

}
