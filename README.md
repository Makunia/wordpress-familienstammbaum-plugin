# Sippora – Genealogy Tree for WordPress

**English** · [Deutsch](#deutsch)

*Formerly “Familienstammbaum”.*

> The official, free original of this plugin is only available here: https://github.com/Makunia/wordpress-familienstammbaum-plugin

Interactive family tree for WordPress: portrait pedigree, descendant view, editing right in the tree,
photos from the media library, a per-person archive for pictures and records, privacy for living
persons and GEDCOM import/export.

The plugin speaks **English** and **German**. It follows the site language set in
**Settings → General → Site Language** (German formal and informal both use the German text).

![Family tree in the admin area](docs/en/admin-tree.png)

## Features

- **Ancestor view:** main person on the left, parents, grandparents and so on to the right (2–7 generations), the main person's children beside them. The arrow › at the edge shows more ancestors.
- **Descendant view** with spouses, grouped by partnership.
- **Editing in the tree:** add a father, mother, spouse or child as a new person or pick an existing one; remove links; edit and delete persons. Loops in the tree are prevented.
- **Detail panel** with life events, parents, spouses, children, siblings and notes.
- **Archive per person:** upload photos and documents (birth, marriage or death certificates, baptism records, letters, gravestones …) as image or PDF, with type, title, date and description/source. Visitors see them as a gallery in the detail panel and can page through a large view (arrow keys and swiping work). Editors can edit, sort and remove entries and use a photo as the profile picture. Cards in the tree show the number of archive entries.
- **Search**, zoom (also Ctrl + mouse wheel), dragging with the mouse, “Back”.
- **Free-form dates:** “12 Mar 1850”, “Mar 1850”, “about 1850”, “before 1900”, “after 1900”, “between 1850 and 1860”. German input such as “12.03.1850” or “um 1850” works too.
- **GEDCOM 5.5.1** import and export (Gramps, MyHeritage, Ancestry, FamilySearch, Ahnenblatt …).
- **Privacy:** persons marked as “living” are anonymized, optionally still with name and/or date of birth. Only users who may edit the tree, and the user roles you release in the settings, see them in full. If anyone can register on the site, the settings page warns you when new users would be affected. The tree can also be limited to logged-in users.
- **Permissions:** editing requires the capability `famst_edit_tree` (given to administrators and editors on activation).

## Installation

1. On GitHub choose **Code → Download ZIP**.
2. In WordPress admin: **Plugins → Add New → Upload Plugin**, choose the ZIP file, install and activate.
3. In the **Family Tree** menu create the first person, or import a GEDCOM file under **Family Tree → Import / Export**.
4. Create a page and add the shortcode: `[sippora]`

To update, repeat these steps and confirm “Replace current with uploaded”. Your family tree data is kept.

**Switching from “Familienstammbaum” (up to version 1.5.1):** the plugin has a new name and folder, so WordPress treats it as a new plugin. Deactivate and delete the old plugin – make sure “remove all data” is *not* turned on in its settings – then install and activate Sippora. All persons, archives and settings are back afterwards.

## Shortcode

```
[sippora person="12" generations="5" view="descendants" height="800px" edit="no"]
```

| Attribute | Meaning |
|---|---|
| `person` | ID of the start person (shown on every person card) |
| `generations` | 2 to 7 |
| `view` | `ancestors` (default) or `descendants` |
| `height` | height of the area, e.g. `800px` or `80vh` |
| `edit="no"` | always turn off editing on this page |

The older shortcodes `[familienstammbaum]` and `[stammbaum]` keep working, as do the German attribute names from earlier versions.

## Screenshots

| Add a person | Visitor view (living person) |
|---|---|
| ![Form](docs/en/form.png) | ![Visitor](docs/en/visitor-living.png) |

![Settings](docs/en/settings.png)

The screenshots show made-up test data.

## Technical notes

- PHP ≥ 7.4, WordPress ≥ 5.8, no external dependencies.
- Own tables `wp_famst_persons`, `wp_famst_families`, `wp_famst_children` (modelled on GEDCOM) and `wp_famst_media` (archive; the files themselves live in the WordPress media library).
- REST API under `/wp-json/famst/v1/` for the interface; writing calls only with `famst_edit_tree` and a WordPress nonce.
- When the plugin is deleted the data is kept, unless you turned on removal in the settings.
- Translations: `languages/sippora-genealogy-tree.pot` is the template for new languages; German is in `languages/sippora-genealogy-tree-de_DE.po`. Texts of the JavaScript app are listed in `includes/class-famst-i18n.php`.
- Privacy note: files in the media library can generally be opened by anyone who knows their address. The archive of living persons is not shown to anonymized visitors; still, do not upload sensitive documents of living persons.

## Support

The plugin is free. If it helps you with your family research, I'd be glad about a coffee:

[![Support on Ko-fi](https://img.shields.io/badge/Ko--fi-Support-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/makunfox)

## License

Copyright © 2026 Makunia

Free software under the GNU General Public License, version 2 or (at your option) any later version – see [LICENSE](LICENSE). Anyone who passes it on, changed or not, must keep this copyright notice and the license.

---

<a id="deutsch"></a>

# Sippora – Stammbaum-Plugin für WordPress

[English](#sippora--genealogy-tree-for-wordpress) · **Deutsch**

*Früher „Familienstammbaum“.*

> Das offizielle, kostenlose Original dieses Plugins gibt es nur hier: https://github.com/Makunia/wordpress-familienstammbaum-plugin

Interaktiver Familienstammbaum für WordPress: Ahnentafel mit Porträts, Nachkommenansicht,
Personenverwaltung direkt im Baum, Fotos aus der Mediathek, Archiv je Person, Datenschutz für
lebende Personen und GEDCOM-Import/-Export.

Das Plugin ist **zweisprachig (Deutsch/Englisch)** und richtet sich nach der Sprache der Website
unter **Einstellungen → Allgemein → Sprache der Website**. Auf einer deutschen Website ist alles deutsch.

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
- **Berechtigungen:** Bearbeiten nur mit der Fähigkeit `famst_edit_tree` (bei Aktivierung an Administratoren und Redakteure vergeben).

## Installation

1. Auf GitHub **Code → Download ZIP** wählen.
2. Im WordPress-Admin: **Plugins → Installieren → Plugin hochladen**, die ZIP-Datei wählen, installieren und aktivieren.
3. Im Menü **Stammbaum** die erste Person anlegen oder unter **Stammbaum → Import / Export** eine GEDCOM-Datei importieren.
4. Eine Seite anlegen und den Shortcode einfügen: `[sippora]`

Für ein Update dieselben Schritte wiederholen und „Vorhandene durch hochgeladene ersetzen“ bestätigen. Die Stammbaum-Daten bleiben erhalten.

**Umstieg von „Familienstammbaum“ (bis Version 1.5.1):** Das Plugin hat einen neuen Namen und Ordner, WordPress sieht es deshalb als neues Plugin. Das alte Plugin deaktivieren und löschen – dabei in den Einstellungen *nicht* „alle Daten entfernen“ aktiviert haben –, dann Sippora installieren und aktivieren. Alle Personen, Archive und Einstellungen sind danach wieder da.

## Shortcode

```
[sippora person="12" generationen="5" ansicht="nachkommen" hoehe="800px" bearbeiten="nein"]
```

| Parameter | Bedeutung |
|---|---|
| `person` | ID der Startperson (steht auf jeder Personenkarte) |
| `generationen` | 2 bis 7 |
| `ansicht` | `vorfahren` (Standard) oder `nachkommen` |
| `hoehe` | Höhe des Bereichs, z. B. `800px` oder `80vh` |
| `bearbeiten="nein"` | Bearbeitung auf dieser Seite immer ausschalten |

Die englischen Namen (`generations`, `view="ancestors|descendants"`, `height`, `edit="no"`) funktionieren ebenso, und die bisherigen Shortcodes `[familienstammbaum]` und `[stammbaum]` weiterhin.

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
- Eigene Tabellen `wp_famst_persons`, `wp_famst_families`, `wp_famst_children` (an GEDCOM angelehnt) und `wp_famst_media` (Archiv; die Dateien selbst liegen in der WordPress-Mediathek).
- REST-API unter `/wp-json/famst/v1/` für die Oberfläche; schreibende Aufrufe nur mit `famst_edit_tree` und WordPress-Nonce.
- Beim Löschen des Plugins bleiben die Daten erhalten, außer dies wurde in den Einstellungen aktiviert.
- Übersetzung: Die deutschen Texte stehen in `languages/sippora-genealogy-tree-de_DE.po`, die Vorlage für weitere Sprachen in `languages/sippora-genealogy-tree.pot`.
- Hinweis Datenschutz: Dateien der Mediathek sind über ihre Adresse grundsätzlich öffentlich abrufbar. Das Archiv lebender Personen wird anonymisierten Besuchern nicht angezeigt; heikle Dokumente lebender Personen sollten trotzdem nicht hochgeladen werden.

## Unterstützen

Das Plugin ist kostenlos. Wenn es Ihnen bei der Familienforschung hilft, freue ich mich über einen Kaffee:

[![Unterstützen auf Ko-fi](https://img.shields.io/badge/Ko--fi-Unterst%C3%BCtzen-FF5E5B?logo=ko-fi&logoColor=white)](https://ko-fi.com/makunfox)

## Lizenz

Copyright © 2026 Makunia

Freie Software unter der GNU General Public License, Version 2 oder (nach Ihrer Wahl) jeder späteren Version – siehe [LICENSE](LICENSE). Bei Weitergabe, auch in veränderter Form, müssen dieser Urheberhinweis und die Lizenz erhalten bleiben.
