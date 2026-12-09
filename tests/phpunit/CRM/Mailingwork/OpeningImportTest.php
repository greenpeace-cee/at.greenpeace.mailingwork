<?php

use Civi\Api4\MailingworkMailing;
use Civi\Api4\MailingworkOpening;

/**
 * MailingworkOpening.import
 *
 * @group headless
 */
class CRM_Mailingwork_OpeningImportTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  private const PARAMS = ['skip_mailing_sync' => 1, 'soft_limit' => 2000000];

  public function testImportStoresOpenings(): void {
    $alice = $this->createContact('alice@example.org');
    $bob = $this->createContact('bob@example.org');
    $carol = $this->createContact('carol@example.org');
    $mailing = $this->createMailing(100, ['recipient_sync_status_id' => 'in_progress']);
    // not synced yet: recipients first
    $pending = $this->createMailing(101);
    $aliceParent = $this->createMailingActivity($mailing, $alice, 'alice@example.org');
    $bobParent = $this->createMailingActivity($mailing, $bob, 'bob@example.org');

    $this->mockMailingwork([
      self::FIELDS,
      [
        $this->opening('2026-11-02 10:00:00', 'alice@example.org', $alice, 'Desktop', 'Thunderbird'),
        $this->opening('2026-11-02 10:05:00', 'bob@example.org', $bob, 'Mobile', 'iPhone Mail'),
        // no mailing activity
        $this->opening('2026-11-02 10:06:00', 'carol@example.org', $carol, 'Mobile', 'iPhone Mail'),
        // unknown contact
        $this->opening('2026-11-02 10:07:00', 'nobody@example.org', 900000099, 'Mobile', 'iPhone Mail'),
      ],
    ]);

    $result = civicrm_api3('MailingworkOpening', 'import', $this->credentials() + self::PARAMS);

    $this->assertAllResponsesUsed();
    $this->assertEquals([
      $mailing['id'] => [
        'success' => TRUE,
        'openings' => 4,
        'imported_openings' => 2,
        'date' => '2026-11-02 10:05:00',
      ],
    ], $result['values']);
    $this->assertSame(['getFields', 'getOpeningsByEmailId'], $this->getRequestMethods());
    $this->assertSame([
      'emailId' => '100',
      'advanced' => [
        'fieldId' => '1,17',
        'passDate' => '1',
        'userAgentType' => '1',
        'userAgent' => '1',
      ],
      'username' => self::USERNAME,
      'password' => self::PASSWORD,
    ], $this->getRequests()[1][1]);
    $this->assertEquals([
      'opening_sync_date' => '2026-11-02 10:05:00',
      'opening_sync_status_id:name' => 'in_progress',
    ], $this->getSyncState($mailing['id']));
    $this->assertSame('pending', $this->getSyncState($pending['id'])['opening_sync_status_id:name']);
    $this->assertSame([
      [$aliceParent['activity_contact_id'], '2026-11-02 10:00:00', 'Desktop', 'Thunderbird'],
      [$bobParent['activity_contact_id'], '2026-11-02 10:05:00', 'Mobile', 'iPhone Mail'],
    ], $this->getOpenings());
  }

  public function testImportMergesKnownOpenings(): void {
    $alice = $this->createContact('alice@example.org');
    $mailing = $this->createMailing(100, ['recipient_sync_status_id' => 'completed']);
    $parent = $this->createMailingActivity($mailing, $alice, 'alice@example.org');
    $this->mockMailingwork([
      self::FIELDS,
      [$this->opening('2026-11-02 10:00:00', 'alice@example.org', $alice, 'Desktop', 'Thunderbird')],
      self::FIELDS,
      [$this->opening('2026-11-02 10:00:00', 'alice@example.org', $alice, 'Desktop', 'Outlook')],
    ]);

    civicrm_api3('MailingworkOpening', 'import', $this->credentials() + self::PARAMS);
    $result = civicrm_api3('MailingworkOpening', 'import', $this->credentials() + self::PARAMS);

    $this->assertAllResponsesUsed();
    $this->assertSame('2026-11-02 10:00:00', $this->getRequests()[3][1]['advanced']['startDate']);
    $this->assertSame(0, $result['values'][$mailing['id']]['imported_openings']);
    $this->assertSame([
      [$parent['activity_contact_id'], '2026-11-02 10:00:00', 'Desktop', 'Outlook'],
    ], $this->getOpenings());
  }

  private function opening(string $date, string $email, int $contactId, string $userAgentType, string $userAgent): array {
    return [
      'recipient' => "r$contactId",
      'date' => $date,
      'userAgentType' => $userAgentType,
      'userAgent' => $userAgent,
      'fields' => $this->recipientFields($email, $contactId, 'id'),
    ];
  }

  private function getOpenings(): array {
    $openings = MailingworkOpening::get(FALSE)
      ->addSelect('activity_contact_id', 'opening_date', 'user_agent_type_id:name', 'user_agent_id:name')
      ->addOrderBy('opening_date')
      ->execute();
    return array_map(function ($opening) {
      return [
        $opening['activity_contact_id'],
        $opening['opening_date'],
        $opening['user_agent_type_id:name'],
        $opening['user_agent_id:name'],
      ];
    }, (array) $openings);
  }

  private function getSyncState(int $mailingId): array {
    $mailing = MailingworkMailing::get(FALSE)
      ->addSelect('opening_sync_date', 'opening_sync_status_id:name')
      ->addWhere('id', '=', $mailingId)
      ->execute()
      ->single();
    unset($mailing['id']);
    return $mailing;
  }

}
