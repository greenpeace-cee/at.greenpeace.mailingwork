<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkLinkInterest',
  'table' => 'civicrm_mailingwork_link_interest',
  'class' => 'CRM_Mailingwork_DAO_MailingworkLinkInterest',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Link Interest'),
    'title_plural' => E::ts('Mailingwork Link Interests'),
    'description' => '',
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('LinkInterest ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique MailingworkLinkInterest ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'link_id' => [
      'title' => E::ts('Link ID'),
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
    'interest_id' => [
      'title' => E::ts('Interest ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('FK to MailingworkInterest'),
      'entity_reference' => [
        'entity' => 'MailingworkInterest',
        'key' => 'id',
        'on_delete' => 'CASCADE',
      ],
    ],
  ],
];
