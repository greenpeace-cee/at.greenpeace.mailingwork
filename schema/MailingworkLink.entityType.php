<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkLink',
  'table' => 'civicrm_mailingwork_link',
  'class' => 'CRM_Mailingwork_DAO_MailingworkLink',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Link'),
    'title_plural' => E::ts('Mailingwork Links'),
    'description' => '',
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('Link ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique MailingworkLink ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'url' => [
      'title' => E::ts('URL'),
      'sql_type' => 'varchar(1023)',
      'input_type' => 'Text',
      'description' => E::ts('URL of the Link'),
    ],
    'mailingwork_id' => [
      'title' => E::ts('Mailingwork ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique Identifier used by Mailingwork'),
    ],
    'mailing_id' => [
      'title' => E::ts('Mailing ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('FK to MailingworkMailing'),
      'entity_reference' => [
        'entity' => 'MailingworkMailing',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
  ],
];
