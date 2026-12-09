<?php

use Civi\Api4\Activity;
use Civi\Api4\MailingworkMailing;

/**
 * MailingworkBounce.import
 *
 * @group headless
 */
class CRM_Mailingwork_BounceImportTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  public function testImportCreatesBounceActivities(): void {
    $campaignId = $this->createCampaign('Oceans');
    $alice = $this->createContact('alice@example.org');
    $bob = $this->createContact('bob@example.org');
    $mailing = $this->createMailing(100, [
      'description' => "Newsletter [CiviCampaign=$campaignId]",
      'recipient_sync_status_id' => 'in_progress',
    ]);
    // not synced yet: recipients first
    $pending = $this->createMailing(101);
    $parent = $this->createMailingActivity($mailing, $alice, 'alice@example.org');

    $this->mockMailingwork([
      self::FIELDS,
      [
        ['recipient' => 'r1', 'date' => '2026-11-02 09:00:00', 'email' => '100', 'type' => 'hard', 'fields' => $this->recipientFields('alice@example.org', $alice)],
        ['recipient' => 'r2', 'date' => '2026-11-02 09:01:00', 'email' => '100', 'type' => 'soft', 'fields' => $this->recipientFields('bob@example.org', $bob)],
        ['recipient' => 'r3', 'date' => '2026-11-02 09:02:00', 'email' => '100', 'type' => 'hard', 'fields' => $this->recipientFields('nobody@example.org', 900000099)],
        ['recipient' => 'r4', 'date' => '2026-11-02 09:03:00', 'email' => '100', 'type' => 'block', 'fields' => $this->recipientFields('bob@example.org', $bob)],
      ],
    ]);

    $result = civicrm_api3('MailingworkBounce', 'import', $this->credentials() + [
      'skip_mailing_sync' => 1,
      'soft_limit' => 200000,
    ]);

    $this->assertAllResponsesUsed();
    $this->assertEquals([
      [
        'success' => TRUE,
        'activities' => 3,
        'bounces' => 4,
        'date' => '2026-11-02 09:03:00',
        'id' => $mailing['id'],
      ],
    ], $result['values']);
    $this->assertSame(['getFields', 'getBouncesByEmailId'], $this->getRequestMethods());
    $this->assertSame([
      'emailId' => '100',
      'advanced' => ['limit' => '1000'],
      'username' => self::USERNAME,
      'password' => self::PASSWORD,
    ], $this->getRequests()[1][1]);
    $mailing = MailingworkMailing::get(FALSE)
      ->addSelect('bounce_sync_date', 'bounce_sync_status_id:name')
      ->addWhere('id', '=', $mailing['id'])
      ->execute()
      ->single();
    $this->assertSame('in_progress', $mailing['bounce_sync_status_id:name']);
    $this->assertSame('2026-11-02 09:03:01', $mailing['bounce_sync_date']);
    $this->assertSame('pending', $this->getBounceSyncStatus($pending['id']));

    $bounces = $this->getBounces();
    $this->assertSame([
      ['Hardbounce - alice@example.org', '2026-11-02 09:00:00', [$alice], $parent['activity_id'], '1', 'alice@example.org'],
      ['Softbounce - bob@example.org', '2026-11-02 09:01:00', [$bob], NULL, '2', 'bob@example.org'],
      // unknown types count as soft bounces
      ['Softbounce - bob@example.org', '2026-11-02 09:03:00', [$bob], NULL, '2', 'bob@example.org'],
    ], array_map(function ($bounce) {
      return [
        $bounce['subject'],
        $bounce['activity_date_time'],
        array_map('intval', $bounce['target_contact_id']),
        $bounce['activity_hierarchy.parent_activity_id'],
        $bounce['bounce_information.bounce_type'],
        $bounce['bounce_information.email'],
      ];
    }, $bounces));
    foreach ($bounces as $bounce) {
      $this->assertSame($campaignId, $bounce['campaign_id']);
      $this->assertSame('Completed', $bounce['status_id:name']);
      $this->assertSame('email', $bounce['medium_id:name']);
      $this->assertSame('1', $bounce['bounce_information.email_provider']);
      $this->assertSame($bounce['bounce_information.email'], $this->getTargetEmail($bounce['id']));
    }
  }

  public function testImportSkipsKnownBounces(): void {
    $alice = $this->createContact('alice@example.org');
    $mailing = $this->createMailing(100, [
      'recipient_sync_status_id' => 'completed',
      'bounce_sync_date' => '2026-11-02 09:00:00',
    ]);
    $this->createMailingActivity($mailing, $alice, 'alice@example.org');
    $bounces = [
      ['recipient' => 'r1', 'date' => '2026-11-02 09:00:00', 'email' => '100', 'type' => 'hard', 'fields' => $this->recipientFields('alice@example.org', $alice)],
    ];
    $this->mockMailingwork([self::FIELDS, $bounces, self::FIELDS, $bounces]);

    $params = $this->credentials() + ['skip_mailing_sync' => 1, 'soft_limit' => 200000];
    civicrm_api3('MailingworkBounce', 'import', $params);
    civicrm_api3('MailingworkBounce', 'import', $params);

    $this->assertAllResponsesUsed();
    $this->assertSame('2026-11-02 09:00:00', $this->getRequests()[1][1]['advanced']['startDate']);
    $this->assertCount(1, $this->getBounces());
  }

  public function testFailedMailingIsRetried(): void {
    $mailing = $this->createMailing(100, ['recipient_sync_status_id' => 'in_progress']);
    $this->mockMailingwork([
      self::FIELDS,
      $this->mailingworkError('e-mail not found'),
      self::FIELDS,
      $this->mailingworkError('e-mail not found'),
    ]);

    $params = $this->credentials() + ['skip_mailing_sync' => 1, 'soft_limit' => 200000];
    civicrm_api3('MailingworkBounce', 'import', $params);
    $this->assertSame('retrying', $this->getBounceSyncStatus($mailing['id']));
    civicrm_api3('MailingworkBounce', 'import', $params);
    $this->assertSame('failed', $this->getBounceSyncStatus($mailing['id']));
    $this->assertAllResponsesUsed();
  }

  private function getBounces(): array {
    return (array) Activity::get(FALSE)
      ->addSelect('id', 'subject', 'activity_date_time', 'target_contact_id', 'campaign_id', 'status_id:name', 'medium_id:name', 'activity_hierarchy.parent_activity_id', 'bounce_information.*')
      ->addWhere('activity_type_id:name', '=', 'Bounce')
      ->addOrderBy('activity_date_time')
      ->execute();
  }

  private function getTargetEmail(int $activityId): ?string {
    return \CRM_Core_DAO::singleValueQuery('
      SELECT ace.email
      FROM civicrm_activity_contact ac
      JOIN civicrm_activity_contact_email ace ON ace.activity_contact_id = ac.id
      WHERE ac.activity_id = %1', [1 => [$activityId, 'Integer']]);
  }

  private function getBounceSyncStatus(int $mailingId): string {
    return MailingworkMailing::get(FALSE)
      ->addSelect('bounce_sync_status_id:name')
      ->addWhere('id', '=', $mailingId)
      ->execute()
      ->single()['bounce_sync_status_id:name'];
  }

}
