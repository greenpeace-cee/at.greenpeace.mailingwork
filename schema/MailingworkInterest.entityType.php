<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkInterest',
  'table' => 'civicrm_mailingwork_interest',
  'class' => 'CRM_Mailingwork_DAO_MailingworkInterest',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Interest'),
    'title_plural' => E::ts('Mailingwork Interests'),
    'description' => '',
    'log' => TRUE,
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('Interest ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique MailingworkInterest ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'name' => [
      'title' => E::ts('Name'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('Name of the Interest'),
    ],
    'mailingwork_id' => [
      'title' => E::ts('Mailingwork ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique Identifier used by Mailingwork'),
    ],
  ],
];
