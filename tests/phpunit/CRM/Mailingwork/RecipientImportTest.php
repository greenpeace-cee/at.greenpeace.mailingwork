<?php

use Civi\Api4\Activity;
use Civi\Api4\ActivityContact;
use Civi\Api4\MailingworkMailing;

/**
 * MailingworkRecipient.import
 *
 * @group headless
 */
class CRM_Mailingwork_RecipientImportTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  public function testImportCreatesMailingActivities(): void {
    $campaignId = $this->createCampaign('Oceans');
    civicrm_api3('MailingworkFolder', 'create', [
      'mailingwork_identifier' => 10,
      'name' => 'Oceans',
      'campaign_id' => $campaignId,
    ]);
    $alice = $this->createContact('alice@example.org');
    $bob = $this->createContact('bob@example.org');
    $carol = $this->createContact('carol@example.org');
    // an ID of a contact merged into Carol
    civicrm_api3('Contact', 'addidentity', [
      'contact_id' => $carol,
      'identifier_type' => 'internal',
      'identifier' => '900000001',
    ]);

    $this->mockMailingwork([
      self::FIELDS,
      self::FIELDS,
      self::FIELDS,
      [
        ['id' => 10, 'parent_id' => 0, 'name' => 'Oceans'],
        ['id' => 11, 'parent_id' => 10, 'name' => 'Newsletter'],
      ],
      [
        $this->mailingItem(100),
        $this->mailingItem(101, ['status' => 'drafted', 'sendingTime' => NULL]),
      ],
      $this->mailingDetails(11),
      $this->mailingDetails(11),
      [
        ['recipient' => 'r1', 'date' => '2026-11-02 08:00:00', 'email' => 'alice@example.org', 'fields' => $this->recipientFields(NULL, $alice)],
        ['recipient' => 'r2', 'date' => '2026-11-02 08:00:00', 'email' => 'bob@example.org', 'fields' => $this->recipientFields(NULL, $bob)],
        ['recipient' => 'r3', 'date' => '2026-11-02 08:01:00', 'email' => 'nobody@example.org', 'fields' => $this->recipientFields(NULL, 900000099)],
        ['recipient' => 'r4', 'date' => '2026-11-02 08:01:00', 'email' => 'carol.old@example.org', 'fields' => $this->recipientFields(NULL, 900000001)],
      ],
    ]);

    $result = civicrm_api3('MailingworkRecipient', 'import', $this->credentials() + ['soft_limit' => 1000000]);

    $this->assertAllResponsesUsed();
    $mailing = MailingworkMailing::get(FALSE)
      ->addSelect('*', 'recipient_sync_status_id:name')
      ->addWhere('mailingwork_identifier', '=', 100)
      ->execute()
      ->single();
    $this->assertEquals([
      [
        'success' => TRUE,
        'activities' => 3,
        'recipients' => 4,
        'date' => '2026-11-02 08:01:00',
        'id' => $mailing['id'],
      ],
    ], $result['values']);
    $this->assertSame('in_progress', $mailing['recipient_sync_status_id:name']);
    $this->assertSame('2026-11-02 08:01:01', $mailing['recipient_sync_date']);
    // drafted mailings are skipped
    $this->assertSame(['pending'], MailingworkMailing::get(FALSE)
      ->addSelect('recipient_sync_status_id:name')
      ->addWhere('mailingwork_identifier', '=', 101)
      ->execute()
      ->column('recipient_sync_status_id:name'));

    $this->assertSame([
      'getFields',
      'getFields',
      'getFields',
      'getFolders',
      'getMailings',
      'getEmailById',
      'getEmailById',
      'getRecipientsByEmailId',
    ], $this->getRequestMethods());
    $this->assertSame([
      'emailId' => '100',
      'advanced' => ['limit' => '1000'],
      'username' => self::USERNAME,
      'password' => self::PASSWORD,
    ], $this->getRequests()[7][1]);

    // one activity per sending time, with all recipients of that time
    $activities = $this->getMailingActivities();
    $this->assertCount(2, $activities);
    [$first, $second] = $activities;
    $this->assertSame('2026-11-02 08:00:00', $first['activity_date_time']);
    $this->assertSame('2026-11-02 08:01:00', $second['activity_date_time']);
    foreach ($activities as $activity) {
      $this->assertSame('Mailing 100', $activity['subject']);
      $this->assertSame($campaignId, $activity['campaign_id']);
      $this->assertSame('Completed', $activity['status_id:name']);
      $this->assertSame('email', $activity['medium_id:name']);
      $this->assertEquals($this->cronUserId, $activity['source_contact_id']);
      $this->assertEquals([
        'id' => $this->getCustomRow('email_information', $activity['id'])['id'],
        'entity_id' => $activity['id'],
        'email' => '',
        'mailing_subject' => 'Mailing 100',
        'mailing_description' => 'Description 100',
        'sender_name' => 'Greenpeace',
        'mailing_type' => '1',
        'email_provider' => '1',
        'mailing_id' => (string) $mailing['id'],
      ], $this->getCustomRow('email_information', $activity['id']));
    }
    $this->assertEquals([
      $alice => 'alice@example.org',
      $bob => 'bob@example.org',
    ], $this->getTargetEmails($first['id']));
    $this->assertEquals([
      $carol => 'carol.old@example.org',
    ], $this->getTargetEmails($second['id']));
  }

  public function testImportSkipsKnownRecipients(): void {
    $alice = $this->createContact('alice@example.org');
    $mailing = $this->createMailing(100, ['recipient_sync_date' => '2026-11-02 08:00:00']);
    $recipients = [
      ['recipient' => 'r1', 'date' => '2026-11-02 08:00:00', 'email' => 'alice@example.org', 'fields' => $this->recipientFields(NULL, $alice)],
    ];
    $this->mockMailingwork([self::FIELDS, $recipients, self::FIELDS, $recipients]);

    civicrm_api3('MailingworkRecipient', 'import', $this->credentials() + ['skip_mailing_sync' => 1]);
    $result = civicrm_api3('MailingworkRecipient', 'import', $this->credentials() + ['skip_mailing_sync' => 1]);

    $this->assertAllResponsesUsed();
    $this->assertSame('in_progress', $this->getSyncStatuses()[$mailing['id']]);
    $this->assertCount(1, $result['values']);
    $this->assertSame(0, $result['values'][0]['activities']);
    $this->assertSame(1, $result['values'][0]['recipients']);
    $this->assertSame(['getFields', 'getRecipientsByEmailId', 'getFields', 'getRecipientsByEmailId'], $this->getRequestMethods());
    $this->assertSame('2026-11-02 08:00:00', $this->getRequests()[1][1]['advanced']['startDate']);
    $activities = $this->getMailingActivities();
    $this->assertCount(1, $activities);
    $this->assertEquals([$alice => 'alice@example.org'], $this->getTargetEmails($activities[0]['id']));
    $this->assertSame((string) $mailing['id'], $this->getCustomRow('email_information', $activities[0]['id'])['mailing_id']);
  }

  public function testSyncStatus(): void {
    $alice = $this->createContact('alice@example.org');
    $old = $this->createMailing(100, ['sending_date' => date('Y-m-d H:i:s', strtotime('-31 days'))]);
    $recent = $this->createMailing(101);
    $failing = $this->createMailing(102);
    $recipient = ['recipient' => 'r1', 'date' => '2026-11-02 08:00:00', 'email' => 'alice@example.org', 'fields' => $this->recipientFields(NULL, $alice)];
    $this->mockMailingwork([
      self::FIELDS,
      [$recipient],
      [$recipient],
      $this->mailingworkError('e-mail not found'),
      self::FIELDS,
      [],
      $this->mailingworkError('e-mail not found'),
    ]);

    $result = civicrm_api3('MailingworkRecipient', 'import', $this->credentials() + ['skip_mailing_sync' => 1]);
    $this->assertCount(2, $result['values']);
    $this->assertSame([
      $old['id'] => 'completed',
      $recent['id'] => 'in_progress',
      $failing['id'] => 'retrying',
    ], $this->getSyncStatuses());

    // completed mailings are skipped from now on
    civicrm_api3('MailingworkRecipient', 'import', $this->credentials() + ['skip_mailing_sync' => 1]);
    $this->assertAllResponsesUsed();
    $this->assertSame(['101', '102'], [$this->getRequests()[5][1]['emailId'], $this->getRequests()[6][1]['emailId']]);
    $this->assertSame('failed', $this->getSyncStatuses()[$failing['id']]);
  }

  public function testSoftLimitStopsAfterMailing(): void {
    $alice = $this->createContact('alice@example.org');
    $this->createMailing(100);
    $this->createMailing(101);
    $recipient = ['recipient' => 'r1', 'date' => '2026-11-02 08:00:00', 'email' => 'alice@example.org', 'fields' => $this->recipientFields(NULL, $alice)];
    $this->mockMailingwork([self::FIELDS, [$recipient]]);

    $result = civicrm_api3('MailingworkRecipient', 'import', $this->credentials() + ['skip_mailing_sync' => 1, 'soft_limit' => 1]);

    $this->assertAllResponsesUsed();
    $this->assertCount(1, $result['values']);
  }

  private function getMailingActivities(): array {
    return (array) Activity::get(FALSE)
      ->addSelect('id', 'subject', 'activity_date_time', 'campaign_id', 'status_id:name', 'medium_id:name', 'source_contact_id')
      ->addWhere('activity_type_id:name', '=', 'Online_Mailing')
      ->addOrderBy('activity_date_time')
      ->execute();
  }

  /**
   * @return array
   *   Email from civicrm_activity_contact_email by target contact ID.
   */
  private function getTargetEmails(int $activityId): array {
    $emails = [];
    $targets = ActivityContact::get(FALSE)
      ->addSelect('id', 'contact_id')
      ->addWhere('activity_id', '=', $activityId)
      ->addWhere('record_type_id:name', '=', 'Activity Targets')
      ->execute();
    foreach ($targets as $target) {
      $emails[$target['contact_id']] = \CRM_Core_DAO::singleValueQuery(
        'SELECT email FROM civicrm_activity_contact_email WHERE activity_contact_id = %1',
        [1 => [$target['id'], 'Integer']]
      );
    }
    return $emails;
  }

  private function getSyncStatuses(): array {
    $mailings = MailingworkMailing::get(FALSE)
      ->addSelect('id', 'recipient_sync_status_id:name')
      ->addOrderBy('id')
      ->execute();
    return array_column((array) $mailings, 'recipient_sync_status_id:name', 'id');
  }

}
