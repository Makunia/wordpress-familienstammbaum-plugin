# Familienstammbaum – WordPress-Plugin

> Das offizielle, kostenlose Original dieses Plugins gibt es nur hier: https://github.com/Makunia/wordpress-familienstammbaum-plugin

Interaktiver Familienstammbaum für WordPress: Ahnentafel mit Porträts, Nachkommenansicht,
Personenverwaltung direkt im Baum, Fotos aus der Mediathek, Datenschutz für lebende Personen
und GEDCOM-Import/-Export.

![Stammbaum im Admin-Bereich](docs/admin-tree.png)

## Funktionen

- **Vorfahrenansicht:** Hauptperson links, Eltern, Großeltern usw. nach rechts (2–7 Generationen), Kinder der Hauptperson links daneben. Pfeil › am Rand zeigt weitere Vorfahren.
- **Nachkommenansicht** mit Ehepartnern, gruppiert nach Partnerschaft.
- **Bearbeiten im Baum:** Vater, Mutter, Ehepartner oder Kind als neue Person anlegen oder eine vorhandene Person auswählen; Verbindungen lösen; Personen bearbeiten und löschen. Schutz vor Kreisen im Stammbaum.
- **Detailbereich** mit Lebensdaten, Eltern, Ehepartnern, Kindern, Geschwistern und Notizen.
- **Archiv je Person:** Fotos und Dokumente (z. B. Geburts-, Heirats- oder Sterbeurkunden, Taufeinträge, Briefe, Grabsteine) als Bild oder PDF hochladen, mit Art, Titel, Datum und Beschreibung/Quelle. Besucher sehen sie im Detailbereich als Galerie und blättern in einer Großansicht (auch mit Pfeiltasten und Wischen). Bearbeiter können Einträge bearbeiten, sortieren, entfernen und ein Foto als Profilbild übernehmen. Karten im Baum zeigen die Anzahl der Archiv-Einträge.
- **Suche**, Zoom (auch Strg + Mausrad), Verschieben mit der Maus, „Zurück“.
- **Freie Datumsangaben:** „12.03.1850“, „03.1850“, „um 1850“, „vor 1900“, „nach 1900“, „zwischen 1850 und 1860“.
- **GEDCOM 5.5.1** Import und Export (Ahnenblatt, Gramps, MyHeritage, Ancestry, FamilySearch …).
- **Datenschutz:** Als „lebend“ markierte Personen werden anonymisiert, wahlweise trotzdem mit Name und/oder Geburtsdatum. Vollständig sehen sie nur Benutzer, die den Stammbaum bearbeiten dürfen, und die Benutzerrollen, die Sie in den Einstellungen freigeben. Bei offener Registrierung warnt die Einstellungsseite, falls neue Benutzer betroffen wären. Der Stammbaum kann auch ganz auf angemeldete Benutzer beschränkt werden.
- **Berechtigungen:** Bearbeiten nur mit der Fähigkeit `fst_edit_tree` (bei Aktivierung an Administratoren und Redakteure vergeben).

## Installation

1. Auf GitHub **Code → Download ZIP** wählen.
2. Im WordPress-Admin: **Plugins → Installieren → Plugin hochladen**, die ZIP-Datei wählen, installieren und aktivieren.
3. Im Menü **Stammbaum** die erste Person anlegen oder unter **Stammbaum → Import / Export** eine GEDCOM-Datei importieren.
4. Eine Seite anlegen und den Shortcode einfügen: `[familienstammbaum]`

Für ein Update dieselben Schritte wiederholen und „Vorhandene durch hochgeladene ersetzen“ bestätigen. Die Stammbaum-Daten bleiben erhalten.

## Shortcode

```
[familienstammbaum person="12" generationen="5" ansicht="nachkommen" hoehe="800px" bearbeiten="nein"]
```

| Parameter | Bedeutung |
|---|---|
| `person` | ID der Startperson (steht auf jeder Personenkarte) |
| `generationen` | 2 bis 7 |
| `ansicht` | `vorfahren` (Standard) oder `nachkommen` |
| `hoehe` | Höhe des Bereichs, z. B. `800px` oder `80vh` |
| `bearbeiten="nein"` | Bearbeitung auf dieser Seite immer ausschalten |

## Screenshots

| Person hinzufügen | Nachkommen |
|---|---|
| ![Formular](docs/form.png) | ![Nachkommen](docs/desc.png) |

| Archiv im Detailbereich | Großansicht eines Dokuments |
|---|---|
| ![Archiv](docs/archive-panel.png) | ![Galerie](docs/archive-lightbox.png) |

| Besucheransicht (lebende Person) | Einstellungen |
|---|---|
| ![Besucher](docs/visitor-living.png) | ![Einstellungen](docs/settings.png) |

Die Screenshots zeigen erfundene Testdaten.

## Technik

- PHP ≥ 7.4, WordPress ≥ 5.8, keine externen Abhängigkeiten.
- Eigene Tabellen `wp_fst_persons`, `wp_fst_families`, `wp_fst_children` (an GEDCOM angelehnt) und `wp_fst_media` (Archiv; die Dateien selbst liegen in der WordPress-Mediathek).
- REST-API unter `/wp-json/fst/v1/` für die Oberfläche; schreibende Aufrufe nur mit `fst_edit_tree` und WordPress-Nonce.
- Beim Löschen des Plugins bleiben die Daten erhalten, außer dies wurde in den Einstellungen aktiviert.
- Hinweis Datenschutz: Dateien der Mediathek sind über ihre Adresse grundsätzlich öffentlich abrufbar. Das Archiv lebender Personen wird anonymisierten Besuchern nicht angezeigt; heikle Dokumente lebender Personen sollten trotzdem nicht hochgeladen werden.

## Unterstützen

Das Plugin ist kostenlos. Wenn es Ihnen bei der Familienforschung hilft, freue ich mich über einen Kaffee:

[![Unterstützen auf Ko-fi](https://img.shields.io/badge/Ko--fi-Unterst%C3%BCtzen-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/makunfox)

## Lizenz

Copyright © 2026 Makunia

Freie Software unter der GNU General Public License, Version 2 oder (nach Ihrer Wahl) jeder späteren Version – siehe [LICENSE](LICENSE). Bei Weitergabe, auch in veränderter Form, müssen dieser Urheberhinweis und die Lizenz erhalten bleiben.
