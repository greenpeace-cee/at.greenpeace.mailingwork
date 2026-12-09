<?php
use CRM_Mailingwork_ExtensionUtil as E;

return [
  'name' => 'MailingworkMailing',
  'table' => 'civicrm_mailingwork_mailing',
  'class' => 'CRM_Mailingwork_DAO_MailingworkMailing',
  'getInfo' => fn() => [
    'title' => E::ts('Mailingwork Mailing'),
    'title_plural' => E::ts('Mailingwork Mailings'),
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
      'title' => E::ts('Mailing ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique Mailingwork Mailing ID'),
      'primary_key' => TRUE,
      'auto_increment' => TRUE,
    ],
    'mailingwork_identifier' => [
      'title' => E::ts('Mailingwork Identifier'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Number',
      'required' => TRUE,
      'description' => E::ts('Unique identifier of mailing in Mailingwork'),
    ],
    'subject' => [
      'title' => E::ts('Subject'),
      'sql_type' => 'varchar(998)',
      'input_type' => 'Text',
      'description' => E::ts('Subject of the mailing'),
    ],
    'description' => [
      'title' => E::ts('Description'),
      'sql_type' => 'text',
      'input_type' => 'TextArea',
      'description' => E::ts('Subject of the mailing'),
      'input_attrs' => [
        'rows' => 4,
        'cols' => 60,
      ],
    ],
    'sender_name' => [
      'title' => E::ts('Sender Name'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('Sender name of the mailing'),
    ],
    'sender_email' => [
      'title' => E::ts('Sender Email'),
      'sql_type' => 'varchar(255)',
      'input_type' => 'Text',
      'description' => E::ts('Sender email of the mailing'),
    ],
    'mailingwork_folder_id' => [
      'title' => E::ts('Folder ID'),
      'sql_type' => 'int unsigned',
      'input_type' => 'EntityRef',
      'description' => E::ts('Mailingwork Folder ID the mailing is located in'),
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
    'sending_date' => [
      'title' => E::ts('Sending Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'description' => E::ts('Date on which the mailing was sent'),
    ],
    'recipient_sync_date' => [
      'title' => E::ts('Recipient Synchronization Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'description' => E::ts('Date until which recipients have been synced'),
    ],
    'recipient_sync_status_id' => [
      'title' => E::ts('Recipient Synchronization Status'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'required' => TRUE,
      'description' => E::ts('ID of sync status'),
      'default' => 1,
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_mailing_sync_status',
      ],
    ],
    'opening_sync_date' => [
      'title' => E::ts('Opening Synchronization Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'description' => E::ts('Date until which openings have been synced'),
    ],
    'opening_sync_status_id' => [
      'title' => E::ts('Opening Synchronization Status'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'required' => TRUE,
      'description' => E::ts('ID of sync status'),
      'default' => 1,
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_mailing_sync_status',
      ],
    ],
    'click_sync_date' => [
      'title' => E::ts('Click Synchronization Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'description' => E::ts('Date until which clicks have been synced'),
    ],
    'click_sync_status_id' => [
      'title' => E::ts('Click Synchronization Status'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'required' => TRUE,
      'description' => E::ts('ID of sync status'),
      'default' => 1,
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_mailing_sync_status',
      ],
    ],
    'bounce_sync_date' => [
      'title' => E::ts('Bounce Synchronization Date'),
      'sql_type' => 'datetime',
      'input_type' => 'Select Date',
      'description' => E::ts('Date until which bounces have been synced'),
    ],
    'bounce_sync_status_id' => [
      'title' => E::ts('Bounce Synchronization Status'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'required' => TRUE,
      'description' => E::ts('ID of sync status'),
      'default' => 1,
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_mailing_sync_status',
      ],
    ],
    'status_id' => [
      'title' => E::ts('Mailing Status'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'required' => TRUE,
      'description' => E::ts('ID of mailing status'),
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_mailing_status',
      ],
    ],
    'type_id' => [
      'title' => E::ts('Mailing Type'),
      'sql_type' => 'int unsigned',
      'input_type' => 'Select',
      'required' => TRUE,
      'description' => E::ts('ID of mailing type'),
      'pseudoconstant' => [
        'option_group_name' => 'mailingwork_mailing_type',
      ],
    ],
  ],
];
