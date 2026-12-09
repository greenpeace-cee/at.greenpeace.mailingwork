<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkOpening',
  'table' => 'civicrm_mailingwork_opening',
  'class' => 'CRM_Mailingwork_DAO_MailingworkOpening',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Opening'),
    'title_plural' => E::ts('Mailingwork Openings'),
    'description' => '',
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique MailingworkOpening ID'),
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
    'opening_date' => [
      'title' => E::ts('Opening Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'required' => TRUE,
      'description' => E::ts('Date of the opening'),
    ],
    'user_agent_type_id' => [
      'title' => E::ts('User Agent Type'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'description' => E::ts('ID of user agent type'),
      'default' => 1,
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_user_agent_type',
      ],
    ],
    'user_agent_id' => [
      'title' => E::ts('User Agent'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'description' => E::ts('ID of user agent'),
      'default' => 1,
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_user_agent',
      ],
    ],
  ],
];
