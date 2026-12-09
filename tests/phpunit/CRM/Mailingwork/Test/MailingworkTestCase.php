<?php

use Civi\Api4\Contact;
use Civi\Api4\CustomField;
use Civi\Api4\CustomGroup;
use Civi\Api4\OptionGroup;
use Civi\Api4\OptionValue;
use Civi\Test\CiviEnvBuilder;
use Civi\Test\HeadlessInterface;
use Civi\Test\TransactionalInterface;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * Headless environment with the site configuration the importers write to,
 * and a fake Mailingwork API.
 *
 * @group headless
 */
abstract class CRM_Mailingwork_Test_MailingworkTestCase extends TestCase implements HeadlessInterface, TransactionalInterface {

  protected const USERNAME = 'mw-user';

  protected const PASSWORD = 'mw-secret';

  /**
   * Mailingwork recipient fields (getFields).
   */
  protected const FIELDS = [
    ['id' => 1, 'name' => 'E-Mail'],
    ['id' => 3, 'name' => 'Firstname'],
    ['id' => 17, 'name' => 'Contact_ID'],
  ];

  /**
   * Contact the cron job runs as.
   *
   * @var int
   */
  protected $cronUserId;

  /**
   * @var \GuzzleHttp\Handler\MockHandler
   */
  private $mockHandler;

  /**
   * @var array
   */
  private $history = [];

  /**
   * Requests sent after all queued responses were used.
   *
   * @var array
   */
  private $unexpectedRequests = [];

  public function setUpHeadless(): CiviEnvBuilder {
    return \Civi\Test::headless()
      ->callback([self::class, 'createSiteActivityTypes'], 'mailingwork-site-activity-types-v1')
      // resolves the Contact_ID recipient field to contacts
      ->install(['de.systopia.identitytracker'])
      ->installMe(__DIR__)
      ->callback([self::class, 'createSiteConfiguration'], 'mailingwork-site-configuration-v2')
      ->apply();
  }

  /**
   * Components and activity types production has.
   */
  public static function createSiteActivityTypes(): void {
    \CRM_Core_BAO_ConfigSetting::enableComponent('CiviCampaign');
    $activityTypes = [
      'Online_Mailing' => 'Online Mailing',
      'Bounce' => 'Bounce',
      'contact_updated' => 'Contact Updated',
      'Optout' => 'Opt-Out',
    ];
    foreach ($activityTypes as $name => $label) {
      self::createOptionValue('activity_type', $name, $label);
    }
  }

  /**
   * Option groups and custom groups production has and the importers write
   * to. This extension doesn't create them.
   */
  public static function createSiteConfiguration(): void {
    self::createOptionGroup('email_provider', ['Mailingwork' => '1', 'Formunauts' => '2']);
    self::createOptionGroup('mailing_type', ['Standard' => '1', 'Transactional' => '2', 'Campaign' => '3']);
    self::createOptionGroup('bounce_type', ['Hardbounce' => '1', 'Softbounce' => '2']);
    self::createOptionGroup('optout_type', ['group' => '1', 'is_opt_out' => '2']);
    self::createOptionGroup('optout_source', ['Mailingwork' => '1', 'engagement_tool' => '2']);
    // medium of opt-out activities
    self::createOptionValue('encounter_medium', 'web', 'Web');

    self::createCustomGroup('activity_hierarchy', NULL, [
      'parent_activity_id' => ['data_type' => 'Int', 'html_type' => 'Text'],
    ]);
    self::createCustomGroup('email_information', ['Online_Mailing'], [
      'email' => ['data_type' => 'String', 'html_type' => 'Text'],
      'mailing_subject' => ['data_type' => 'String', 'html_type' => 'Text'],
      'mailing_description' => ['data_type' => 'String', 'html_type' => 'Text'],
      'sender_name' => ['data_type' => 'String', 'html_type' => 'Text'],
      'mailing_type' => ['data_type' => 'String', 'html_type' => 'Select', 'option_group_id:name' => 'mailing_type'],
      'email_provider' => ['data_type' => 'String', 'html_type' => 'Select', 'option_group_id:name' => 'email_provider'],
      'mailing_id' => ['data_type' => 'String', 'html_type' => 'Text'],
    ]);
    self::createCustomGroup('bounce_information', ['Bounce'], [
      'bounce_type' => ['data_type' => 'String', 'html_type' => 'Select', 'option_group_id:name' => 'bounce_type'],
      'email_provider' => ['data_type' => 'String', 'html_type' => 'Select', 'option_group_id:name' => 'email_provider'],
      'email' => ['data_type' => 'String', 'html_type' => 'Text'],
    ]);
    self::createCustomGroup('optout_information', ['Optout'], [
      'optout_type' => ['data_type' => 'Int', 'html_type' => 'Select', 'option_group_id:name' => 'optout_type'],
      'optout_source' => ['data_type' => 'Int', 'html_type' => 'Select', 'option_group_id:name' => 'optout_source'],
      'optout_identifier' => ['data_type' => 'String', 'html_type' => 'Text'],
      'optout_item' => ['data_type' => 'String', 'html_type' => 'Text'],
    ]);
  }

  private static function createOptionGroup(string $name, array $values): void {
    OptionGroup::create(FALSE)
      ->addValue('name', $name)
      ->addValue('title', $name)
      ->execute();
    foreach ($values as $optionName => $value) {
      self::createOptionValue($name, $optionName, $optionName, $value);
    }
  }

  private static function createOptionValue(string $group, string $name, string $label, ?string $value = NULL): void {
    $create = OptionValue::create(FALSE)
      ->addValue('option_group_id:name', $group)
      ->addValue('name', $name)
      ->addValue('label', $label);
    if ($value !== NULL) {
      $create->addValue('value', $value);
    }
    $create->execute();
  }

  private static function createCustomGroup(string $name, ?array $activityTypes, array $fields): void {
    $group = CustomGroup::create(FALSE)
      ->addValue('name', $name)
      ->addValue('title', $name)
      ->addValue('extends', 'Activity')
      ->addValue('table_name', 'civicrm_value_' . $name);
    if ($activityTypes) {
      $group->addValue('extends_entity_column_value:name', $activityTypes);
    }
    $group->execute();
    foreach ($fields as $fieldName => $values) {
      CustomField::create(FALSE)
        ->setValues($values + [
          'custom_group_id:name' => $name,
          'name' => $fieldName,
          'label' => $fieldName,
          'column_name' => $fieldName,
        ])
        ->execute();
    }
  }

  public function setUp(): void {
    parent::setUp();
    // cron runs the imports with `cv api --user=...`
    $this->cronUserId = $this->createContact('cron@example.org');
    \CRM_Core_Session::singleton()->set('userID', $this->cronUserId);
    // production has one: the imports fail for mailings without a campaign
    \Civi::settings()->set('mailingwork_fallback_campaign', $this->createCampaign('Mailingwork Fallback'));
    // production's value, set in case the default changes
    \Civi::settings()->set('mailingwork_use_mass_activities', TRUE);
  }

  public function tearDown(): void {
    \CRM_Core_Session::singleton()->set('userID', NULL);
    parent::tearDown();
  }

  /**
   * Queue Mailingwork API responses for every client the code creates.
   *
   * @param array $results
   *   Each item is the "result" of one API response, or a Response object.
   */
  protected function mockMailingwork(array $results): void {
    $responses = array_map(function ($result) {
      if ($result instanceof Response) {
        return $result;
      }
      return new Response(200, [], json_encode([
        'error' => 0,
        'message' => 'successfully executed',
        'result' => $result,
      ]));
    }, $results);
    $this->history = [];
    $this->unexpectedRequests = [];
    $mock = $this->mockHandler = new MockHandler($responses);
    // the recipient, bounce, opening and click imports catch the exception
    // of an empty queue per mailing
    $stack = HandlerStack::create(function (RequestInterface $request, array $options) use ($mock) {
      if (count($mock) === 0) {
        $path = explode('/', $request->getUri()->getPath());
        $this->unexpectedRequests[] = end($path) . ' ' . $request->getBody();
      }
      return $mock($request, $options);
    });
    $stack->push(Middleware::history($this->history));
    CRM_Mailingwork_Processor_Base::setDefaultHandler($stack);
  }

  /**
   * An error response of the Mailingwork API.
   */
  protected function mailingworkError(string $message): Response {
    return new Response(200, [], json_encode([
      'error' => 1,
      'message' => $message,
      'result' => NULL,
    ]));
  }

  /**
   * Requests sent to Mailingwork, as [method, form params].
   *
   * @return array
   */
  protected function getRequests(): array {
    return array_map(function (array $transaction) {
      /** @var \Psr\Http\Message\RequestInterface $request */
      $request = $transaction['request'];
      parse_str((string) $request->getBody(), $params);
      $path = explode('/', $request->getUri()->getPath());
      return [end($path), $params];
    }, $this->history);
  }

  /**
   * Names of the Mailingwork API methods called, in order.
   *
   * @return string[]
   */
  protected function getRequestMethods(): array {
    return array_column($this->getRequests(), 0);
  }

  protected function assertAllResponsesUsed(): void {
    $this->assertSame(0, $this->mockHandler->count(), 'Not all queued Mailingwork responses were requested');
    $this->assertSame([], $this->unexpectedRequests, 'Unexpected Mailingwork requests');
  }

  protected function credentials(): array {
    return ['username' => self::USERNAME, 'password' => self::PASSWORD];
  }

  protected function createContact(string $email, array $values = []): int {
    return Contact::create(FALSE)
      ->setValues($values + [
        'contact_type' => 'Individual',
        'first_name' => 'Test',
        'last_name' => $email,
      ])
      ->addChain('email', \Civi\Api4\Email::create(FALSE)
        ->addValue('contact_id', '$id')
        ->addValue('email', $email)
      )
      ->execute()
      ->first()['id'];
  }

  protected function createCampaign(string $name): int {
    return \Civi\Api4\Campaign::create(FALSE)
      ->addValue('name', $name)
      ->addValue('title', $name)
      ->execute()
      ->first()['id'];
  }

  /**
   * A mailing as returned by getMailings.
   */
  protected function mailingItem(int $id, array $values = []): array {
    return $values + [
      'id' => $id,
      'subject' => "Mailing $id",
      'description' => "Description $id",
      'type' => 'standard',
      'status' => 'done',
      'sendingTime' => date('Y-m-d 08:00:00', strtotime('-2 days')),
    ];
  }

  /**
   * Mailing details as returned by getEmailById.
   */
  protected function mailingDetails(int $folderId, array $values = []): array {
    return $values + [
      'senderName' => 'Greenpeace',
      'senderEmail' => 'service@example.org',
      'folderId' => $folderId,
    ];
  }

  /**
   * Recipient fields of an item ("field" or "id" key, depending on the API).
   */
  protected function recipientFields(?string $email, $contactId, string $key = 'field'): array {
    $fields = [];
    if ($email !== NULL) {
      $fields[] = [$key => 1, 'value' => $email];
    }
    if ($contactId !== NULL) {
      $fields[] = [$key => 17, 'value' => (string) $contactId];
    }
    return $fields;
  }

  /**
   * Create a mailing record as the mailing import leaves it.
   */
  protected function createMailing(int $identifier, array $values = []): array {
    $result = civicrm_api3('MailingworkMailing', 'create', $values + [
      'mailingwork_identifier' => $identifier,
      'subject' => "Mailing $identifier",
      'description' => "Description $identifier",
      'sender_name' => 'Greenpeace',
      'sending_date' => date('Y-m-d H:i:s', strtotime('-2 days')),
      'status_id' => 'done',
      'type_id' => 'standard',
    ]);
    return reset($result['values']);
  }

  /**
   * Create the Online_Mailing activity the recipient import creates for a
   * recipient (one activity per recipient).
   *
   * @return array
   *   activity_id and activity_contact_id of the target.
   */
  protected function createMailingActivity(array $mailing, int $contactId, string $email, ?int $campaignId = NULL): array {
    $activity = \Civi\Api4\Activity::create(FALSE)
      ->addValue('activity_type_id:name', 'Online_Mailing')
      ->addValue('activity_date_time', '2026-11-02 08:00:00')
      ->addValue('source_contact_id', $this->cronUserId)
      ->addValue('target_contact_id', [$contactId])
      ->addValue('subject', $mailing['subject'])
      ->addValue('campaign_id', $campaignId)
      ->addValue('email_information.email_provider', '1')
      ->addValue('email_information.mailing_id', (string) $mailing['id'])
      ->execute()
      ->first();
    $activityContactId = \Civi\Api4\ActivityContact::get(FALSE)
      ->addWhere('activity_id', '=', $activity['id'])
      ->addWhere('record_type_id:name', '=', 'Activity Targets')
      ->execute()
      ->single()['id'];
    civicrm_api3('ActivityContactEmail', 'create', [
      'activity_contact_id' => $activityContactId,
      'email' => $email,
    ]);
    return ['activity_id' => $activity['id'], 'activity_contact_id' => $activityContactId];
  }

  /**
   * @return array
   *   Row of a custom group's table for an entity.
   */
  protected function getCustomRow(string $customGroup, int $entityId): array {
    $dao = \CRM_Core_DAO::executeQuery("SELECT * FROM civicrm_value_{$customGroup} WHERE entity_id = %1", [
      1 => [$entityId, 'Integer'],
    ]);
    $this->assertTrue((bool) $dao->fetch(), "No $customGroup row for $entityId");
    return $dao->toArray();
  }

}
