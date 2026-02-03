<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\event_registration\Service\EventRegistrationStorage;
use Drupal\event_registration\Service\EventRegistrationValidator;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a form for configuring events.
 */
class EventConfigForm extends FormBase {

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
   * Constructs an EventConfigForm object.
   *
   * @param \Drupal\event_registration\Service\EventRegistrationStorage $storage
   *   The storage service.
   * @param \Drupal\event_registration\Service\EventRegistrationValidator $validator
   *   The validator service.
   */
  public function __construct(EventRegistrationStorage $storage, EventRegistrationValidator $validator) {
    $this->storage = $storage;
    $this->validator = $validator;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('event_registration.storage'),
      $container->get('event_registration.validator')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'event_registration_event_config_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form['registration_start_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Registration Start Date'),
      '#required' => TRUE,
      '#description' => $this->t('The date when registration opens for this event.'),
    ];

    $form['registration_end_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Registration End Date'),
      '#required' => TRUE,
      '#description' => $this->t('The date when registration closes for this event.'),
    ];

    $form['event_date'] = [
      '#type' => 'date',
      '#title' => $this->t('Event Date'),
      '#required' => TRUE,
      '#description' => $this->t('The actual date of the event.'),
    ];

    $form['event_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Event Name'),
      '#required' => TRUE,
      '#maxlength' => 255,
      '#description' => $this->t('Enter the name of the event.'),
    ];

    $form['category'] = [
      '#type' => 'select',
      '#title' => $this->t('Category of the Event'),
      '#required' => TRUE,
      '#options' => [
        '' => $this->t('- Select Category -'),
        'Online Workshop' => $this->t('Online Workshop'),
        'Hackathon' => $this->t('Hackathon'),
        'Conference' => $this->t('Conference'),
        'One-day Workshop' => $this->t('One-day Workshop'),
      ],
      '#description' => $this->t('Select the category of the event.'),
    ];

    $form['actions'] = [
      '#type' => 'actions',
    ];

    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Save Event Configuration'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $start_date = $form_state->getValue('registration_start_date');
    $end_date = $form_state->getValue('registration_end_date');
    $event_date = $form_state->getValue('event_date');
    $event_name = $form_state->getValue('event_name');

    // Validate date formats.
    if (!$this->validator->validateDateFormat($start_date)) {
      $form_state->setErrorByName('registration_start_date', $this->t('Invalid registration start date format.'));
    }

    if (!$this->validator->validateDateFormat($end_date)) {
      $form_state->setErrorByName('registration_end_date', $this->t('Invalid registration end date format.'));
    }

    if (!$this->validator->validateDateFormat($event_date)) {
      $form_state->setErrorByName('event_date', $this->t('Invalid event date format.'));
    }

    // Validate date range.
    if (!$this->validator->validateDateRange($start_date, $end_date)) {
      $form_state->setErrorByName('registration_end_date', $this->t('Registration end date must be after or equal to the start date.'));
    }

    // Validate event date is after registration period.
    if (strtotime($event_date) < strtotime($end_date)) {
      $form_state->setErrorByName('event_date', $this->t('Event date should be after or equal to the registration end date.'));
    }

    // Validate event name for special characters.
    if (!$this->validator->validateTextField($event_name)) {
      $form_state->setErrorByName('event_name', $this->t('Event name contains invalid special characters. Only letters, numbers, spaces, hyphens, and apostrophes are allowed.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $values = $form_state->getValues();

    $data = [
      'registration_start_date' => $values['registration_start_date'],
      'registration_end_date' => $values['registration_end_date'],
      'event_date' => $values['event_date'],
      'event_name' => $values['event_name'],
      'category' => $values['category'],
    ];

    try {
      $this->storage->saveEventConfig($data);
      $this->messenger()->addStatus($this->t('Event configuration has been saved successfully.'));
    }
    catch (\Exception $e) {
      $this->messenger()->addError($this->t('An error occurred while saving the event configuration. Please try again.'));
      $this->logger('event_registration')->error('Error saving event config: @error', ['@error' => $e->getMessage()]);
    }
  }

}
