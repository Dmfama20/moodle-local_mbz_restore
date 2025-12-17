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
 * Language strings.
 *
 * @package    local_mbz_restore
 * @copyright  2025
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'MBZ Course Restore';
$string['privacy:metadata'] = 'The MBZ Course Restore plugin does not store any personal data.';

// Capabilities.
$string['mbz_restore:restore'] = 'Restore courses from MBZ files via webservice';

// Settings.
$string['allowedimportpaths'] = 'Allowed import paths';
$string['allowedimportpaths_desc'] = 'Specify allowed directories for local MBZ file imports (one per line). If empty, any path can be used. Example:<br>/var/moodle/imports<br>/mnt/backups';

// Errors.
$string['invalidbase64'] = 'Invalid base64 encoded file content';
$string['cannotsavembzfile'] = 'Cannot save MBZ file to temporary directory';
$string['cannotextractmbz'] = 'Cannot extract MBZ file';
$string['precheckfailed'] = 'Restore precheck failed: {$a}';
$string['restorefailed'] = 'Course restore failed: {$a}';
$string['invalidcategoryid'] = 'Invalid category ID';
$string['nombzfileprovided'] = 'No MBZ file provided. Either mbzfile (base64) or mbzfilepath (local path) must be specified.';
$string['filenotfound'] = 'File not found: {$a}';
$string['pathnotfile'] = 'Path is not a file: {$a}';
$string['filenotreadable'] = 'File is not readable: {$a}';
$string['pathnotallowed'] = 'File path is not in an allowed import directory: {$a}';
$string['invalidfileextension'] = 'Invalid file extension. Only .mbz files are allowed: {$a}';

// Success.
$string['restoresuccess'] = 'Course restored successfully';
