<?php
/**
 * Diagnostic page for local_mbz_restore plugin
 *
 * Access via: https://hsbo-moodle.ebwl-oer.de/local/mbz_restore/diagnose.php
 */

require_once('../../config.php');

// Allow only for logged-in admins
require_login();

$systemcontext = context_system::instance();
$PAGE->set_context($systemcontext);
$PAGE->set_url('/local/mbz_restore/diagnose.php');
$PAGE->set_title('MBZ Restore Plugin Diagnostics');
$PAGE->set_heading('MBZ Restore Plugin Diagnostics');

// Check if user is admin
$isadmin = is_siteadmin();

echo $OUTPUT->header();

if (!$isadmin) {
    echo $OUTPUT->notification('You must be a site administrator to view this page.', 'error');
    echo $OUTPUT->footer();
    die();
}

echo $OUTPUT->heading('Plugin Installation Diagnostics', 2);

// 1. Check plugin version.php
echo html_writer::start_tag('div', ['class' => 'alert alert-info']);
echo html_writer::tag('h3', '1. Plugin Version Information');
$plugin = new stdClass();
require(__DIR__ . '/version.php');
echo html_writer::start_tag('table', ['class' => 'table table-bordered']);
echo html_writer::start_tag('tbody');
echo html_writer::tag('tr',
    html_writer::tag('th', 'Component') .
    html_writer::tag('td', $plugin->component)
);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Version') .
    html_writer::tag('td', $plugin->version)
);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Requires Moodle') .
    html_writer::tag('td', $plugin->requires)
);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Maturity') .
    html_writer::tag('td', $plugin->maturity)
);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Release') .
    html_writer::tag('td', $plugin->release)
);
echo html_writer::end_tag('tbody');
echo html_writer::end_tag('table');
echo html_writer::end_tag('div');

// 2. Check if plugin is recognized by Moodle
echo html_writer::start_tag('div', ['class' => 'alert alert-info']);
echo html_writer::tag('h3', '2. Plugin Recognition Status');
$pluginman = core_plugin_manager::instance();
$plugininfo = $pluginman->get_plugin_info('local_mbz_restore');

if ($plugininfo) {
    echo $OUTPUT->notification('✓ Plugin IS recognized by Moodle', 'success');
    echo html_writer::start_tag('table', ['class' => 'table table-bordered']);
    echo html_writer::start_tag('tbody');
    echo html_writer::tag('tr',
        html_writer::tag('th', 'Display Name') .
        html_writer::tag('td', $plugininfo->displayname)
    );
    echo html_writer::tag('tr',
        html_writer::tag('th', 'Database Version') .
        html_writer::tag('td', $plugininfo->versiondb ?? 'Not set')
    );
    echo html_writer::tag('tr',
        html_writer::tag('th', 'Disk Version') .
        html_writer::tag('td', $plugininfo->versiondisk ?? 'Not set')
    );
    echo html_writer::tag('tr',
        html_writer::tag('th', 'Root Directory') .
        html_writer::tag('td', $plugininfo->rootdir)
    );
    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
} else {
    echo $OUTPUT->notification('✗ Plugin is NOT recognized by Moodle', 'error');
    echo html_writer::tag('p', 'The plugin needs to be installed. Please visit:');
    echo html_writer::link(
        $CFG->wwwroot . '/admin/index.php',
        'Site Administration → Notifications',
        ['class' => 'btn btn-primary']
    );
}
echo html_writer::end_tag('div');

// 3. Check webservice functions
echo html_writer::start_tag('div', ['class' => 'alert alert-info']);
echo html_writer::tag('h3', '3. Webservice Function Registration');
$functions = $DB->get_records('external_functions', ['component' => 'local_mbz_restore']);

if ($functions && count($functions) > 0) {
    echo $OUTPUT->notification('✓ Found ' . count($functions) . ' webservice function(s)', 'success');
    echo html_writer::start_tag('table', ['class' => 'table table-bordered']);
    echo html_writer::start_tag('thead');
    echo html_writer::tag('tr',
        html_writer::tag('th', 'Function Name') .
        html_writer::tag('th', 'Class') .
        html_writer::tag('th', 'Method')
    );
    echo html_writer::end_tag('thead');
    echo html_writer::start_tag('tbody');
    foreach ($functions as $func) {
        echo html_writer::tag('tr',
            html_writer::tag('td', $func->name) .
            html_writer::tag('td', $func->classname) .
            html_writer::tag('td', $func->methodname)
        );
    }
    echo html_writer::end_tag('tbody');
    echo html_writer::end_tag('table');
} else {
    echo $OUTPUT->notification('⚠ No webservice functions registered', 'warning');
    echo html_writer::tag('p', 'This is normal if the plugin has not been installed yet.');
}
echo html_writer::end_tag('div');

// 4. Check file existence
echo html_writer::start_tag('div', ['class' => 'alert alert-info']);
echo html_writer::tag('h3', '4. Required Files Check');
$files_to_check = [
    'version.php' => __DIR__ . '/version.php',
    'db/services.php' => __DIR__ . '/db/services.php',
    'db/access.php' => __DIR__ . '/db/access.php',
    'classes/external/restore_course.php' => __DIR__ . '/classes/external/restore_course.php',
    'lang/en/local_mbz_restore.php' => __DIR__ . '/lang/en/local_mbz_restore.php',
];

echo html_writer::start_tag('table', ['class' => 'table table-bordered']);
echo html_writer::start_tag('tbody');
foreach ($files_to_check as $name => $path) {
    $exists = file_exists($path);
    $status = $exists ? '✓' : '✗';
    $class = $exists ? 'success' : 'danger';
    echo html_writer::tag('tr',
        html_writer::tag('td', $status . ' ' . $name, ['class' => 'text-' . $class]) .
        html_writer::tag('td', $path, ['style' => 'font-family: monospace; font-size: 0.9em;'])
    );
}
echo html_writer::end_tag('tbody');
echo html_writer::end_tag('table');
echo html_writer::end_tag('div');

// 5. Check if webservices are enabled
echo html_writer::start_tag('div', ['class' => 'alert alert-info']);
echo html_writer::tag('h3', '5. Webservice Configuration');
$wsenabled = $CFG->enablewebservices ?? false;
$protocols = [];
if (!empty($CFG->webserviceprotocols)) {
    $protocols = explode(',', $CFG->webserviceprotocols);
}

echo html_writer::start_tag('table', ['class' => 'table table-bordered']);
echo html_writer::start_tag('tbody');
echo html_writer::tag('tr',
    html_writer::tag('th', 'Web Services Enabled') .
    html_writer::tag('td', $wsenabled ? '✓ Yes' : '✗ No', ['class' => $wsenabled ? 'text-success' : 'text-danger'])
);
echo html_writer::tag('tr',
    html_writer::tag('th', 'Enabled Protocols') .
    html_writer::tag('td', !empty($protocols) ? implode(', ', $protocols) : 'None')
);
echo html_writer::end_tag('tbody');
echo html_writer::end_tag('table');

if (!$wsenabled || empty($protocols)) {
    echo $OUTPUT->notification('⚠ Webservices are not fully configured', 'warning');
    echo html_writer::tag('p', 'Please enable webservices:');
    echo html_writer::link(
        $CFG->wwwroot . '/admin/settings.php?section=webservicesoverview',
        'Site Administration → Server → Web services → Overview',
        ['class' => 'btn btn-primary']
    );
}
echo html_writer::end_tag('div');

// 6. Next steps
echo html_writer::start_tag('div', ['class' => 'alert alert-warning']);
echo html_writer::tag('h3', '6. Next Steps');
echo html_writer::start_tag('ol');

if (!$plugininfo) {
    echo html_writer::tag('li', html_writer::link(
        $CFG->wwwroot . '/admin/index.php',
        'Install the plugin via Site Administration → Notifications'
    ));
} else {
    echo html_writer::tag('li', '✓ Plugin is installed');
}

if (!$wsenabled) {
    echo html_writer::tag('li', html_writer::link(
        $CFG->wwwroot . '/admin/settings.php?section=webservicesoverview',
        'Enable Web Services'
    ));
} else {
    echo html_writer::tag('li', '✓ Web Services are enabled');
}

if (empty($functions)) {
    echo html_writer::tag('li', 'After installation, the webservice function should appear automatically');
} else {
    echo html_writer::tag('li', '✓ Webservice functions are registered');
}

echo html_writer::tag('li', html_writer::link(
    $CFG->wwwroot . '/admin/settings.php?section=externalservices',
    'Create an External Service and add the function'
));

echo html_writer::tag('li', html_writer::link(
    $CFG->wwwroot . '/admin/settings.php?section=webservicetokens',
    'Create a Token for a user with restore capabilities'
));

echo html_writer::end_tag('ol');
echo html_writer::end_tag('div');

// 7. Service definition from file
echo html_writer::start_tag('div', ['class' => 'alert alert-info']);
echo html_writer::tag('h3', '7. Service Definition (from db/services.php)');
$functions_def = [];
include(__DIR__ . '/db/services.php');
if (!empty($functions_def)) {
    echo html_writer::tag('pre', print_r($functions_def, true), ['style' => 'background: #f5f5f5; padding: 10px;']);
} else {
    echo html_writer::tag('pre', print_r($functions, true), ['style' => 'background: #f5f5f5; padding: 10px;']);
}
echo html_writer::end_tag('div');

echo $OUTPUT->footer();
