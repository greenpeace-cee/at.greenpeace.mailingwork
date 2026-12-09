<?php

/**
 * DAOs provide an OOP-style facade for reading and writing database records.
 *
 * DAOs are a primary source for metadata in older versions of CiviCRM (<5.74)
 * and are required for some subsystems (such as APIv3).
 *
 * This stub provides compatibility. It is not intended to be modified in a
 * substantive way. Property annotations may be added, but are not required.
 * @property string $id
 * @property string $mailingwork_identifier
 * @property string $subject
 * @property string $description
 * @property string $sender_name
 * @property string $sender_email
 * @property string $mailingwork_folder_id
 * @property string $sending_date
 * @property string $recipient_sync_date
 * @property string $recipient_sync_status_id
 * @property string $opening_sync_date
 * @property string $opening_sync_status_id
 * @property string $click_sync_date
 * @property string $click_sync_status_id
 * @property string $bounce_sync_date
 * @property string $bounce_sync_status_id
 * @property string $status_id
 * @property string $type_id
 */
class CRM_Mailingwork_DAO_MailingworkMailing extends CRM_Mailingwork_DAO_Base {

  /**
   * Required by older versions of CiviCRM (<5.74).
   * @var string
   */
  public static $_tableName = 'civicrm_mailingwork_mailing';

}
