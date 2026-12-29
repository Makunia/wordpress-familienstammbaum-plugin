=== Sippora – Genealogy Tree ===
Contributors: makunia89
Tags: family tree, genealogy, gedcom, pedigree, ancestry
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://ko-fi.com/makunfox

Interactive family tree: portrait pedigree, descendant view, editing in the tree, photo and document archive, privacy for living persons, GEDCOM.

== Description ==

Sippora shows your family tree on your WordPress site and lets you build it right in the tree.
The interface is available in English and German and follows the site language.

* Ancestor view (portrait pedigree, 2–7 generations) and descendant view with spouses.
* Add a father, mother, spouse or child as a new person or pick an existing one; remove links; loops are prevented.
* Detail panel with life events, parents, spouses, children, siblings and notes.
* Archive per person: photos and documents (certificates, letters, gravestones …) as image or PDF, shown to visitors as a gallery.
* Search, zoom, dragging, “Back”.
* Free-form dates such as “12 Mar 1850”, “about 1850”, “between 1850 and 1860” (German input works too).
* GEDCOM 5.5.1 import and export.
* Privacy: living persons are anonymized, optionally still with name and/or date of birth; choose which user roles see them in full.

== Installation ==

1. In WordPress admin: Plugins → Add New → Upload Plugin.
2. Choose sippora-genealogy-tree.zip → Install Now → Activate.
3. The menu “Family Tree” appears. Create the first person there, or import a GEDCOM file under
   “Family Tree → Import / Export”.
4. Create a page (e.g. “Family Tree”) and add the shortcode:
   [sippora]
   Tip: choose a full-width page template of your theme for plenty of room.

== Usage ==

* Click a person: detail panel with life events, archive, parents, spouses, children, siblings.
* Archive: “+ Add pictures / documents” on every person – photos and records (image or PDF)
  with type, title, date and source. Visitors open them in a large gallery view.
* Double-click or “This person's tree”: the person becomes the main person.
* Arrow (›) at the right edge: show more ancestors.
* Dashed boxes “+ Add father / mother / child”: add relatives right in the tree –
  as a new person or by picking an existing one.
* “×” next to a relationship: remove the link (the persons are kept).

== Shortcode ==

[sippora person="12" generations="5" view="descendants" height="800px" edit="no"]

German attribute names also work:
[sippora person="12" generationen="5" ansicht="nachkommen" hoehe="800px" bearbeiten="nein"]

== Permissions and privacy ==

* Users with the capability “famst_edit_tree” (administrators and editors) may edit.
* Settings: visibility for visitors, anonymization of living persons (recommended) –
  optionally still with name and/or date of birth, the user roles that see living persons
  in full (editors always), start person, editing on the site.
* When the plugin is deleted the data is kept, unless you turned on removal in the settings.

== Changelog ==

= 1.6.2 =
* Escape the column list in the data migration (Plugin Check).

= 1.6.1 =
* Escape table and column names in the data migration (Plugin Check).

= 1.6.0 =
* New name: Sippora – Genealogy Tree (formerly Familienstammbaum).
* New shortcode [sippora]; [familienstammbaum] and [stammbaum] keep working.

= 1.5.1 =
* Ko-fi support link on the settings page and in the plugin list (admins only).

= 1.5.0 =
* Longer, unique prefix "famst" for functions, classes, options, tables and the REST API.
* Existing family trees are moved over automatically on update; the old tables are removed only after all rows were copied.

= 1.4.1 =
* Fixes from the Plugin Check report (output escaping, upload checks).
* Tested with WordPress 7.2.

= 1.4.0 =
* English interface with German translation; the language follows the site language.
* English shortcode attributes (generations, view, height, edit); the German ones keep working.
* Dates can be entered in English or German.

= 1.3.1 =
* License file and copyright notice.

= 1.3.0 =
* Archive per person with gallery.

= 1.2.0 =
* Choose which user roles see living persons in full.

= 1.1.0 =
* Optionally show name and/or date of birth of living persons.
