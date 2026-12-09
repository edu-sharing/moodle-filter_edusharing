<?php
// This file is part of Moodle - http://moodle.org/
//
// This program is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

declare(strict_types=1);

// Namespace does not meet PSR. Moodle likes it this way.
namespace filter_edusharing;

use advanced_testcase;
use coding_exception;
use core\moodle_database_for_testing;
use dml_exception;
use EduSharingApiClient\DisplayMode;
use EduSharingApiClient\EduSharingAuthHelper;
use EduSharingApiClient\EduSharingHelperBase;
use EduSharingApiClient\EduSharingNodeHelper;
use EduSharingApiClient\EduSharingNodeHelperConfig;
use EduSharingApiClient\MissingRightsException;
use EduSharingApiClient\NodeDeletedException;
use EduSharingApiClient\UrlHandling;
use EduSharingApiClient\Usage;
use EduSharingApiClient\UsageDeletedException;
use JsonException;
use mod_edusharing\EduSharingService;
use mod_edusharing\EduSharingUserException;
use mod_edusharing\UtilityFunctions;
use moodle_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use stdClass;
use testUtils\FakeConfig;

/**
 * class FilterUtilitiesTest
 *
 * @package    filter_edusharing
 * @copyright  metaVentis GmbH — http://metaventis.com
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(\filter_edusharing\FilterUtilities::class)]
final class filter_utilities_test extends advanced_testcase {
    /**
     * Function test_get_html_returns_proper_html_if_all_goes_well
     *
     * @return void
     *
     * @throws EduSharingUserException
     * @throws JsonException
     * @throws NodeDeletedException
     * @throws UsageDeletedException
     * @throws coding_exception
     * @throws dml_exception
     */
    public function test_get_html_returns_proper_html_if_all_goes_well(): void {
        $this->resetAfterTest();
        global $CFG;
        require_once($CFG->dirroot . '/mod/edusharing/eduSharingAutoloader.php');
        require_once($CFG->dirroot . '/mod/edusharing/tests/testUtils/FakeConfig.php');
        require_once($CFG->libdir . '/dml/tests/dml_test.php');
        $_POST['URL']              = 'www.test.de/test?course_id=1&obj_id=obj123&width=100&height=200&resource_id=1';
        $edureturn                 = new stdClass();
        $edureturn->object_version = '0';
        $edureturn->course         = 1;
        $edureturn->id             = 4;
        $edureturn->usage_id       = 'abc123';
        $user                      = $this->getDataGenerator()->create_user();
        $this->setUser($user);
        $eduusage        = new Usage('obj123', null, '1', '4', 'abc123');
        $edurenderparams = ['width' => '100', 'height' => '200'];
        $dbmock          = $this->getMockBuilder(moodle_database_for_testing::class)
            ->onlyMethods(['get_record'])
            ->getMock();
        $dbmock->expects($this->once())
            ->method('get_record')
            ->with('edusharing', ['id' => 1], '*', MUST_EXIST)
            ->willReturn($edureturn);
        // phpcs:ignore -- GLOBALS is supposed to be all caps.
        $GLOBALS['DB'] = $dbmock;
        $basehelper    = new EduSharingHelperBase('www.url.de', 'pkey123', 'appid123');
        $nodeconfig    = new EduSharingNodeHelperConfig(new UrlHandling(true));
        $authhelper    = new EduSharingAuthHelper($basehelper);
        $nodehelper    = new EduSharingNodeHelper($basehelper, $nodeconfig);
        $fakeconfig    = new FakeConfig();
        $fakeconfig->set_entries([
            'EDU_AUTH_KEY' => 'id',
        ]);
        $utils       = new UtilityFunctions($fakeconfig);
        $servicemock = $this->getMockBuilder(EduSharingService::class)
            ->setConstructorArgs([$authhelper, $nodehelper, $utils])
            ->onlyMethods(['get_node'])
            ->getMock();
        $servicemock->expects($this->once())
            ->method('get_node')
            ->with($eduusage, $edurenderparams, $user->id)
            ->willReturn(['detailsSnippet' => 'testSnippet']);
        $filterutils = new FilterUtilities($servicemock, $utils);
        $this->assertTrue($filterutils->get_html() === 'testSnippet');
    }

    /**
     * Function test_get_html_renders_usage_free_object_with_ticket_and_without_usage
     *
     * Objects without usage (nousage = 1) are rendered with the ticket of the current user. Node and version come
     * from the stored row, and no usage is looked up or used.
     *
     * Needs the API client with getNodeRenderingByTicket (php-auth-plugin, branch feature/usage-free-rendering).
     *
     * @return void
     *
     * @throws EduSharingUserException
     * @throws JsonException
     * @throws coding_exception
     * @throws dml_exception
     */
    public function test_get_html_renders_usage_free_object_with_ticket_and_without_usage(): void {
        $this->resetAfterTest();
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/edusharing/eduSharingAutoloader.php');
        require_once($CFG->dirroot . '/mod/edusharing/tests/testUtils/FakeConfig.php');
        $course = $this->getDataGenerator()->create_course();
        $record = new stdClass();
        $record->course         = $course->id;
        $record->name           = 'object';
        $record->introformat    = 0;
        $record->object_url     = 'ccrep://home/storedNode';
        $record->object_version = '2.0';
        $record->nousage        = 1;
        $record->timecreated    = time();
        $record->timemodified   = time();
        $record->id             = $DB->insert_record('edusharing', $record);
        // The node id in the request differs from the stored one, only the stored one may be used.
        $_POST['URL'] = 'www.test.de/test?course_id=1&obj_id=requestNode&width=100&height=200&resource_id=' . $record->id;
        $this->setUser($this->getDataGenerator()->create_user());
        $basehelper  = new EduSharingHelperBase('www.url.de', 'pkey123', 'appid123');
        $authhelper  = new EduSharingAuthHelper($basehelper);
        $nodehelper  = new EduSharingNodeHelper($basehelper, new EduSharingNodeHelperConfig(new UrlHandling(true)));
        $utils       = new UtilityFunctions(new FakeConfig());
        $servicemock = $this->getMockBuilder(EduSharingService::class)
            ->setConstructorArgs([$authhelper, $nodehelper, $utils])
            ->onlyMethods(['get_node_rendering_by_ticket', 'get_node', 'get_usage_id', 'get_ticket'])
            ->getMock();
        $servicemock->expects($this->never())->method('get_node');
        $servicemock->expects($this->never())->method('get_usage_id');
        $servicemock->expects($this->once())
            ->method('get_node_rendering_by_ticket')
            // PHPUnit matches by position, so the display mode left at its default is given too.
            ->with('storedNode', DisplayMode::INLINE, ['width' => '100', 'height' => '200'], '2.0')
            ->willReturn(['detailsSnippet' => 'snippet {{{LMS_INLINE_HELPER_SCRIPT}}}']);
        $html = (new FilterUtilities($servicemock, $utils))->get_html();
        $this->assertStringStartsWith('snippet ' . $CFG->wwwroot . '/mod/edusharing/contentRedirect.php?', $html);
        $this->assertStringContainsString('resourceId=' . $record->id, $html);
    }

    /**
     * Function test_get_html_returns_notice_if_user_may_not_read_usage_free_object
     *
     * A 403 of the repository (MissingRightsException) is answered with a notice instead of a failure.
     *
     * @return void
     *
     * @throws EduSharingUserException
     * @throws JsonException
     * @throws coding_exception
     * @throws dml_exception
     */
    public function test_get_html_returns_notice_if_user_may_not_read_usage_free_object(): void {
        $this->resetAfterTest();
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/edusharing/eduSharingAutoloader.php');
        require_once($CFG->dirroot . '/mod/edusharing/tests/testUtils/FakeConfig.php');
        $course = $this->getDataGenerator()->create_course();
        $record = new stdClass();
        $record->course         = $course->id;
        $record->name           = 'object';
        $record->introformat    = 0;
        $record->object_url     = 'ccrep://home/storedNode';
        $record->object_version = '2.0';
        $record->nousage        = 1;
        $record->timecreated    = time();
        $record->timemodified   = time();
        $record->id             = $DB->insert_record('edusharing', $record);
        $_POST['URL'] = 'www.test.de/test?course_id=1&obj_id=requestNode&width=100&height=200&resource_id=' . $record->id;
        $this->setUser($this->getDataGenerator()->create_user());
        $basehelper  = new EduSharingHelperBase('www.url.de', 'pkey123', 'appid123');
        $authhelper  = new EduSharingAuthHelper($basehelper);
        $nodehelper  = new EduSharingNodeHelper($basehelper, new EduSharingNodeHelperConfig(new UrlHandling(true)));
        $utils       = new UtilityFunctions(new FakeConfig());
        $servicemock = $this->getMockBuilder(EduSharingService::class)
            ->setConstructorArgs([$authhelper, $nodehelper, $utils])
            ->onlyMethods(['get_node_rendering_by_ticket'])
            ->getMock();
        $servicemock->expects($this->once())
            ->method('get_node_rendering_by_ticket')
            ->willThrowException(new MissingRightsException('no read permission'));
        $html = (new FilterUtilities($servicemock, $utils))->get_html();
        $this->assertStringContainsString(get_string('error_no_read_permission', 'mod_edusharing'), $html);
    }
}
