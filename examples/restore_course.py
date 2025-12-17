#!/usr/bin/env python3
"""
Example Python script to restore a Moodle course from an MBZ file using the web service.

Requirements:
    pip install requests

Usage:
    python restore_course.py

Author: 2025
License: GPL v3
"""

import requests
import base64
import json
import sys
from typing import Dict, Any, Optional


class MoodleMBZRestore:
    """Client for Moodle MBZ course restore web service."""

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

    def restore_course(
        self,
        mbz_file_path: str,
        category_id: int = 0,
        options: Optional[Dict[str, Any]] = None
    ) -> Dict[str, Any]:
        """
        Restore a course from an MBZ backup file.

        Args:
            mbz_file_path: Path to the local MBZ file
            category_id: Target category ID (0 for default)
            options: Dictionary of restore options

        Returns:
            Dictionary with restore results

        Raises:
            Exception: If the restore fails
        """
        # Read and encode the MBZ file
        try:
            with open(mbz_file_path, 'rb') as f:
                mbz_content = f.read()
                mbz_base64 = base64.b64encode(mbz_content).decode('utf-8')
        except FileNotFoundError:
            raise Exception(f"MBZ file not found: {mbz_file_path}")
        except Exception as e:
            raise Exception(f"Error reading MBZ file: {str(e)}")

        # Set default options if not provided
        if options is None:
            options = self.get_default_options()

        # Prepare request parameters
        params = {
            'wstoken': self.ws_token,
            'wsfunction': 'local_mbz_restore_restore_course',
            'moodlewsrestformat': 'json',
            'mbzfile': mbz_base64,
            'filename': mbz_file_path.split('/')[-1],
            'categoryid': category_id,
        }

        # Add options to parameters
        for key, value in options.items():
            params[f'options[{key}]'] = int(value) if isinstance(value, bool) else value

        # Make the request
        print(f"Uploading MBZ file: {mbz_file_path}")
        print(f"File size: {len(mbz_content) / 1024 / 1024:.2f} MB")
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
            raise Exception("Request timeout - the restore may still be processing on the server")
        except requests.exceptions.RequestException as e:
            raise Exception(f"HTTP request failed: {str(e)}")
        except json.JSONDecodeError:
            raise Exception("Invalid JSON response from server")

    @staticmethod
    def get_default_options() -> Dict[str, Any]:
        """
        Get default restore options (no user data).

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
    def get_full_restore_options() -> Dict[str, Any]:
        """
        Get full restore options (with all user data).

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
            'include_legacyfiles': True,
            'include_permissions': True,
            'enrolment_mode': 2,
            'keep_manual_enrolments': True,
            'keep_groups_and_groupings': True,
        }


def main():
    """Example usage of the MoodleMBZRestore client."""

    # ============================================================================
    # CONFIGURATION - Update these values for your Moodle instance
    # ============================================================================
    MOODLE_URL = 'https://your-moodle-instance.com'
    WS_TOKEN = 'your-webservice-token-here'
    MBZ_FILE_PATH = '/path/to/your/backup.mbz'
    CATEGORY_ID = 0  # 0 = default category, or specify a category ID

    # ============================================================================
    # RESTORE OPTIONS - Choose your restore configuration
    # ============================================================================

    # Option 1: Default restore (no user data)
    restore_options = MoodleMBZRestore.get_default_options()

    # Option 2: Full restore with all user data
    # restore_options = MoodleMBZRestore.get_full_restore_options()

    # Option 3: Custom options
    # restore_options = {
    #     'include_users': True,              # Include enrolled users
    #     'include_role_assignments': True,   # Include role assignments
    #     'include_activities': True,         # Include all activities
    #     'include_blocks': True,             # Include blocks
    #     'include_filters': True,            # Include text filters
    #     'include_comments': True,           # Include comments
    #     'include_badges': True,             # Include badges
    #     'include_calendarevents': True,     # Include calendar events
    #     'include_userscompletion': True,    # Include user completion data
    #     'include_logs': False,              # Include activity logs
    #     'include_histories': False,         # Include grade histories
    #     'include_questionbank': True,       # Include question bank
    #     'include_groups': True,             # Include groups
    #     'include_contentbankcontent': True, # Include content bank
    #     'include_legacyfiles': False,       # Include legacy files
    #     'include_permissions': True,        # Include custom permissions
    #     'enrolment_mode': 2,                # 0=never, 1=with users, 2=always
    #     'keep_manual_enrolments': True,     # Keep manual enrolments
    #     'keep_groups_and_groupings': True,  # Keep groups and groupings
    # }

    # ============================================================================
    # EXECUTE RESTORE
    # ============================================================================

    try:
        # Create restore client
        client = MoodleMBZRestore(MOODLE_URL, WS_TOKEN)

        # Execute restore
        result = client.restore_course(
            mbz_file_path=MBZ_FILE_PATH,
            category_id=CATEGORY_ID,
            options=restore_options
        )

        # Print results
        print("\n" + "="*80)
        print("RESTORE COMPLETED SUCCESSFULLY!")
        print("="*80)
        print(f"Course ID:        {result['courseid']}")
        print(f"Course Name:      {result['coursename']}")
        print(f"Course Shortname: {result['courseshortname']}")
        print(f"Category ID:      {result['categoryid']}")
        print(f"Message:          {result['message']}")

        # Print warnings if any
        if result.get('warnings'):
            print("\nWarnings:")
            warnings = result['warnings']
            if isinstance(warnings, list):
                for warning in warnings:
                    print(f"  - {warning}")
            else:
                print(f"  - {warnings}")

        print(f"\nCourse URL: {MOODLE_URL}/course/view.php?id={result['courseid']}")
        print("="*80)

        return 0

    except Exception as e:
        print("\n" + "="*80)
        print("RESTORE FAILED!")
        print("="*80)
        print(f"Error: {str(e)}")
        print("="*80)
        return 1


if __name__ == '__main__':
    sys.exit(main())
