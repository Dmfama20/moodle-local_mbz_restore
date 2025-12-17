#!/usr/bin/env python3
"""
Example Python script to restore a Moodle course from a local MBZ file on the server.

This example demonstrates using the mbzfilepath parameter instead of uploading
the file via base64 encoding. The MBZ file must be located on the same server
where Moodle is installed.

Requirements:
    pip install requests

Usage:
    python restore_course_local.py

Author: 2025
License: GPL v3
"""

import requests
import json
import sys
from typing import Dict, Any, Optional


class MoodleMBZRestoreLocal:
    """Client for Moodle MBZ course restore web service using local files."""

    def __init__(self, moodle_url: str, ws_token: str):
        """
        Initialize the Moodle restore client.

        Args:
            moodle_url: Base URL of your Moodle instance (e.g., 'https://moodle.example.com')
            ws_token: Web service token for authentication
        """
        self.moodle_url = moodle_url.rstrip('/')
        self.ws_token = ws_token
        self.ws_endpoint = f"{self.moodle_url}/webservice/rest/server.php"

    def restore_course_from_local_path(
        self,
        mbz_file_path: str,
        category_id: int = 0,
        options: Optional[Dict[str, Any]] = None
    ) -> Dict[str, Any]:
        """
        Restore a course from a local MBZ file on the server.

        Args:
            mbz_file_path: Absolute path to the MBZ file on the server filesystem
            category_id: Target category ID (0 for default)
            options: Dictionary of restore options

        Returns:
            Dictionary with restore results

        Raises:
            Exception: If the restore fails
        """
        # Set default options if not provided
        if options is None:
            options = self.get_default_options()

        # Prepare request parameters
        params = {
            'wstoken': self.ws_token,
            'wsfunction': 'local_mbz_restore_restore_course',
            'moodlewsrestformat': 'json',
            'mbzfilepath': mbz_file_path,  # Use local path instead of base64
            'categoryid': category_id,
        }

        # Add options to parameters
        for key, value in options.items():
            params[f'options[{key}]'] = int(value) if isinstance(value, bool) else value

        # Make the request
        print(f"Restoring from local file: {mbz_file_path}")
        print("Starting restore process...")

        try:
            response = requests.post(self.ws_endpoint, data=params, timeout=600)
            response.raise_for_status()
            result = response.json()

            # Check for errors
            if 'exception' in result:
                raise Exception(f"Moodle error: {result.get('message', 'Unknown error')}")

            return result

        except requests.exceptions.Timeout:
            raise Exception("Request timed out after 10 minutes")
        except requests.exceptions.RequestException as e:
            raise Exception(f"HTTP request failed: {str(e)}")
        except json.JSONDecodeError:
            raise Exception(f"Invalid JSON response: {response.text}")

    @staticmethod
    def get_default_options() -> Dict[str, bool]:
        """
        Get default restore options (structure only, no user data).

        Returns:
            Dictionary with default options
        """
        return {
            'include_users': False,
            'include_role_assignments': False,
            'include_activities': True,
            'include_blocks': True,
            'include_filters': True,
            'include_comments': True,
            'include_badges': False,
            'include_calendarevents': False,
            'include_userscompletion': False,
            'include_logs': False,
            'include_histories': False,
            'include_questionbank': True,
            'include_groups': False,
            'include_contentbankcontent': False,
            'include_legacyfiles': False,
            'include_permissions': False,
            'enrolment_mode': 2,  # 0=never, 1=with users, 2=always
            'keep_manual_enrolments': True,
            'keep_groups_and_groupings': True,
        }

    @staticmethod
    def get_full_restore_options() -> Dict[str, bool]:
        """
        Get full restore options (including all user data).

        Returns:
            Dictionary with full restore options
        """
        return {
            'include_users': True,
            'include_role_assignments': True,
            'include_activities': True,
            'include_blocks': True,
            'include_filters': True,
            'include_comments': True,
            'include_badges': True,
            'include_calendarevents': True,
            'include_userscompletion': True,
            'include_logs': True,
            'include_histories': True,
            'include_questionbank': True,
            'include_groups': True,
            'include_contentbankcontent': True,
            'include_legacyfiles': False,
            'include_permissions': True,
            'enrolment_mode': 2,
            'keep_manual_enrolments': True,
            'keep_groups_and_groupings': True,
        }


def main():
    """Main function demonstrating the restore process."""

    # Configuration
    MOODLE_URL = 'https://your-moodle-site.com'
    WS_TOKEN = 'your_webservice_token_here'
    MBZ_FILE_PATH = '/var/moodle/imports/course_backup.mbz'  # Absolute path on server
    CATEGORY_ID = 1  # Target category ID (0 for default)

    # Create restore client
    client = MoodleMBZRestoreLocal(MOODLE_URL, WS_TOKEN)

    try:
        # Example 1: Restore with default options (structure only)
        print("=" * 70)
        print("Example 1: Restoring course structure only (no user data)")
        print("=" * 70)

        result = client.restore_course_from_local_path(
            mbz_file_path=MBZ_FILE_PATH,
            category_id=CATEGORY_ID,
            options=client.get_default_options()
        )

        print("\n✓ Restore completed successfully!")
        print(f"  Course ID: {result['courseid']}")
        print(f"  Course Name: {result['coursename']}")
        print(f"  Course Short Name: {result['courseshortname']}")
        print(f"  Category ID: {result['categoryid']}")

        if result.get('warnings'):
            print(f"\n⚠ Warnings:")
            for warning in result['warnings']:
                print(f"  - {warning}")

        # Example 2: Restore with full options (including user data)
        # Uncomment to test:
        # print("\n" + "=" * 70)
        # print("Example 2: Full restore (including user data)")
        # print("=" * 70)
        #
        # result = client.restore_course_from_local_path(
        #     mbz_file_path=MBZ_FILE_PATH,
        #     category_id=CATEGORY_ID,
        #     options=client.get_full_restore_options()
        # )
        # print("\n✓ Full restore completed!")
        # print(f"  Course ID: {result['courseid']}")

    except Exception as e:
        print(f"\n✗ Error: {str(e)}", file=sys.stderr)
        sys.exit(1)


if __name__ == '__main__':
    main()
