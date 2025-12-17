# Beispiele für die Verwendung des MBZ Restore Webservice

Dieses Verzeichnis enthält Beispiele für die Verwendung des MBZ Course Restore Webservice.

## Dateien

- `restore_course.py` - Python-Client für die Kurswiederherstellung

## Schnellstart

### 1. Python-Abhängigkeiten installieren

```bash
pip install requests
```

### 2. Konfiguration anpassen

Öffnen Sie `restore_course.py` und passen Sie folgende Werte an:

```python
MOODLE_URL = 'https://your-moodle-instance.com'
WS_TOKEN = 'your-webservice-token-here'
MBZ_FILE_PATH = '/path/to/your/backup.mbz'
CATEGORY_ID = 0  # 0 = Standardkategorie
```

### 3. Skript ausführen

```bash
python restore_course.py
```

## Erweiterte Beispiele

### Beispiel 1: Einfache Wiederherstellung ohne Benutzerdaten

```python
#!/usr/bin/env python3
from restore_course import MoodleMBZRestore

client = MoodleMBZRestore(
    moodle_url='https://moodle.example.com',
    ws_token='abc123def456'
)

result = client.restore_course(
    mbz_file_path='course_backup.mbz',
    category_id=0,
    options=client.get_default_options()
)

print(f"Kurs-ID: {result['courseid']}")
print(f"Kurs-URL: https://moodle.example.com/course/view.php?id={result['courseid']}")
```

### Beispiel 2: Vollständige Wiederherstellung mit allen Daten

```python
#!/usr/bin/env python3
from restore_course import MoodleMBZRestore

client = MoodleMBZRestore(
    moodle_url='https://moodle.example.com',
    ws_token='abc123def456'
)

result = client.restore_course(
    mbz_file_path='full_backup_with_users.mbz',
    category_id=5,  # Spezifische Kategorie
    options=client.get_full_restore_options()
)

print(f"Wiederherstellung abgeschlossen!")
print(f"Kurs: {result['coursename']} ({result['courseshortname']})")
```

### Beispiel 3: Selektive Wiederherstellung

```python
#!/usr/bin/env python3
from restore_course import MoodleMBZRestore

client = MoodleMBZRestore(
    moodle_url='https://moodle.example.com',
    ws_token='abc123def456'
)

# Nur Aktivitäten und Fragensammlung, keine Benutzer
selective_options = {
    'include_users': False,
    'include_role_assignments': False,
    'include_activities': True,
    'include_blocks': True,
    'include_filters': True,
    'include_comments': False,
    'include_badges': False,
    'include_calendarevents': False,
    'include_userscompletion': False,
    'include_logs': False,
    'include_histories': False,
    'include_questionbank': True,  # Fragensammlung einschließen
    'include_groups': False,
    'include_contentbankcontent': False,
    'include_legacyfiles': False,
    'include_permissions': False,
    'enrolment_mode': 2,
    'keep_manual_enrolments': True,
    'keep_groups_and_groupings': False,
}

result = client.restore_course(
    mbz_file_path='course_activities_only.mbz',
    category_id=10,
    options=selective_options
)

print(f"Selektive Wiederherstellung abgeschlossen: {result['coursename']}")
```

### Beispiel 4: Batch-Wiederherstellung mehrerer Kurse

```python
#!/usr/bin/env python3
from restore_course import MoodleMBZRestore
import os
import glob

client = MoodleMBZRestore(
    moodle_url='https://moodle.example.com',
    ws_token='abc123def456'
)

# Alle MBZ-Dateien im Verzeichnis
backup_dir = '/path/to/backups'
mbz_files = glob.glob(os.path.join(backup_dir, '*.mbz'))

results = []
for mbz_file in mbz_files:
    print(f"\nVerarbeite: {mbz_file}")
    try:
        result = client.restore_course(
            mbz_file_path=mbz_file,
            category_id=0,
            options=client.get_default_options()
        )
        results.append({
            'file': mbz_file,
            'success': True,
            'courseid': result['courseid'],
            'coursename': result['coursename']
        })
        print(f"✓ Erfolgreich: {result['coursename']} (ID: {result['courseid']})")
    except Exception as e:
        results.append({
            'file': mbz_file,
            'success': False,
            'error': str(e)
        })
        print(f"✗ Fehler: {str(e)}")

# Zusammenfassung
print("\n" + "="*80)
print("ZUSAMMENFASSUNG")
print("="*80)
successful = sum(1 for r in results if r['success'])
print(f"Erfolgreich: {successful}/{len(results)}")
for r in results:
    status = "✓" if r['success'] else "✗"
    if r['success']:
        print(f"{status} {os.path.basename(r['file'])} → Kurs-ID: {r['courseid']}")
    else:
        print(f"{status} {os.path.basename(r['file'])} → Fehler: {r['error']}")
```

### Beispiel 5: Wiederherstellung mit Fehlerbehandlung und Logging

```python
#!/usr/bin/env python3
from restore_course import MoodleMBZRestore
import logging
from datetime import datetime

# Logging konfigurieren
log_filename = f'restore_{datetime.now().strftime("%Y%m%d_%H%M%S")}.log'
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler(log_filename),
        logging.StreamHandler()
    ]
)

logger = logging.getLogger(__name__)

def restore_with_retry(client, mbz_file_path, category_id, options, max_retries=3):
    """Wiederherstellung mit Retry-Logik."""
    for attempt in range(1, max_retries + 1):
        try:
            logger.info(f"Versuch {attempt}/{max_retries}: Wiederherstelle {mbz_file_path}")
            result = client.restore_course(
                mbz_file_path=mbz_file_path,
                category_id=category_id,
                options=options
            )
            logger.info(f"Erfolgreich: Kurs-ID {result['courseid']}")

            # Warnungen loggen
            if result.get('warnings'):
                for warning in result['warnings']:
                    logger.warning(f"Warnung: {warning}")

            return result

        except Exception as e:
            logger.error(f"Versuch {attempt} fehlgeschlagen: {str(e)}")
            if attempt == max_retries:
                logger.error(f"Alle Versuche fehlgeschlagen für {mbz_file_path}")
                raise
            logger.info("Warte 5 Sekunden vor erneutem Versuch...")
            import time
            time.sleep(5)

# Hauptausführung
if __name__ == '__main__':
    client = MoodleMBZRestore(
        moodle_url='https://moodle.example.com',
        ws_token='abc123def456'
    )

    try:
        result = restore_with_retry(
            client=client,
            mbz_file_path='course_backup.mbz',
            category_id=0,
            options=client.get_default_options(),
            max_retries=3
        )

        logger.info("="*80)
        logger.info("WIEDERHERSTELLUNG ERFOLGREICH")
        logger.info("="*80)
        logger.info(f"Kurs-ID: {result['courseid']}")
        logger.info(f"Kursname: {result['coursename']}")
        logger.info(f"Log-Datei: {log_filename}")

    except Exception as e:
        logger.error("="*80)
        logger.error("WIEDERHERSTELLUNG FEHLGESCHLAGEN")
        logger.error("="*80)
        logger.error(f"Fehler: {str(e)}")
        logger.error(f"Log-Datei: {log_filename}")
        exit(1)
```

### Beispiel 6: Integration mit Datenbankabfrage

```python
#!/usr/bin/env python3
from restore_course import MoodleMBZRestore
import mysql.connector
from datetime import datetime

# Moodle-Client initialisieren
client = MoodleMBZRestore(
    moodle_url='https://moodle.example.com',
    ws_token='abc123def456'
)

# Datenbank-Verbindung
db_config = {
    'host': 'localhost',
    'user': 'moodle_user',
    'password': 'password',
    'database': 'moodle'
}

# Wiederherstellung durchführen
result = client.restore_course(
    mbz_file_path='course_backup.mbz',
    category_id=5,
    options=client.get_default_options()
)

# Zusätzliche Informationen in eigener Tabelle speichern
try:
    conn = mysql.connector.connect(**db_config)
    cursor = conn.cursor()

    # Eigene Tracking-Tabelle (muss vorher erstellt werden)
    query = """
        INSERT INTO course_restore_tracking
        (course_id, original_filename, restore_date, restored_by, category_id)
        VALUES (%s, %s, %s, %s, %s)
    """
    values = (
        result['courseid'],
        'course_backup.mbz',
        datetime.now(),
        'automated_script',
        result['categoryid']
    )

    cursor.execute(query, values)
    conn.commit()

    print(f"Kurs {result['courseid']} erfolgreich wiederhergestellt und in Datenbank protokolliert")

except Exception as e:
    print(f"Datenbank-Fehler: {str(e)}")
finally:
    if conn:
        cursor.close()
        conn.close()
```

## cURL-Beispiele

### Beispiel 1: Einfache Wiederherstellung

```bash
#!/bin/bash

MOODLE_URL="https://moodle.example.com"
WS_TOKEN="your-token-here"
MBZ_FILE="course_backup.mbz"

# MBZ-Datei in Base64 kodieren
BASE64_FILE=$(base64 -w 0 "$MBZ_FILE")

# Webservice aufrufen
curl -X POST "${MOODLE_URL}/webservice/rest/server.php" \
  --data-urlencode "wstoken=${WS_TOKEN}" \
  --data-urlencode "wsfunction=local_mbz_restore_restore_course" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "mbzfile=${BASE64_FILE}" \
  --data-urlencode "filename=${MBZ_FILE}" \
  --data-urlencode "categoryid=0" \
  --data-urlencode "options[include_users]=0" \
  --data-urlencode "options[include_activities]=1" \
  --data-urlencode "options[include_questionbank]=1"
```

### Beispiel 2: Vollständige Wiederherstellung

```bash
#!/bin/bash

MOODLE_URL="https://moodle.example.com"
WS_TOKEN="your-token-here"
MBZ_FILE="full_backup.mbz"
CATEGORY_ID="5"

BASE64_FILE=$(base64 -w 0 "$MBZ_FILE")

curl -X POST "${MOODLE_URL}/webservice/rest/server.php" \
  --data-urlencode "wstoken=${WS_TOKEN}" \
  --data-urlencode "wsfunction=local_mbz_restore_restore_course" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "mbzfile=${BASE64_FILE}" \
  --data-urlencode "filename=${MBZ_FILE}" \
  --data-urlencode "categoryid=${CATEGORY_ID}" \
  --data-urlencode "options[include_users]=1" \
  --data-urlencode "options[include_role_assignments]=1" \
  --data-urlencode "options[include_activities]=1" \
  --data-urlencode "options[include_blocks]=1" \
  --data-urlencode "options[include_groups]=1" \
  --data-urlencode "options[include_badges]=1" \
  --data-urlencode "options[include_calendarevents]=1" \
  --data-urlencode "options[include_questionbank]=1" \
  --data-urlencode "options[enrolment_mode]=2"
```

## Weitere Ressourcen

- Haupt-README: `../README.md`
- Moodle Webservices Dokumentation: https://docs.moodle.org/en/Web_services
- Moodle Backup/Restore API: https://docs.moodle.org/dev/Backup_API
