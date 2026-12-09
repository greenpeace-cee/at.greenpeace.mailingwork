<?php

/**
 * The Mailings and Folders pages.
 *
 * @group headless
 */
class CRM_Mailingwork_PageTest extends CRM_Mailingwork_Test_MailingworkTestCase {

  public function tearDown(): void {
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = NULL;
    unset($_GET['q'], $_REQUEST['q'], $_SERVER['REQUEST_URI']);
    parent::tearDown();
  }

  public function testPagesShowMailingsAndFolders(): void {
    $campaignId = $this->createCampaign('Oceans');
    $root = civicrm_api3('MailingworkFolder', 'create', [
      'mailingwork_identifier' => 10,
      'name' => 'Root & Co',
      'campaign_id' => $campaignId,
    ])['id'];
    $child = civicrm_api3('MailingworkFolder', 'create', [
      'mailingwork_identifier' => 11,
      'name' => 'Child',
      'parent_id' => $root,
    ])['id'];
    $this->createMailing(100, [
      'subject' => 'Save <the> whales',
      'mailingwork_folder_id' => $child,
      'recipient_sync_date' => '2026-11-02 08:00:01',
      'recipient_sync_status_id' => 'in_progress',
    ]);
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = ['access CiviCRM', 'access CiviMail'];

    $html = $this->renderPage('civicrm/mailingwork/mailings');
    $this->assertStringContainsString('Save &lt;the&gt; whales', $html);
    $this->assertStringContainsString('<td>Child</td>', $html);
    $this->assertStringContainsString('<td>Oceans</td>', $html);
    $this->assertStringContainsString('2026-11-02 08:00:01', $html);
    $this->assertStringContainsString('In Progress', $html);
    $this->assertStringContainsString('the <strong>default campaign "Mailingwork Fallback"</strong> is used', $html);

    $html = $this->renderPage('civicrm/mailingwork/folders');
    $this->assertStringContainsString('Root &amp; Co', $html);
    $this->assertStringContainsString('<td style="padding-left: 25px">Child</td>', $html);
    $this->assertStringContainsString('>Oceans</td>', $html);
    $this->assertStringContainsString('the default campaign "Mailingwork Fallback"', $html);
  }

  public function testPagesNeedAccessCiviMail(): void {
    \CRM_Core_Config::singleton()->userPermissionClass->permissions = ['access CiviCRM'];
    foreach (['civicrm/mailingwork/mailings', 'civicrm/mailingwork/folders'] as $path) {
      try {
        $this->renderPage($path);
        $this->fail("$path should be denied");
      }
      catch (CRM_Core_Exception $e) {
        $this->assertStringContainsString('not have permission', $e->getMessage());
      }
    }
  }

  private function renderPage(string $path): string {
    $_GET['q'] = $_REQUEST['q'] = $path;
    $_SERVER['REQUEST_URI'] = '/' . $path;
    ob_start();
    try {
      \CRM_Core_Invoke::_invoke(explode('/', $path));
    }
    finally {
      $html = ob_get_clean();
    }
    return $html;
  }

}
