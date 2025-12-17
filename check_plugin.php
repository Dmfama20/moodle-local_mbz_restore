<?php
/**
 * Quick plugin verification script.
 * Access via: http://your-moodle.com/local/mbz_restore/check_plugin.php
 */

require_once('../../config.php');
require_login();
require_capability('moodle/site:config', context_system::instance());

echo "<!DOCTYPE html><html><head><title>Plugin Check</title></head><body>";
echo "<h1>MBZ Restore Plugin Check</h1>";

// Check version.php
$plugin = new stdClass();
require('version.php');
echo "<h2>Plugin Information</h2>";
echo "<ul>";
echo "<li><strong>Component:</strong> " . $plugin->component . "</li>";
echo "<li><strong>Version:</strong> " . $plugin->version . "</li>";
echo "<li><strong>Requires:</strong> " . $plugin->requires . "</li>";
echo "<li><strong>Maturity:</strong> " . $plugin->maturity . "</li>";
echo "<li><strong>Release:</strong> " . $plugin->release . "</li>";
echo "</ul>";

// Check if plugin is installed
$pluginman = core_plugin_manager::instance();
$plugininfo = $pluginman->get_plugin_info('local_mbz_restore');

echo "<h2>Installation Status</h2>";
if ($plugininfo) {
    echo "<p style='color:green;'><strong>✓ Plugin is recognized by Moodle</strong></p>";
    echo "<ul>";
    echo "<li><strong>Display Name:</strong> " . $plugininfo->displayname . "</li>";
    echo "<li><strong>Version:</strong> " . $plugininfo->versiondb . "</li>";
    echo "<li><strong>Root Dir:</strong> " . $plugininfo->rootdir . "</li>";
    echo "</ul>";
} else {
    echo "<p style='color:red;'><strong>✗ Plugin is NOT recognized by Moodle</strong></p>";
    echo "<p>Go to: <a href='{$CFG->wwwroot}/admin/index.php'>Site Administration → Notifications</a> to install it.</p>";
}

// Check webservice function
echo "<h2>Webservice Function Check</h2>";
$functions = $DB->get_records('external_functions', ['component' => 'local_mbz_restore']);
if ($functions) {
    echo "<p style='color:green;'><strong>✓ Webservice functions are registered</strong></p>";
    echo "<ul>";
    foreach ($functions as $func) {
        echo "<li>" . $func->name . " (classname: " . $func->classname . ")</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:orange;'><strong>⚠ No webservice functions registered yet</strong></p>";
    echo "<p>This is normal if the plugin hasn't been installed via notifications page.</p>";
}

// Check class exists
echo "<h2>Class File Check</h2>";
$classfile = __DIR__ . '/classes/external/restore_course.php';
if (file_exists($classfile)) {
    echo "<p style='color:green;'><strong>✓ External class file exists</strong></p>";
    echo "<p>Path: " . $classfile . "</p>";
} else {
    echo "<p style='color:red;'><strong>✗ External class file NOT found</strong></p>";
}

echo "<hr>";
echo "<h2>Next Steps</h2>";
echo "<ol>";
echo "<li>Go to <strong>Site Administration → Notifications</strong> to complete installation</li>";
echo "<li>After installation, enable <strong>Web services</strong> (Site administration → Server → Web services → Overview)</li>";
echo "<li>Create an <strong>External service</strong> and add the function <code>local_mbz_restore_restore_course</code></li>";
echo "<li>Create a <strong>Web service token</strong> for a user with restore capabilities</li>";
echo "</ol>";

echo "</body></html>";
