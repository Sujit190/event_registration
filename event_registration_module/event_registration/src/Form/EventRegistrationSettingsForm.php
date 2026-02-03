<?php

namespace Drupal\event_registration\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Configure event registration settings for this site.
 */
class EventRegistrationSettingsForm extends ConfigFormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'event_registration_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames() {
    return ['event_registration.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $config = $this->config('event_registration.settings');

    $form['admin_notification_email'] = [
      '#type' => 'email',
      '#title' => $this->t('Admin Notification Email Address'),
      '#default_value' => $config->get('admin_notification_email'),
      '#description' => $this->t('Enter the email address where admin notifications should be sent.'),
    ];

    $form['admin_notification_enabled'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Enable Admin Notifications'),
      '#default_value' => $config->get('admin_notification_enabled'),
      '#description' => $this->t('Check this box to enable email notifications to the administrator for each new registration.'),
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    $email = $form_state->getValue('admin_notification_email');
    $enabled = $form_state->getValue('admin_notification_enabled');

    if ($enabled && empty($email)) {
      $form_state->setErrorByName('admin_notification_email', $this->t('Admin notification email address is required when notifications are enabled.'));
    }

    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $form_state->setErrorByName('admin_notification_email', $this->t('Please enter a valid email address.'));
    }

    parent::validateForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $this->config('event_registration.settings')
      ->set('admin_notification_email', $form_state->getValue('admin_notification_email'))
      ->set('admin_notification_enabled', $form_state->getValue('admin_notification_enabled'))
      ->save();

    parent::submitForm($form, $form_state);
  }

}
