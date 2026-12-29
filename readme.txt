=== Familienstammbaum ===
Requires at least: 5.8
Requires PHP: 7.4
Stable tag: 1.3.0
License: GPLv2 or later

Interaktiver Familienstammbaum für WordPress: Porträt-Ahnentafel, Nachkommenansicht,
Personenverwaltung direkt im Baum, Fotos, Datenschutz für Lebende, GEDCOM-Import/-Export.

== Installation ==

1. Im WordPress-Admin: Plugins → Installieren → „Plugin hochladen“.
2. Die Datei familienstammbaum.zip auswählen → „Jetzt installieren“ → „Aktivieren“.
3. Im Menü erscheint „Stammbaum“. Dort die erste Person anlegen oder unter
   „Stammbaum → Import / Export“ eine GEDCOM-Datei importieren.
4. Eine Seite anlegen (z. B. „Stammbaum“) und den Shortcode einfügen:
   [familienstammbaum]
   Tipp: Für viel Platz eine Seitenvorlage „volle Breite“ des Themes wählen.

== Bedienung ==

* Klick auf eine Person: Detailbereich mit Lebensdaten, Archiv, Eltern, Ehepartnern, Kindern, Geschwistern.
* Archiv: Bei jeder Person „+ Bilder / Dokumente hinzufügen“ – Fotos und Urkunden (Bild oder PDF)
  mit Art, Titel, Datum und Quelle. Besucher öffnen sie per Klick in einer Galerie-Großansicht.
* Doppelklick oder „Stammbaum dieser Person“: Person wird Hauptperson.
* Pfeil (›) am rechten Rand: weitere Vorfahren anzeigen.
* Gestrichelte Felder „+ Vater/Mutter/Kind hinzufügen“: Angehörige direkt im Baum ergänzen –
  als neue Person oder durch Auswahl einer bereits vorhandenen Person.
* „× “ neben einer Beziehung: Verbindung lösen (Personen bleiben erhalten).
* Suche, Umschalten Vorfahren/Nachkommen, 2–7 Generationen, Zoom (auch Strg + Mausrad),
  Verschieben durch Ziehen mit der Maus.
* Datumsangaben frei: „12.03.1850“, „03.1850“, „um 1850“, „vor 1900“, „nach 1900“,
  „zwischen 1850 und 1860“ (werden beim GEDCOM-Export umgewandelt).

== Shortcode ==

[familienstammbaum person="12" generationen="5" ansicht="nachkommen" hoehe="800px" bearbeiten="nein"]

== Berechtigungen und Datenschutz ==

* Bearbeiten dürfen Benutzer mit der Fähigkeit „fst_edit_tree“ (Administratoren und Redakteure).
* Einstellungen: Sichtbarkeit für Besucher, Anonymisierung lebender Personen (empfohlen) –
  wahlweise trotzdem mit Name und/oder Geburtsdatum, Auswahl der Benutzerrollen, die
  lebende Personen vollständig sehen (Bearbeiter immer),
  Startperson, Bearbeitung im Frontend.
* Beim Löschen des Plugins bleiben die Daten erhalten, außer dies wurde in den Einstellungen aktiviert.
