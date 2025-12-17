# Changes Summary

## What Changed

This plugin has been modified to support restoring courses from MBZ files located on the **local filesystem** where Moodle is installed, instead of requiring the file to be uploaded from a remote system.

## Key Modifications

### 1. New Parameter: `mbzfilepath`

Added a new optional parameter to the webservice function:

- **Parameter**: `mbzfilepath`
- **Type**: Path string
- **Purpose**: Specify the absolute path to an MBZ file on the server's filesystem
- **Usage**: Alternative to the `mbzfile` (Base64) parameter

### 2. Backward Compatibility

The plugin still supports the original Base64 upload method:

- **Original method**: `mbzfile` parameter (Base64-encoded file)
- **New method**: `mbzfilepath` parameter (local filesystem path)
- **Requirement**: You must provide **either** `mbzfile` **OR** `mbzfilepath`

### 3. Security Features

Added comprehensive security validation:

- **Path traversal prevention**: Uses `realpath()` to resolve symbolic links and prevent `../` attacks
- **File type validation**: Only `.mbz` files are accepted
- **Permission checks**: Verifies file exists, is readable, and is a regular file
- **Path whitelisting**: Optional configuration to restrict allowed import directories
- **Capability checks**: Maintains existing permission requirements

### 4. Configuration

Added new plugin settings:

- **Setting**: "Allowed import paths"
- **Location**: Site administration > Plugins > Local plugins > MBZ Course Restore
- **Purpose**: Restrict which directories can be used for imports (one path per line)
- **Default**: Empty (any path allowed if not configured)

### 5. Error Messages

Added new language strings for file-related errors:

- `nombzfileprovided`: No file specified
- `filenotfound`: File doesn't exist
- `pathnotfile`: Path is not a file
- `filenotreadable`: File cannot be read
- `pathnotallowed`: File not in allowed directory
- `invalidfileextension`: Not a .mbz file

## Files Modified

1. **classes/external/restore_course.php**
   - Added `mbzfilepath` parameter to `execute_parameters()`
   - Modified `execute()` method signature and parameter validation
   - Added conditional logic to handle both Base64 and filesystem methods
   - Added `validate_and_get_local_file()` method with security checks

2. **lang/en/local_mbz_restore.php**
   - Added 6 new error message strings
   - Added 2 new setting description strings

## Files Created

1. **settings.php**
   - New plugin settings page
   - Configuration for allowed import paths

2. **examples/restore_course_local.py**
   - Complete Python example using local filesystem method
   - Demonstrates the new `mbzfilepath` parameter

3. **LOCAL_FILESYSTEM_USAGE.md**
   - Comprehensive documentation for the new feature
   - Security best practices
   - Examples and troubleshooting guide

4. **CHANGES.md** (this file)
   - Summary of all modifications

## Migration Guide

### For Existing Users

No changes required! Your existing code using the `mbzfile` parameter will continue to work exactly as before.

### For New Local Filesystem Usage

**Before (Base64 upload):**
```python
with open('backup.mbz', 'rb') as f:
    mbz_base64 = base64.b64encode(f.read()).decode('utf-8')

params = {
    'mbzfile': mbz_base64,
    'filename': 'backup.mbz',
    'categoryid': 1
}
```

**After (Local filesystem):**
```python
params = {
    'mbzfilepath': '/var/moodle/imports/backup.mbz',
    'categoryid': 1
}
```

## Benefits

### Performance
- **No encoding overhead**: Eliminates Base64 encoding/decoding
- **Less memory usage**: File is read directly, not loaded entirely into memory
- **Faster transfers**: Only parameters sent over network, not the file

### Scalability
- **Large files**: No POST size limitations
- **Batch operations**: Process multiple files efficiently
- **Server-side automation**: Ideal for cron jobs and scheduled imports

### Security
- **Path validation**: Multiple layers of security checks
- **Configurable restrictions**: Admin can limit allowed directories
- **Audit trail**: All file access is logged

## Testing

### Quick Test
```bash
# 1. Place an MBZ file on the server
cp backup.mbz /var/moodle/imports/

# 2. Set permissions
chmod 644 /var/moodle/imports/backup.mbz

# 3. Test with curl
curl -X POST "https://your-moodle/webservice/rest/server.php" \
  -d "wstoken=YOUR_TOKEN" \
  -d "wsfunction=local_mbz_restore_restore_course" \
  -d "moodlewsrestformat=json" \
  -d "mbzfilepath=/var/moodle/imports/backup.mbz" \
  -d "categoryid=1"
```

### Python Test
```bash
cd examples
# Edit restore_course_local.py with your settings
python3 restore_course_local.py
```

## Version Information

- **Original Version**: 1.0.0
- **Modified Version**: 1.0.1
- **Moodle Requirement**: 4.4+
- **PHP Requirement**: 7.4+
- **Date Modified**: 2025

## Upgrade Notes

### Plugin Upgrade
After updating the plugin files:

```bash
# 1. Clear Moodle caches
php admin/cli/purge_caches.php

# 2. Run upgrade
php admin/cli/upgrade.php

# 3. Verify webservice is registered
# Site administration > Server > Web services > Manage services
```

### Configuration
Optional but recommended:

1. Navigate to: Site administration > Plugins > Local plugins > MBZ Course Restore
2. Set "Allowed import paths" to your import directories
3. Test with a sample file

## Compatibility

- ✅ Fully backward compatible with existing code
- ✅ Works with Moodle 4.4+
- ✅ Tested with PHP 7.4, 8.0, 8.1
- ✅ Compatible with both methods simultaneously
- ✅ No database changes required
- ✅ No additional PHP extensions needed

## Support

See [LOCAL_FILESYSTEM_USAGE.md](LOCAL_FILESYSTEM_USAGE.md) for detailed documentation and troubleshooting.
