# Local Filesystem Restore Guide

This document explains how to use the MBZ Course Restore plugin with local filesystem files instead of uploading files via Base64 encoding.

## Overview

The plugin now supports two methods for providing MBZ files:

1. **Base64 Upload** (original method): Upload the MBZ file content as a Base64-encoded string
2. **Local Filesystem** (new method): Provide a path to an MBZ file on the server filesystem

## When to Use Local Filesystem Method

Use the local filesystem method when:

- MBZ files are already on the server where Moodle is installed
- You want to avoid the overhead of Base64 encoding/decoding large files
- You're performing bulk imports from a shared storage location
- Network bandwidth is limited
- Files are very large (>100MB)

## Configuration

### 1. Enable Webservices

The plugin requires Moodle webservices to be enabled. See the main README.md for webservice setup instructions.

### 2. Configure Allowed Import Paths (Optional but Recommended)

For security reasons, you can restrict which directories can be used for imports:

1. Navigate to: **Site administration > Plugins > Local plugins > MBZ Course Restore**
2. Set **Allowed import paths** to a list of allowed directories (one per line)

Example:
```
/var/moodle/imports
/mnt/backups
/data/course-backups
```

**Security Notes:**
- If this setting is empty, any path can be used (less secure)
- Paths must be absolute
- The webservice user must have read permissions on the files
- Files must have .mbz extension
- The plugin automatically prevents directory traversal attacks

### 3. File Permissions

Ensure the web server user (e.g., `www-data`, `apache`) has read access to the MBZ files:

```bash
# Example: Set permissions
chmod 644 /var/moodle/imports/*.mbz
chown www-data:www-data /var/moodle/imports/*.mbz

# Or make the directory readable
chmod 755 /var/moodle/imports
```

## Using the Local Filesystem Method

### Python Example

See `examples/restore_course_local.py` for a complete example. Basic usage:

```python
from restore_course_local import MoodleMBZRestoreLocal

# Initialize client
client = MoodleMBZRestoreLocal(
    moodle_url='https://your-moodle-site.com',
    ws_token='your_webservice_token_here'
)

# Restore from local file
result = client.restore_course_from_local_path(
    mbz_file_path='/var/moodle/imports/course_backup.mbz',
    category_id=1,
    options=client.get_default_options()
)

print(f"Course restored: {result['coursename']} (ID: {result['courseid']})")
```

### cURL Example

```bash
curl -X POST "https://your-moodle-site.com/webservice/rest/server.php" \
  -d "wstoken=YOUR_TOKEN" \
  -d "wsfunction=local_mbz_restore_restore_course" \
  -d "moodlewsrestformat=json" \
  -d "mbzfilepath=/var/moodle/imports/course_backup.mbz" \
  -d "categoryid=1" \
  -d "options[include_users]=0" \
  -d "options[include_activities]=1"
```

### PHP Example

```php
<?php
require_once('config.php');

$serverurl = $CFG->wwwroot . '/webservice/rest/server.php';
$token = 'your_webservice_token_here';

$params = array(
    'wstoken' => $token,
    'wsfunction' => 'local_mbz_restore_restore_course',
    'moodlewsrestformat' => 'json',
    'mbzfilepath' => '/var/moodle/imports/course_backup.mbz',
    'categoryid' => 1,
    'options' => array(
        'include_users' => false,
        'include_activities' => true,
    )
);

// Make the request
$ch = curl_init($serverurl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($params));
$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
print_r($result);
```

## API Parameters

### Required Parameters

- **wstoken**: Your webservice token
- **wsfunction**: Must be `local_mbz_restore_restore_course`
- **moodlewsrestformat**: Response format (usually `json`)

### File Source Parameters (choose one)

- **mbzfile**: Base64-encoded MBZ file content (original method)
- **mbzfilepath**: Absolute path to MBZ file on server (new method)

**Note**: You must provide either `mbzfile` OR `mbzfilepath`, not both.

### Optional Parameters

- **filename**: Original filename (default: `course_backup.mbz`)
- **categoryid**: Target category ID (0 for default)
- **options[...]**: Restore options (see Restore Options section)

## Restore Options

All options are boolean (0/1) except `enrolment_mode`:

| Option | Description | Default |
|--------|-------------|---------|
| `include_users` | Include user data | `false` |
| `include_role_assignments` | Include role assignments | `false` |
| `include_activities` | Include activities | `true` |
| `include_blocks` | Include blocks | `true` |
| `include_filters` | Include filters | `true` |
| `include_comments` | Include comments | `true` |
| `include_badges` | Include badges | `false` |
| `include_calendarevents` | Include calendar events | `false` |
| `include_userscompletion` | Include user completion | `false` |
| `include_logs` | Include logs | `false` |
| `include_histories` | Include grade histories | `false` |
| `include_questionbank` | Include question bank | `true` |
| `include_groups` | Include groups | `false` |
| `include_contentbankcontent` | Include content bank | `false` |
| `include_legacyfiles` | Include legacy files | `false` |
| `include_permissions` | Include permissions | `false` |
| `enrolment_mode` | 0=never, 1=with users, 2=always | `2` |
| `keep_manual_enrolments` | Keep manual enrolments | `true` |
| `keep_groups_and_groupings` | Keep groups and groupings | `true` |

## Error Messages

### Common Errors

**File not found**
```
Error: File not found: /var/moodle/imports/course_backup.mbz
```
- Solution: Check the file path is correct and the file exists

**File is not readable**
```
Error: File is not readable: /var/moodle/imports/course_backup.mbz
```
- Solution: Check file permissions (should be readable by web server user)

**Path is not a file**
```
Error: Path is not a file: /var/moodle/imports
```
- Solution: Provide the full path to the .mbz file, not just the directory

**File path is not in an allowed import directory**
```
Error: File path is not in an allowed import directory: /tmp/backup.mbz
```
- Solution: Move the file to an allowed directory or update the allowed paths setting

**Invalid file extension**
```
Error: Invalid file extension. Only .mbz files are allowed: /var/moodle/imports/backup.zip
```
- Solution: Ensure the file has .mbz extension

**No MBZ file provided**
```
Error: No MBZ file provided. Either mbzfile (base64) or mbzfilepath (local path) must be specified.
```
- Solution: Provide either `mbzfile` or `mbzfilepath` parameter

## Security Considerations

### Path Validation

The plugin implements several security measures:

1. **Real Path Resolution**: Uses `realpath()` to prevent directory traversal attacks (e.g., `../../etc/passwd`)
2. **File Type Validation**: Only accepts files with `.mbz` extension
3. **Path Whitelisting**: Optionally restricts imports to specific directories
4. **Permission Checks**: Verifies file is readable before attempting restore
5. **Capability Checks**: Requires `moodle/restore:restorecourse` capability

### Best Practices

1. **Always configure allowed import paths** in production environments
2. **Use dedicated import directories** with restricted permissions
3. **Regularly audit restore logs** for unauthorized access attempts
4. **Use HTTPS** for webservice communication
5. **Rotate webservice tokens** regularly
6. **Limit webservice user permissions** to only what's necessary

## Troubleshooting

### Debug Mode

Enable Moodle debugging to see detailed error messages:

1. Navigate to: **Site administration > Development > Debugging**
2. Set **Debug messages** to **DEVELOPER**
3. Check error logs at: **Site administration > Reports > Logs**

### Test the Setup

Use the provided test script:

```bash
cd /var/docker/hsbo-moodle/moodle/local/mbz_restore/examples
python3 restore_course_local.py
```

### Common Issues

**Timeout errors**
- Increase PHP `max_execution_time` and `memory_limit`
- Increase webservice timeout in the client code

**Permission denied**
- Check file ownership: `ls -l /var/moodle/imports/`
- Check directory permissions: `ls -ld /var/moodle/imports/`
- Verify web server user: `ps aux | grep apache` or `ps aux | grep nginx`

**Webservice not found**
- Run: `php admin/cli/purge_caches.php`
- Check webservice is enabled in Moodle

## Comparison: Base64 vs Local Filesystem

| Aspect | Base64 Upload | Local Filesystem |
|--------|---------------|------------------|
| Network transfer | Full file uploaded | Only parameters |
| Memory usage | High (file in memory) | Low (file streamed) |
| Speed | Slower (encoding overhead) | Faster (direct read) |
| File size limit | Limited by POST size | Only disk space limit |
| Use case | Remote clients | Server-side automation |
| Security | Network-based | Filesystem-based |

## Examples

### Batch Import Script

```bash
#!/bin/bash
# Batch restore multiple courses from local directory

MOODLE_URL="https://your-moodle-site.com"
TOKEN="your_token_here"
IMPORT_DIR="/var/moodle/imports"
CATEGORY_ID=1

for mbzfile in "$IMPORT_DIR"/*.mbz; do
    echo "Restoring: $mbzfile"
    curl -X POST "$MOODLE_URL/webservice/rest/server.php" \
        -d "wstoken=$TOKEN" \
        -d "wsfunction=local_mbz_restore_restore_course" \
        -d "moodlewsrestformat=json" \
        -d "mbzfilepath=$mbzfile" \
        -d "categoryid=$CATEGORY_ID"
    echo ""
done
```

### Cron Job for Automated Imports

```cron
# Restore courses every night at 2 AM
0 2 * * * /usr/bin/python3 /var/scripts/restore_courses.py >> /var/log/moodle-restore.log 2>&1
```

## Support

For issues or questions:

1. Check the main [README.md](README.md)
2. Review Moodle logs
3. Enable debug mode
4. Check file permissions and paths
5. Verify webservice configuration

## Changelog

### Version 1.0.1 (2025)
- Added support for local filesystem paths via `mbzfilepath` parameter
- Added security validation for file paths
- Added configurable allowed import paths setting
- Added new error messages for file access issues
- Created example script for local filesystem usage
