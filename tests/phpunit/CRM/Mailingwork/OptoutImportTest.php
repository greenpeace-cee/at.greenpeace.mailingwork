<?php

use Civi\Api4\Activity;
use Civi\Api4\Contact;
use Civi\Api4\GroupContact;

/**
 * MailingworkOptout.import
 *
 * @group headless
 */
class CRM_Mailingwork_OptoutImportTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  public function testImportRemovesGroupsAndSetsSuppressions(): void {
    $campaignId = $this->createCampaign('Oceans');
    $parentCampaignId = $this->createCampaign('Welcome');
    $groupId = \Civi\Api4\Group::create(FALSE)
      ->addValue('title', 'Newsletter')
      ->execute()
      ->first()['id'];
    $alice = $this->createContact('alice@example.org');
    $bob = $this->createContact('bob@example.org');
    $carol = $this->createContact('carol@example.org');
    foreach ([$alice, $carol] as $contactId) {
      GroupContact::create(FALSE)
        ->addValue('group_id', $groupId)
        ->addValue('contact_id', $contactId)
        ->addValue('status', 'Added')
        ->execute();
    }
    $mailing = $this->createMailing(100, ['description' => "[CiviCampaign=$campaignId]"]);
    $parent = $this->createMailingActivity($mailing, $alice, 'alice@example.org', $parentCampaignId);
    $carolParent = $this->createMailingActivity($mailing, $carol, 'carol@example.org');
    // group IDs as strings, like the saved setting
    \Civi::settings()->set('mailingwork_optout_list_map', [
      '47' => ['groups' => [(string) $groupId]],
      '57' => ['suppressions' => ['is_opt_out']],
    ]);
    \Civi::settings()->set('mailingwork_optouts_start_date', '2026-11-01 00:00:00');

    $this->mockMailingwork([
      self::FIELDS,
      [
        $this->optout('2026-11-02 11:00:00', 100, 'alice@example.org', [47]),
        // no mailing
        $this->optout('2026-11-02 11:01:00', NULL, 'bob@example.org', [57]),
        // unknown email, and unknown list
        $this->optout('2026-11-02 11:02:00', 100, 'nobody@example.org', [47]),
        $this->optout('2026-11-02 11:03:00', 100, 'bob@example.org', [99]),
        $this->optout('2026-11-02 11:04:00', 100, 'carol@example.org', [47]),
      ],
    ]);

    $result = civicrm_api3('MailingworkOptout', 'import', $this->credentials() + [
      'skip_mailing_sync' => 1,
      'soft_limit' => 100000,
    ]);

    $this->assertAllResponsesUsed();
    $this->assertEquals([
      'success' => TRUE,
      'activities' => 3,
      'optouts' => 5,
      'date' => '2026-11-02 11:04:00',
    ], $result['values']);
    $this->assertSame(['getFields', 'getOptouts'], $this->getRequestMethods());
    $this->assertSame([
      'advanced' => [
        'fieldId' => '1',
        'startDate' => '2026-11-01 00:00:00',
        'limit' => '1000',
      ],
      'username' => self::USERNAME,
      'password' => self::PASSWORD,
    ], $this->getRequests()[1][1]);
    $this->assertSame('2026-11-02 11:04:00', \Civi::settings()->get('mailingwork_optouts_start_date'));

    $this->assertSame('Removed', GroupContact::get(FALSE)
      ->addWhere('group_id', '=', $groupId)
      ->addWhere('contact_id', '=', $alice)
      ->execute()
      ->single()['status']);
    $this->assertTrue(Contact::get(FALSE)->addWhere('id', '=', $bob)->execute()->single()['is_opt_out']);

    $activities = (array) Activity::get(FALSE)
      ->addSelect('subject', 'activity_date_time', 'source_contact_id', 'target_contact_id', 'medium_id:name', 'campaign_id', 'source_record_id', 'activity_hierarchy.parent_activity_id', 'optout_information.*')
      ->addWhere('activity_type_id:name', '=', 'Optout')
      ->addOrderBy('activity_date_time')
      ->execute();
    $this->assertCount(3, $activities);
    $this->assertEquals([
      'subject' => 'Opt-Out from "Newsletter" via Mailingwork',
      'activity_date_time' => '2026-11-02 11:00:00',
      'source_contact_id' => $this->cronUserId,
      'target_contact_id' => [$alice],
      'medium_id:name' => 'web',
      // the mailing activity's campaign wins over the mailing's
      'campaign_id' => $parentCampaignId,
      'source_record_id' => $groupId,
      'activity_hierarchy.parent_activity_id' => $parent['activity_id'],
      'optout_information.optout_type' => 1,
      'optout_information.optout_source' => 1,
      'optout_information.optout_identifier' => (string) $mailing['id'],
      'optout_information.optout_item' => 'alice@example.org',
    ], array_diff_key($activities[0], ['id' => 1]));
    $this->assertEquals([
      'subject' => 'Added "is_opt_out" via Mailingwork',
      'activity_date_time' => '2026-11-02 11:01:00',
      'source_contact_id' => $this->cronUserId,
      'target_contact_id' => [$bob],
      'medium_id:name' => 'web',
      'campaign_id' => NULL,
      'source_record_id' => NULL,
      'activity_hierarchy.parent_activity_id' => NULL,
      'optout_information.optout_type' => 2,
      'optout_information.optout_source' => 1,
      'optout_information.optout_identifier' => NULL,
      'optout_information.optout_item' => 'bob@example.org',
    ], array_diff_key($activities[1], ['id' => 1]));
    $this->assertSame('alice@example.org', $this->getTargetEmail($activities[0]['id']));
    $this->assertSame('bob@example.org', $this->getTargetEmail($activities[1]['id']));
    // without a campaign on the mailing activity, the mailing's campaign
    $this->assertEquals([$carol], $activities[2]['target_contact_id']);
    $this->assertEquals($carolParent['activity_id'], $activities[2]['activity_hierarchy.parent_activity_id']);
    $this->assertEquals($campaignId, $activities[2]['campaign_id']);
  }

  private function optout(string $date, ?int $mailingIdentifier, string $email, array $lists): array {
    return [
      'email' => $mailingIdentifier,
      'recipient' => "r-$email",
      'date' => $date,
      'fields' => $this->recipientFields($email, NULL, 'id'),
      'listId' => $lists,
    ];
  }

  private function getTargetEmail(int $activityId): ?string {
    return \CRM_Core_DAO::singleValueQuery('
      SELECT ace.email
      FROM civicrm_activity_contact ac
      JOIN civicrm_activity_contact_email ace ON ace.activity_contact_id = ac.id
      WHERE ac.activity_id = %1', [1 => [$activityId, 'Integer']]);
  }

}
