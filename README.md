# MBZ Course Restore Plugin for Moodle

Ein Moodle-Plugin, das einen Webservice für die Wiederherstellung von Kursen aus MBZ-Backup-Dateien bereitstellt. Das Plugin ermöglicht die vollständige Kontrolle über alle Wiederherstellungsoptionen und ist für die Verwendung mit Python-Skripten oder anderen externen Tools konzipiert.

## Features

- **Direkter Upload von MBZ-Dateien** über Webservice (Base64-kodiert)
- **Vollständige Kontrolle über Wiederherstellungsoptionen**:
  - Mit/ohne Benutzerdaten
  - Mit/ohne Rollenzuweisungen
  - Aktivitäten, Blöcke, Filter
  - Kommentare, Badges, Kalenderereignisse
  - Benutzer-Abschlüsse, Logs, Bewertungshistorie
  - Fragensammlung, Gruppen, Content Bank
  - Legacy-Dateien, Berechtigungen
- **Flexible Kategorie-Zuordnung** (Standard oder benutzerdefiniert)
- **Einschreibungsmodi** (nie, nur mit Benutzern, immer)
- **Fehlerbehandlung und Warnungen**
- **Keine UI erforderlich** - reiner Webservice

## Installation

### 1. Plugin installieren

```bash
cd /path/to/moodle
# Plugin ist bereits in local/mbz_restore vorhanden
```

### 2. Moodle-Upgrade durchführen

```bash
# CLI-Methode (empfohlen)
php admin/cli/upgrade.php

# ODER über die Weboberfläche:
# Navigieren Sie zu: Site administration → Notifications
```

### 3. Webservice konfigurieren

#### a) Webservices aktivieren

1. Gehen Sie zu **Site administration → Server → Web services → Overview**
2. Folgen Sie den Schritten:
   - **Enable web services**: Ja
   - **Enable protocols**: REST protocol aktivieren

#### b) Externen Service erstellen

1. **Site administration → Server → Web services → External services**
2. Klicken Sie auf **Add**
3. Konfiguration:
   - **Name**: `MBZ Course Restore Service`
   - **Short name**: `mbz_restore`
   - **Enabled**: Ja
   - **Authorised users only**: Ja (empfohlen)
4. Nach dem Speichern: Klicken Sie auf **Add functions**
5. Fügen Sie die Funktion hinzu: `local_mbz_restore_restore_course`

#### c) Benutzer erstellen und Token generieren

1. **Site administration → Users → Accounts → Add a new user**
2. Erstellen Sie einen Benutzer (z.B. `wsuser`)
3. Weisen Sie dem Benutzer die Rolle **Manager** zu (oder eine benutzerdefinierte Rolle mit den erforderlichen Rechten)

4. **Site administration → Server → Web services → Manage tokens**
5. Klicken Sie auf **Add**
6. Konfiguration:
   - **User**: Wählen Sie den erstellten Benutzer
   - **Service**: `MBZ Course Restore Service`
7. Kopieren Sie das generierte Token

#### d) Berechtigungen prüfen

Der Benutzer benötigt folgende Capabilities:
- `moodle/restore:restorecourse` (System-Kontext)
- `moodle/restore:restoretargetimport` (Kategorie-Kontext für die Zielkategorie)
- `moodle/course:create` (Kategorie-Kontext)

## Verwendung

### Python-Beispiel

Ein vollständiges Python-Beispielskript finden Sie in `examples/restore_course.py`.

#### Voraussetzungen

```bash
pip install requests
```

#### Basis-Verwendung

```python
from restore_course import MoodleMBZRestore

# Initialisierung
client = MoodleMBZRestore(
    moodle_url='https://your-moodle-instance.com',
    ws_token='your-webservice-token-here'
)

# Kurs wiederherstellen (ohne Benutzerdaten)
result = client.restore_course(
    mbz_file_path='/path/to/backup.mbz',
    category_id=0,  # 0 = Standardkategorie
    options=client.get_default_options()
)

print(f"Kurs erstellt: {result['courseid']}")
print(f"Kursname: {result['coursename']}")
```

#### Wiederherstellung mit allen Benutzerdaten

```python
# Vollständige Wiederherstellung mit Benutzerdaten
result = client.restore_course(
    mbz_file_path='/path/to/backup.mbz',
    category_id=5,  # Spezifische Kategorie
    options=client.get_full_restore_options()
)
```

#### Benutzerdefinierte Optionen

```python
custom_options = {
    'include_users': True,              # Benutzer einschließen
    'include_role_assignments': True,   # Rollenzuweisungen
    'include_activities': True,         # Aktivitäten
    'include_blocks': True,             # Blöcke
    'include_filters': True,            # Textfilter
    'include_comments': True,           # Kommentare
    'include_badges': True,             # Badges
    'include_calendarevents': True,     # Kalenderereignisse
    'include_userscompletion': True,    # Abschlussdaten
    'include_logs': False,              # Aktivitätslogs
    'include_histories': False,         # Bewertungshistorie
    'include_questionbank': True,       # Fragensammlung
    'include_groups': True,             # Gruppen
    'include_contentbankcontent': True, # Content Bank
    'include_legacyfiles': False,       # Legacy-Dateien
    'include_permissions': True,        # Berechtigungen
    'enrolment_mode': 2,                # 0=nie, 1=mit Benutzern, 2=immer
    'keep_manual_enrolments': True,     # Manuelle Einschreibungen behalten
    'keep_groups_and_groupings': True,  # Gruppen behalten
}

result = client.restore_course(
    mbz_file_path='/path/to/backup.mbz',
    category_id=5,
    options=custom_options
)
```

### Direkte REST-API-Verwendung

Sie können den Webservice auch direkt mit curl aufrufen:

```bash
# MBZ-Datei in Base64 kodieren
BASE64_FILE=$(base64 -w 0 backup.mbz)

# REST-Aufruf
curl -X POST "https://your-moodle.com/webservice/rest/server.php" \
  --data-urlencode "wstoken=YOUR_TOKEN" \
  --data-urlencode "wsfunction=local_mbz_restore_restore_course" \
  --data-urlencode "moodlewsrestformat=json" \
  --data-urlencode "mbzfile=$BASE64_FILE" \
  --data-urlencode "filename=backup.mbz" \
  --data-urlencode "categoryid=0" \
  --data-urlencode "options[include_users]=0" \
  --data-urlencode "options[include_activities]=1"
```

## API-Parameter

### Hauptparameter

| Parameter | Typ | Erforderlich | Beschreibung |
|-----------|-----|--------------|--------------|
| `mbzfile` | string | Ja | Base64-kodierter Inhalt der MBZ-Datei |
| `filename` | string | Nein | Original-Dateiname (Standard: 'course_backup.mbz') |
| `categoryid` | int | Nein | Ziel-Kategorie-ID (0 = Standardkategorie) |
| `options` | array | Nein | Wiederherstellungsoptionen (siehe unten) |

### Wiederherstellungsoptionen (options)

| Option | Typ | Standard | Beschreibung |
|--------|-----|----------|--------------|
| `include_users` | bool | false | Benutzerdaten einschließen |
| `include_role_assignments` | bool | false | Rollenzuweisungen einschließen |
| `include_activities` | bool | true | Aktivitäten einschließen |
| `include_blocks` | bool | true | Blöcke einschließen |
| `include_filters` | bool | true | Textfilter einschließen |
| `include_comments` | bool | true | Kommentare einschließen |
| `include_badges` | bool | false | Badges einschließen |
| `include_calendarevents` | bool | false | Kalenderereignisse einschließen |
| `include_userscompletion` | bool | false | Abschlussdaten einschließen |
| `include_logs` | bool | false | Aktivitätslogs einschließen |
| `include_histories` | bool | false | Bewertungshistorie einschließen |
| `include_questionbank` | bool | true | Fragensammlung einschließen |
| `include_groups` | bool | false | Gruppen einschließen |
| `include_contentbankcontent` | bool | false | Content Bank einschließen |
| `include_legacyfiles` | bool | false | Legacy-Dateien einschließen |
| `include_permissions` | bool | false | Berechtigungen einschließen |
| `enrolment_mode` | int | 2 | Einschreibungsmodus: 0=nie, 1=mit Benutzern, 2=immer |
| `keep_manual_enrolments` | bool | true | Manuelle Einschreibungen behalten |
| `keep_groups_and_groupings` | bool | true | Gruppen und Gruppierungen behalten |

### Rückgabewerte

```json
{
    "success": true,
    "courseid": 123,
    "coursename": "Mein wiederhergestellter Kurs",
    "courseshortname": "restored_kurs_123",
    "categoryid": 5,
    "warnings": ["Warnung 1", "Warnung 2"],
    "message": "Course restored successfully"
}
```

## Fehlerbehandlung

Das Plugin gibt detaillierte Fehlermeldungen zurück:

```json
{
    "exception": "moodle_exception",
    "errorcode": "restorefailed",
    "message": "Course restore failed: Detailed error message"
}
```

Häufige Fehler:

- **invalidbase64**: Ungültige Base64-Kodierung
- **cannotsavembzfile**: MBZ-Datei kann nicht gespeichert werden
- **cannotextractmbz**: MBZ-Datei kann nicht extrahiert werden
- **precheckfailed**: Vor-Prüfung fehlgeschlagen
- **invalidcategoryid**: Ungültige Kategorie-ID

## Sicherheitshinweise

1. **Token-Sicherheit**: Bewahren Sie Webservice-Tokens sicher auf
2. **Berechtigungen**: Vergeben Sie nur die minimal erforderlichen Rechte
3. **Authorised users only**: Aktivieren Sie diese Option für den Service
4. **HTTPS**: Verwenden Sie immer HTTPS für Webservice-Aufrufe
5. **Dateigrößenbeschränkungen**: Beachten Sie PHP-Upload-Limits (upload_max_filesize, post_max_size)
6. **Timeout-Einstellungen**: Große Backups benötigen längere Timeouts

## PHP-Konfiguration

Für große MBZ-Dateien passen Sie die PHP-Einstellungen an:

```ini
; php.ini
upload_max_filesize = 500M
post_max_size = 500M
memory_limit = 512M
max_execution_time = 600
max_input_time = 600
```

## Debugging

### Aktivieren des Debugging-Modus

1. **Site administration → Development → Debugging**
2. Setzen Sie **Debug messages** auf **DEVELOPER**
3. Aktivieren Sie **Display debug messages**

### Log-Dateien prüfen

```bash
# Moodle-Logs
tail -f /var/www/moodledata/error_log

# PHP-Logs
tail -f /var/log/php/error.log

# Webserver-Logs
tail -f /var/log/apache2/error.log  # oder nginx
```

### Webservice-Debugging

Fügen Sie `&moodlewssettingfilter=debugstringparam` zur URL hinzu, um detaillierte Parameter zu sehen:

```
https://your-moodle.com/webservice/rest/server.php?moodlewssettingfilter=debugstringparam
```

## Lizenz

GPL v3 oder höher

## Support

Bei Problemen oder Fragen:
1. Prüfen Sie die Moodle-Logs
2. Aktivieren Sie den Debugging-Modus
3. Überprüfen Sie die Berechtigungen
4. Testen Sie mit einer kleinen MBZ-Datei zuerst

## Credits

Basierend auf der Analyse des Plugins `blocks/my_external_backup_restore_courses` und der Moodle Backup/Restore API.
