<?php

/**
 * API3 actions other code calls with fixed parameters.
 *
 * @group headless
 */
class CRM_Mailingwork_ApiTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  /**
   * Fields come as a JSON string of {"id", "value"} objects (MySQL
   * JSON_ARRAY output), the list ID as a number.
   */
  public function testRecipientCreateSendsFieldsAsGiven(): void {
    $fields = '[{"id": "1", "value": "alice@example.org"}, {"id": "17", "value": 42}, {"id": "33", "value": "12.5"}]';
    $this->mockMailingwork([12345]);

    civicrm_api3('MailingworkRecipient', 'create', $this->credentials() + [
      'mailingwork_fields' => $fields,
      'mailingwork_list_id' => 189,
    ]);

    $this->assertAllResponsesUsed();
    $this->assertSame([
      [
        'createRecipient',
        [
          'listId' => '189',
          'fields' => $fields,
          'username' => self::USERNAME,
          'password' => self::PASSWORD,
        ],
      ],
    ], $this->getRequests());
  }

  public function testRecipientCreateFailsOnApiError(): void {
    $this->mockMailingwork([$this->mailingworkError('invalid list')]);
    $this->expectException(CRM_Core_Exception::class);
    $this->expectExceptionMessage('invalid list');
    civicrm_api3('MailingworkRecipient', 'create', $this->credentials() + [
      'mailingwork_fields' => '[{"id": "1", "value": "alice@example.org"}]',
      'mailingwork_list_id' => 189,
    ]);
  }

  /**
   * MailingworkMailing.get by Mailingwork ID with the campaign chained: from
   * the description, else the closest folder with a campaign, else the
   * fallback setting.
   */
  public function testGetMailingWithCampaign(): void {
    $folderCampaign = $this->createCampaign('Folder');
    $mailingCampaign = $this->createCampaign('Mailing');
    $root = civicrm_api3('MailingworkFolder', 'create', [
      'mailingwork_identifier' => 10,
      'name' => 'Root',
      'campaign_id' => $folderCampaign,
    ])['id'];
    $child = civicrm_api3('MailingworkFolder', 'create', [
      'mailingwork_identifier' => 11,
      'name' => 'Child',
      'parent_id' => $root,
    ])['id'];
    $this->createMailing(100, ['description' => "Oceans [CiviCampaign=$mailingCampaign]", 'mailingwork_folder_id' => $child]);
    $this->createMailing(101, ['mailingwork_folder_id' => $child]);
    $this->createMailing(102);

    $campaigns = [];
    foreach (['100', '101', '102'] as $identifier) {
      $mailing = reset(civicrm_api3('MailingworkMailing', 'get', [
        'return' => ['id'],
        'mailingwork_identifier' => $identifier,
        'api.MailingworkMailing.getcampaign' => [],
      ])['values']);
      $this->assertNotEmpty($mailing['id']);
      $campaigns[$identifier] = $mailing['api.MailingworkMailing.getcampaign']['values']['id'];
    }

    $this->assertEquals([
      '100' => $mailingCampaign,
      '101' => $folderCampaign,
      '102' => \Civi::settings()->get('mailingwork_fallback_campaign'),
    ], $campaigns);
  }

}
