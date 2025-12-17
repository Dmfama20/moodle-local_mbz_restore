<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * External webservice for restoring courses from MBZ files.
 *
 * @package    local_mbz_restore
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_mbz_restore\external;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/externallib.php');
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

use external_api;
use external_function_parameters;
use external_value;
use external_single_structure;
use external_multiple_structure;
use context_system;
use context_coursecat;
use backup;
use restore_controller;
use restore_dbops;

/**
 * External API for course restoration from MBZ files.
 */
class restore_course extends external_api {

    /**
     * Returns description of method parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([
            'mbzfile' => new external_value(PARAM_RAW, 'Base64 encoded MBZ file content (if mbzfilepath is not provided)', VALUE_DEFAULT, ''),
            'mbzfilepath' => new external_value(PARAM_PATH, 'Path to MBZ file on server filesystem (alternative to mbzfile)', VALUE_DEFAULT, ''),
            'filename' => new external_value(PARAM_FILE, 'Original filename', VALUE_DEFAULT, 'course_backup.mbz'),
            'categoryid' => new external_value(PARAM_INT, 'Target category ID (0 for default)', VALUE_DEFAULT, 0),
            'options' => new external_single_structure([
                'include_users' => new external_value(PARAM_BOOL, 'Include user data', VALUE_DEFAULT, false),
                'include_role_assignments' => new external_value(PARAM_BOOL, 'Include role assignments', VALUE_DEFAULT, false),
                'include_activities' => new external_value(PARAM_BOOL, 'Include activities', VALUE_DEFAULT, true),
                'include_blocks' => new external_value(PARAM_BOOL, 'Include blocks', VALUE_DEFAULT, true),
                'include_filters' => new external_value(PARAM_BOOL, 'Include filters', VALUE_DEFAULT, true),
                'include_comments' => new external_value(PARAM_BOOL, 'Include comments', VALUE_DEFAULT, true),
                'include_badges' => new external_value(PARAM_BOOL, 'Include badges', VALUE_DEFAULT, false),
                'include_calendarevents' => new external_value(PARAM_BOOL, 'Include calendar events', VALUE_DEFAULT, false),
                'include_userscompletion' => new external_value(PARAM_BOOL, 'Include user completion', VALUE_DEFAULT, false),
                'include_logs' => new external_value(PARAM_BOOL, 'Include logs', VALUE_DEFAULT, false),
                'include_histories' => new external_value(PARAM_BOOL, 'Include grade histories', VALUE_DEFAULT, false),
                'include_questionbank' => new external_value(PARAM_BOOL, 'Include question bank', VALUE_DEFAULT, true),
                'include_groups' => new external_value(PARAM_BOOL, 'Include groups', VALUE_DEFAULT, false),
                'include_contentbankcontent' => new external_value(PARAM_BOOL, 'Include content bank', VALUE_DEFAULT, false),
                'include_legacyfiles' => new external_value(PARAM_BOOL, 'Include legacy files', VALUE_DEFAULT, false),
                'include_permissions' => new external_value(PARAM_BOOL, 'Include permissions', VALUE_DEFAULT, false),
                'enrolment_mode' => new external_value(PARAM_INT, 'Enrolment mode: 0=never, 1=with users, 2=always', VALUE_DEFAULT, 2),
                'keep_manual_enrolments' => new external_value(PARAM_BOOL, 'Keep manual enrolments', VALUE_DEFAULT, true),
                'keep_groups_and_groupings' => new external_value(PARAM_BOOL, 'Keep groups and groupings', VALUE_DEFAULT, true),
            ], 'Restore options', VALUE_DEFAULT, []),
        ]);
    }

    /**
     * Restore a course from an MBZ file.
     *
     * @param string $mbzfile Base64 encoded MBZ file content
     * @param string $mbzfilepath Path to MBZ file on server filesystem
     * @param string $filename Original filename
     * @param int $categoryid Target category ID
     * @param array $options Restore options
     * @return array Result information
     */
    public static function execute($mbzfile, $mbzfilepath, $filename, $categoryid, $options) {
        global $CFG, $DB, $USER;

        // Validate parameters.
        $params = self::validate_parameters(self::execute_parameters(), [
            'mbzfile' => $mbzfile,
            'mbzfilepath' => $mbzfilepath,
            'filename' => $filename,
            'categoryid' => $categoryid,
            'options' => $options,
        ]);

        // Validate context and check capability.
        $context = context_system::instance();
        self::validate_context($context);
        require_capability('moodle/restore:restorecourse', $context);

        // Set default options.
        $defaultoptions = [
            'include_users' => false,
            'include_role_assignments' => false,
            'include_activities' => true,
            'include_blocks' => true,
            'include_filters' => true,
            'include_comments' => true,
            'include_badges' => false,
            'include_calendarevents' => false,
            'include_userscompletion' => false,
            'include_logs' => false,
            'include_histories' => false,
            'include_questionbank' => true,
            'include_groups' => false,
            'include_contentbankcontent' => false,
            'include_legacyfiles' => false,
            'include_permissions' => false,
            'enrolment_mode' => backup::ENROL_ALWAYS,
            'keep_manual_enrolments' => true,
            'keep_groups_and_groupings' => true,
        ];
        $options = array_merge($defaultoptions, $params['options']);

        // Validate category.
        if ($params['categoryid'] > 0) {
            if (!$DB->record_exists('course_categories', ['id' => $params['categoryid']])) {
                throw new \moodle_exception('invalidcategoryid', 'local_mbz_restore');
            }
            $categorycontext = context_coursecat::instance($params['categoryid']);
            require_capability('moodle/restore:restoretargetimport', $categorycontext);
        } else {
            // Use default category.
            $params['categoryid'] = $CFG->defaultrequestcategory ?? 1;
        }

        try {
            // Increase time and memory limits for large restores.
            \core_php_time_limit::raise(3600); // 1 hour
            raise_memory_limit(MEMORY_EXTRA);

            // Create temporary directory for working files.
            $workdir = make_backup_temp_directory('mbz_restore_work_' . time() . '_' . $USER->id);

            // Determine if we're using local file or base64.
            if (!empty($params['mbzfilepath'])) {
                // Use local filesystem file.
                $mbzfilepath = self::validate_and_get_local_file($params['mbzfilepath']);
            } else if (!empty($params['mbzfile'])) {
                // Decode base64 file.
                $filecontents = base64_decode($params['mbzfile'], true);
                if ($filecontents === false) {
                    throw new \moodle_exception('invalidbase64', 'local_mbz_restore');
                }

                // Save MBZ file to temp directory.
                $mbzfilepath = $workdir . '/' . clean_filename($params['filename']);
                if (file_put_contents($mbzfilepath, $filecontents) === false) {
                    throw new \moodle_exception('cannotsavembzfile', 'local_mbz_restore');
                }
            } else {
                throw new \moodle_exception('nombzfileprovided', 'local_mbz_restore');
            }

            // Create backup directory for extraction (required location for restore_controller).
            $backupdir = 'restore_' . uniqid();
            $extractpath = $CFG->tempdir . DIRECTORY_SEPARATOR . 'backup' . DIRECTORY_SEPARATOR . $backupdir;

            // Ensure the backup temp directory exists.
            if (!check_dir_exists($CFG->tempdir . DIRECTORY_SEPARATOR . 'backup', true, true)) {
                throw new \moodle_exception('cannotcreatebackupdir', 'local_mbz_restore');
            }

            // Extract MBZ file to the correct location.
            $fp = get_file_packer('application/vnd.moodle.backup');
            if (!$fp->extract_to_pathname($mbzfilepath, $extractpath)) {
                throw new \moodle_exception('cannotextractmbz', 'local_mbz_restore');
            }

            // Parse course information from backup.
            $courseinfo = self::get_course_info_from_backup($extractpath);

            // Create new course.
            $courseid = restore_dbops::create_new_course(
                $courseinfo['fullname'],
                $courseinfo['shortname'],
                $params['categoryid']
            );

            // Initialize restore controller with the backup directory name (not full path).
            $rc = new restore_controller(
                $backupdir,
                $courseid,
                backup::INTERACTIVE_NO,
                backup::MODE_GENERAL,
                $USER->id,
                backup::TARGET_NEW_COURSE
            );

            // Apply restore settings.
            self::apply_restore_settings($rc, $options);

            // Execute precheck.
            $rc->execute_precheck();

            // Check precheck results - only fail if there are actual errors (not just warnings).
            $precheckresults = $rc->get_precheck_results();
            if (is_array($precheckresults) && !empty($precheckresults['errors'])) {
                $errors = [];
                foreach ($precheckresults['errors'] as $error) {
                    if (is_array($error)) {
                        $errors[] = implode(': ', $error);
                    } else {
                        $errors[] = $error;
                    }
                }
                $errormsg = implode('; ', $errors);
                throw new \moodle_exception('precheckfailed', 'local_mbz_restore', '', $errormsg);
            }

            // Execute restore plan.
            $rc->execute_plan();

            // Get the restored course.
            $course = $DB->get_record('course', ['id' => $courseid], '*', MUST_EXIST);

            // Check for warnings or errors.
            $warnings = [];
            $logs = $DB->get_records_sql(
                'SELECT * FROM {backup_logs}
                 WHERE backupid = :backupid
                 AND (loglevel = :warning OR loglevel = :error)',
                [
                    'backupid' => $rc->get_restoreid(),
                    'warning' => backup::LOG_WARNING,
                    'error' => backup::LOG_ERROR
                ]
            );

            foreach ($logs as $log) {
                $warnings[] = $log->message;
            }

            // Clean up.
            $rc->destroy();
            if (isset($workdir) && file_exists($workdir)) {
                fulldelete($workdir);
            }
            if (isset($extractpath) && file_exists($extractpath)) {
                fulldelete($extractpath);
            }

            return [
                'success' => true,
                'courseid' => $courseid,
                'coursename' => $course->fullname,
                'courseshortname' => $course->shortname,
                'categoryid' => $course->category,
                'warnings' => $warnings,
                'message' => get_string('restoresuccess', 'local_mbz_restore'),
            ];

        } catch (\Exception $e) {
            // Clean up on error.
            if (isset($rc)) {
                $rc->destroy();
            }
            if (isset($workdir) && file_exists($workdir)) {
                fulldelete($workdir);
            }
            if (isset($extractpath) && file_exists($extractpath)) {
                fulldelete($extractpath);
            }
            if (isset($courseid) && $courseid > 0) {
                // Try to delete the created course if restore failed.
                delete_course($courseid, false);
            }

            throw new \moodle_exception('restorefailed', 'local_mbz_restore', '', $e->getMessage());
        }
    }

    /**
     * Get course information from backup archive.
     *
     * @param string $extractpath Path to extracted backup
     * @return array Course information (fullname, shortname)
     */
    protected static function get_course_info_from_backup($extractpath) {
        // Try to read course.xml (old backup format).
        $coursexmlpath = $extractpath . '/course/course.xml';
        if (file_exists($coursexmlpath)) {
            $xml = simplexml_load_file($coursexmlpath);
            if ($xml && isset($xml->fullname) && isset($xml->shortname)) {
                return [
                    'fullname' => (string)$xml->fullname,
                    'shortname' => (string)$xml->shortname,
                ];
            }
        }

        // Try to read moodle_backup.xml (new backup format).
        $backupxmlpath = $extractpath . '/moodle_backup.xml';
        if (file_exists($backupxmlpath)) {
            $xml = simplexml_load_file($backupxmlpath);
            if ($xml && isset($xml->information->original_course_fullname) && isset($xml->information->original_course_shortname)) {
                return [
                    'fullname' => (string)$xml->information->original_course_fullname,
                    'shortname' => (string)$xml->information->original_course_shortname . '_restored_' . time(),
                ];
            }
        }

        // Fallback if XML parsing fails.
        return [
            'fullname' => 'Restored Course ' . time(),
            'shortname' => 'restored_' . time(),
        ];
    }

    /**
     * Apply restore settings based on options.
     *
     * @param restore_controller $rc Restore controller
     * @param array $options Restore options
     */
    protected static function apply_restore_settings($rc, $options) {
        $plan = $rc->get_plan();

        // Helper function to safely set a setting value.
        $setsetting = function($settingname, $value) use ($plan) {
            if ($plan->setting_exists($settingname)) {
                $setting = $plan->get_setting($settingname);
                if ($setting && $setting->get_status() == \backup_setting::NOT_LOCKED) {
                    $setting->set_value($value);
                }
            }
        };

        // Set user data settings.
        if ($options['include_users']) {
            $setsetting('users', 1);
        }

        // Set role assignments.
        $setsetting('role_assignments', $options['include_role_assignments'] ? 1 : 0);

        // Set activities.
        $setsetting('activities', $options['include_activities'] ? 1 : 0);

        // Set blocks.
        $setsetting('blocks', $options['include_blocks'] ? 1 : 0);

        // Set filters.
        $setsetting('filters', $options['include_filters'] ? 1 : 0);

        // Set comments.
        $setsetting('comments', $options['include_comments'] ? 1 : 0);

        // Set badges.
        $setsetting('badges', $options['include_badges'] ? 1 : 0);

        // Set calendar events.
        $setsetting('calendarevents', $options['include_calendarevents'] ? 1 : 0);

        // Set user completion.
        $setsetting('userscompletion', $options['include_userscompletion'] ? 1 : 0);

        // Set logs.
        $setsetting('logs', $options['include_logs'] ? 1 : 0);

        // Set histories.
        $setsetting('grade_histories', $options['include_histories'] ? 1 : 0);

        // Set question bank.
        $setsetting('questionbank', $options['include_questionbank'] ? 1 : 0);

        // Set groups.
        $setsetting('groups', $options['include_groups'] ? 1 : 0);

        // Set content bank.
        $setsetting('contentbankcontent', $options['include_contentbankcontent'] ? 1 : 0);

        // Set legacy files.
        $setsetting('legacyfiles', $options['include_legacyfiles'] ? 1 : 0);

        // Set enrolments.
        $enrolmodes = [
            0 => backup::ENROL_NEVER,
            1 => backup::ENROL_WITHUSERS,
            2 => backup::ENROL_ALWAYS,
        ];
        $enrolmode = $enrolmodes[$options['enrolment_mode']] ?? backup::ENROL_ALWAYS;

        foreach ($plan->get_tasks() as $task) {
            if ($task instanceof \restore_enrolments_structure_step) {
                $task->set_enrolment_mode($enrolmode);
            }
        }

        // Set keep settings.
        $setsetting('keep_roles_and_enrolments', $options['keep_manual_enrolments'] ? 1 : 0);
        $setsetting('keep_groups_and_groupings', $options['keep_groups_and_groupings'] ? 1 : 0);
    }

    /**
     * Validate and get local file path.
     *
     * @param string $filepath Path to the MBZ file
     * @return string Validated file path
     * @throws \moodle_exception
     */
    protected static function validate_and_get_local_file($filepath) {
        global $CFG;

        // Resolve to real path to prevent directory traversal attacks.
        $realpath = realpath($filepath);
        if ($realpath === false) {
            throw new \moodle_exception('filenotfound', 'local_mbz_restore', '', $filepath);
        }

        // Check if file exists and is readable.
        if (!file_exists($realpath)) {
            throw new \moodle_exception('filenotfound', 'local_mbz_restore', '', $realpath);
        }

        if (!is_file($realpath)) {
            throw new \moodle_exception('pathnotfile', 'local_mbz_restore', '', $realpath);
        }

        if (!is_readable($realpath)) {
            throw new \moodle_exception('filenotreadable', 'local_mbz_restore', '', $realpath);
        }

        // Check if path is within allowed directories (if configured).
        $allowedpaths = get_config('local_mbz_restore', 'allowed_import_paths');
        if (!empty($allowedpaths)) {
            $allowedpaths = array_map('trim', explode("\n", $allowedpaths));
            $isallowed = false;

            foreach ($allowedpaths as $allowedpath) {
                if (empty($allowedpath)) {
                    continue;
                }

                // Resolve allowed path to real path.
                $allowedrealpath = realpath($allowedpath);
                if ($allowedrealpath === false) {
                    continue;
                }

                // Check if file is within allowed directory.
                if (strpos($realpath, $allowedrealpath . DIRECTORY_SEPARATOR) === 0) {
                    $isallowed = true;
                    break;
                }
            }

            if (!$isallowed) {
                throw new \moodle_exception('pathnotallowed', 'local_mbz_restore', '', $realpath);
            }
        }

        // Validate file extension.
        $fileext = pathinfo($realpath, PATHINFO_EXTENSION);
        if (strtolower($fileext) !== 'mbz') {
            throw new \moodle_exception('invalidfileextension', 'local_mbz_restore', '', $realpath);
        }

        return $realpath;
    }

    /**
     * Returns description of method result value.
     *
     * @return external_single_structure
     */
    public static function execute_returns() {
        return new external_single_structure([
            'success' => new external_value(PARAM_BOOL, 'Whether the restore was successful'),
            'courseid' => new external_value(PARAM_INT, 'ID of the restored course'),
            'coursename' => new external_value(PARAM_TEXT, 'Full name of the restored course'),
            'courseshortname' => new external_value(PARAM_TEXT, 'Short name of the restored course'),
            'categoryid' => new external_value(PARAM_INT, 'Category ID of the restored course'),
            'warnings' => new external_multiple_structure(
                new external_value(PARAM_TEXT, 'Warning message'),
                'Any warnings during restore',
                VALUE_OPTIONAL
            ),
            'message' => new external_value(PARAM_TEXT, 'Result message'),
        ]);
    }
}
