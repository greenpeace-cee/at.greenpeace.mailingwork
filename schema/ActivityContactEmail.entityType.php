<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'ActivityContactEmail',
  'table' => 'civicrm_activity_contact_email',
  'class' => 'CRM_Mailingwork_DAO_ActivityContactEmail',
  'getInfo' => fn() => [
    'title' => E::ts('Activity Contact Email'),
    'title_plural' => E::ts('Activity Contact Emails'),
    'description' => '',
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique ActivityContactEmail ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'activity_contact_id' => [
      'title' => E::ts('Activity Contact ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'required' => TRUE,
      'description' => E::ts('FK to ActivityContact'),
      'entity_reference' => [
        'entity' => 'ActivityContact',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
    'email' => [
      'title' => E::ts('Email'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('email used to communicate with the contact'),
    ],
  ],
];
