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

namespace filter_edusharing;

use coding_exception;
use curl;
use dml_exception;
use EduSharingApiClient\EduSharingHelperBase;
use EduSharingApiClient\MissingRightsException;
use EduSharingApiClient\NodeDeletedException;
use EduSharingApiClient\Usage;
use EduSharingApiClient\UsageDeletedException;
use Exception;
use JsonException;
use mod_edusharing\Constants;
use mod_edusharing\EduSharingService;
use mod_edusharing\EduSharingUserException;
use mod_edusharing\UtilityFunctions;
use moodle_exception;
use stdClass;

defined('MOODLE_INTERNAL') || die();
require_once(dirname(__FILE__) . '/../../../mod/edusharing/lib.php');

/**
 * Class FilterUtilities
 *
 * @author Marian Ziegler <ziegler@edu-sharing.net>
 * @package filter_edusharing
 * @copyright metaVentis GmbH — http://metaventis.com
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class FilterUtilities {
    /**
     * @var EduSharingService|null
     */
    private ?EduSharingService $service;
    /**
     * @var UtilityFunctions|null
     */
    private ?UtilityFunctions $utils;

    /**
     * FilterUtilities constructor
     *
     * @param EduSharingService|null $service
     * @param UtilityFunctions|null $utils
     */
    public function __construct(
        ?EduSharingService $service = null,
        ?UtilityFunctions $utils = null,
    ) {
        $this->service = $service;
        $this->utils   = $utils;
        $this->init();
    }

    /**
     * Function init
     *
     * @return void
     */
    private function init(): void {
        if ($this->service === null) {
            $this->service = new EduSharingService();
        }
        if ($this->utils === null) {
            $this->utils = new UtilityFunctions();
        }
    }

    /**
     * Function getHtml
     *
     * @return string
     * @throws EduSharingUserException
     * @throws NodeDeletedException
     * @throws UsageDeletedException
     * @throws JsonException
     * @throws coding_exception
     * @throws dml_exception
     * @throws Exception
     */
    public function get_html(): string {
        global $DB;
        $url   = required_param('URL', PARAM_URL);
        $parts = parse_url($url);
        parse_str($parts['query'], $query);
        $resourceid = null;
        if (!empty($query['resource_id'])) {
            $resourceid = $query['resource_id'];
        } else {
            try {
                $resourceid = required_param('resource_id', PARAM_NOTAGS);
            } catch (Exception $exception) {
                unset($exception);
            }
        }
        if ($resourceid !== null) {
            $edusharing = $DB->get_record(Constants::EDUSHARING_TABLE, ['id' => $resourceid], '*', MUST_EXIST);
        } else {
            throw new EduSharingUserException('edusharing resource id missing in URL or GET');
        }
        if (!empty($edusharing->nousage)) {
            return $this->get_html_without_usage($edusharing, $query);
        }
        $usageid = $edusharing->usage_id;
        if (empty($usageid)) {
            try {
                $usagedata = new stdClass();
                $usagedata->ticket      = $this->service->get_ticket();
                $usagedata->nodeId      = $query['obj_id'];
                $usagedata->containerId = (string)$edusharing->course;
                $usagedata->resourceId  = (string)$edusharing->id;
                $usageid                = $this->service->get_usage_id($usagedata);
                $edusharing->usage_id   = $usageid;
                $DB->update_record('edusharing', $edusharing);
            } catch (Exception $exception) {
                debugging($exception->getMessage());
            }
        }
        if (empty($usageid)) {
            return $this->get_html_legacy_fallback($resourceid, $url, (int)$edusharing->course);
        }
        $renderparams = ['width' => $query['width'], 'height' => $query['height']];
        $node = $this->service->get_node(new Usage(
            $query['obj_id'],
            $edusharing->object_version === '0' ? null : $edusharing->object_version,
            (string)$edusharing->course,
            (string)$edusharing->id,
            $usageid
        ), $renderparams, $this->utils->get_auth_key());
        return $node['detailsSnippet'] ?? '';
    }

    /**
     * Function get_html_without_usage
     *
     * For objects without usage (nousage = 1, see mod_edusharing\local\usage_free_restore): the node is
     * rendered with the ticket of the current user, so the repository checks that user's own permissions.
     * The node and version are taken from the stored row, never from the request.
     *
     * @param stdClass $edusharing
     * @param array $query the query params of the requested url, only the rendering size is used
     * @return string the html, or a notice if the user may not read the object
     * @throws JsonException
     * @throws Exception
     */
    private function get_html_without_usage(stdClass $edusharing, array $query): string {
        global $CFG, $OUTPUT;
        $renderparams = [
            'width'  => $query['width'] ?? '',
            'height' => $query['height'] ?? '',
        ];
        try {
            $node = $this->service->get_node_rendering_by_ticket(
                nodeid: $this->utils->get_object_id_from_url($edusharing->object_url),
                renderingparams: $renderparams,
                version: $edusharing->object_version === '0' ? null : $edusharing->object_version
            );
        } catch (MissingRightsException) {
            // The repository answered 403: the user lacks Read permission, which is no failure on this side.
            return $OUTPUT->notification(get_string('error_no_read_permission', 'mod_edusharing'), 'info');
        }
        $html = $node['detailsSnippet'] ?? '';
        // Without a usage the repository cannot provide the content url, so it leads to our redirect.
        $html = str_replace(
            '{{{LMS_INLINE_HELPER_SCRIPT}}}',
            $CFG->wwwroot . '/mod/edusharing/contentRedirect.php?sesskey=' . sesskey()
                . '&resourceId=' . $edusharing->id . '&containerId=' . $edusharing->course,
            $html
        );
        return str_replace('{{{TICKET}}}', '', $html);
    }

    /**
     * Function get_html_legacy_fallback
     *
     * Sometimes the old ways are needed...
     *
     * @param string $resourceid
     * @param string $url
     * @param int $courseid
     * @return string
     * @throws coding_exception
     * @throws dml_exception
     */
    private function get_html_legacy_fallback(string $resourceid, string $url, int $courseid): string {
        global $CFG;
        require_once($CFG->libdir . '/filelib.php');
        $parts = parse_url($url);
        parse_str($parts['query'], $query);
        $ts = round(microtime(true) * 1000);
        $url .= '&ts=' . $ts;
        $signature = $this->service->sign($this->utils->get_config_entry('application_appid') . $ts . $query['obj_id']);
        $url .= '&sig=' . urlencode($signature);
        $url .= '&signedAlg=' . urlencode($this->service->get_signing_algorithm());
        $url .= '&signed=' . urlencode(get_config('edusharing', 'application_appid') . $ts . $query['obj_id']);
        $url .= '&videoFormat=' . optional_param('videoFormat', '', PARAM_TEXT);
        $internalurl = $this->utils->get_internal_url();
        if (!empty($internalurl)) {
            $url = str_replace(rtrim($this->utils->get_config_entry('application_cc_gui_url'), '/'), $internalurl, $url);
        }
        $curl = new curl();
        $options = [
            'CURLOPT_FOLLOWLOCATION' => 1,
            'CURLOPT_HEADER' => 0,
            'CURLOPT_RETURNTRANSFER' => 1,
            'CURLOPT_USERAGENT' => $_SERVER['HTTP_USER_AGENT'],
        ];
        if ($this->utils->get_config_entry('allow_registration_over_http') != '1') {
            $options[CURLOPT_SSL_VERIFYPEER] = false;
            $options[CURLOPT_SSL_VERIFYHOST] = false;
        }
        $curl->setopt($options);
        $inline = $curl->get($url);
        if ($curl->error) {
            $translation = get_string(
                'error_curl',
                'filter_edusharing',
                $this->utils->get_config_entry('application_appname')
            );
            throw new Exception($translation . $curl->error);
        }
        $html = str_replace(["\n", "\r", "\n"], '', $inline);
        $html = str_replace(
            "{{{LMS_INLINE_HELPER_SCRIPT}}}",
            $CFG->wwwroot . "/mod/edusharing/contentRedirect.php?sesskey="
                . sesskey() . "&resourceId=" . $resourceid . "&containerId=" . $courseid,
            $html
        );
        $title = optional_param('title', '', PARAM_TEXT);
        $html = preg_replace(
            "/<es:title[^>]*>.*<\/es:title>/Uims",
            mb_convert_encoding($title, 'UTF-8', mb_detect_encoding($title)),
            $html
        );
        if (str_contains($html, 'data-es-auth-required="true"')) {
            $ticket = $this->service->get_ticket();
            $html = str_replace('" data-es-auth-required="true"', '&ticket=' . $ticket . '"', $html);
        }
        $captionparam = optional_param('caption', '', PARAM_TEXT);
        $caption = mb_convert_encoding($captionparam, 'UTF-8', mb_detect_encoding($captionparam));
        if ($caption) {
            $html .= '<p class="caption">' . s($caption) . '</p>';
        }
        return $html;
    }
}
