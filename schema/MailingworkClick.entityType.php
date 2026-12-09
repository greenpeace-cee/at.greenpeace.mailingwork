<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkClick',
  'table' => 'civicrm_mailingwork_click',
  'class' => 'CRM_Mailingwork_DAO_MailingworkClick',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Click'),
    'title_plural' => E::ts('Mailingwork Clicks'),
    'description' => '',
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('Click ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique MailingworkClick ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'click_date' => [
      'title' => E::ts('Click Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'description' => E::ts('Date of the click'),
    ],
    'activity_contact_id' => [
      'title' => E::ts('ActivityContact ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('FK to ActivityContact'),
      'entity_reference' => [
        'entity' => 'ActivityContact',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
    'link_id' => [
      'title' => E::ts('MailingworkLink ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('FK to MailingworkLink'),
      'entity_reference' => [
        'entity' => 'MailingworkLink',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
  ],
];
