<?php

use Civi\Api4\Activity;
use Civi\Api4\Email;

/**
 * MailingworkRetainedEmails.import
 *
 * @group headless
 */
class CRM_Mailingwork_RetainedEmailImportTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  public function testImportPutsEmailsOnHoldMonthByMonth(): void {
    $alice = $this->createContact('alice@example.org');
    $bob = $this->createContact('bob@example.org');
    Email::update(FALSE)
      ->addWhere('contact_id', '=', $bob)
      ->addValue('on_hold', 1)
      ->execute();
    $from = new DateTime('-70 days');
    \Civi::settings()->set('mailingwork_retained_emails_last_hardbounce_from', $from->format('Y-m-d H:i:s'));

    $this->mockMailingwork([
      self::FIELDS,
      ['total' => '2', 'data' => [['address' => 'alice@example.org'], ['address' => 'bob@example.org']]],
      ['total' => '1', 'data' => [['address' => 'nobody@example.org']]],
      ['total' => '0', 'data' => []],
    ]);

    $result = civicrm_api3('MailingworkRetainedEmails', 'import', $this->credentials());

    $this->assertAllResponsesUsed();
    $this->assertEquals(['success' => TRUE, 'activities' => 1, 'emails' => 3], $result['values']);
    // the setting stays: every run starts at the same date
    $this->assertSame($from->format('Y-m-d H:i:s'), \Civi::settings()->get('mailingwork_retained_emails_last_hardbounce_from'));
    $windows = [];
    foreach (array_slice($this->getRequests(), 1) as [$method, $params]) {
      $this->assertSame('getRetainedEmailAddresses', $method);
      $this->assertSame(self::USERNAME, $params['username']);
      $windows[] = [$params['advanced']['lastHardBounceFrom'], $params['advanced']['lastHardBounceTo']];
    }
    $this->assertSame($from->format('Y-m-d H:i:s'), $windows[0][0]);
    $this->assertSame($windows[0][1], $windows[1][0]);
    $this->assertSame((clone $from)->modify('+1 month')->format('Y-m-d H:i:s'), $windows[0][1]);

    $this->assertSame(1, Email::get(FALSE)->addWhere('contact_id', '=', $alice)->execute()->single()['on_hold']);
    $activity = Activity::get(FALSE)
      ->addSelect('id', 'subject', 'source_contact_id', 'target_contact_id')
      ->addWhere('activity_type_id:name', '=', 'contact_updated')
      ->execute()
      ->single();
    $this->assertSame('Email put on hold after too many bounces', $activity['subject']);
    $this->assertEquals($this->cronUserId, $activity['source_contact_id']);
    $this->assertEquals([$alice], $activity['target_contact_id']);
    $this->assertSame('alice@example.org', \CRM_Core_DAO::singleValueQuery('
      SELECT ace.email
      FROM civicrm_activity_contact ac
      JOIN civicrm_activity_contact_email ace ON ace.activity_contact_id = ac.id
      WHERE ac.activity_id = %1 AND ac.contact_id = %2', [
        1 => [$activity['id'], 'Integer'],
        2 => [$alice, 'Integer'],
      ]));
  }

}
