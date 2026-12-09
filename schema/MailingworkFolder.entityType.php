<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkFolder',
  'table' => 'civicrm_mailingwork_folder',
  'class' => 'CRM_Mailingwork_DAO_MailingworkFolder',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Folder'),
    'title_plural' => E::ts('Mailingwork Folders'),
    'description' => '',
    'log' => TRUE,
  ],
  'getIndices' => fn() => [
    'UI_mailingwork_identifier' => [
      'fields' => [
        'mailingwork_identifier' => TRUE,
      ],
      'unique' => TRUE,
    ],
  ],
  'getFields' => fn() => [
    'id' => [
      'title' => E::ts('Folder ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique Mailingwork Folder ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'mailingwork_identifier' => [
      'title' => E::ts('Mailingwork Identifier'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique identifier of folder in Mailingwork'),
    ],
    'parent_id' => [
      'title' => E::ts('Parent Folder ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'description' => E::ts('Parent folder'),
      'pseudoconstant' => [
        'table' => 'civicrm_mailingwork_folder',
        'key_column' => 'id',
        'label_column' => 'name',
      ],
      'entity_reference' => [
        'entity' => 'MailingworkFolder',
        'key' => 'id',
        'on_delete' => 'SET NULL',
      ],
    ],
    'name' => [
      'title' => E::ts('Folder Name'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('Folder name'),
    ],
    'campaign_id' => [
      'title' => E::ts('Campaign'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'description' => E::ts('Campaign ID associated with mailings in this folder.'),
      'pseudoconstant' => [
        'table' => 'civicrm_campaign',
        'key_column' => 'id',
        'label_column' => 'title',
      ],
      'entity_reference' => [
        'entity' => 'Campaign',
        'key' => 'id',
        'on_delete' => 'SET NULL',
      ],
    ],
  ],
];
