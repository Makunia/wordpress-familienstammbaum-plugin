<?php
/**
 * Texts of the JavaScript app. English source texts, translated with the normal WordPress functions.
 * Generated from assets/js/tree.js – keep the list in sync when texts change there.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class FAMST_I18n {

	/**
	 * @return array English text => text in the site language.
	 */
	public static function js_strings() {
		$t = array(
			'male' => __( 'male', 'familienstammbaum' ),
			'female' => __( 'female', 'familienstammbaum' ),
			'unknown' => __( 'unknown', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'Error %d' => __( 'Error %d', 'familienstammbaum' ),
			'Search person …' => __( 'Search person …', 'familienstammbaum' ),
			'Search person' => __( 'Search person', 'familienstammbaum' ),
			'View' => __( 'View', 'familienstammbaum' ),
			'Ancestors' => __( 'Ancestors', 'familienstammbaum' ),
			'Descendants' => __( 'Descendants', 'familienstammbaum' ),
			'Generations' => __( 'Generations', 'familienstammbaum' ),
			'Back to the previous person' => __( 'Back to the previous person', 'familienstammbaum' ),
			'Back' => __( 'Back', 'familienstammbaum' ),
			'Zoom out' => __( 'Zoom out', 'familienstammbaum' ),
			'Zoom in' => __( 'Zoom in', 'familienstammbaum' ),
			'Center on main person' => __( 'Center on main person', 'familienstammbaum' ),
			'New person' => __( 'New person', 'familienstammbaum' ),
			'Archive' => __( 'Archive', 'familienstammbaum' ),
			'Close (Esc)' => __( 'Close (Esc)', 'familienstammbaum' ),
			'Previous (←)' => __( 'Previous (←)', 'familienstammbaum' ),
			'Next (→)' => __( 'Next (→)', 'familienstammbaum' ),
			'No persons in the family tree yet' => __( 'No persons in the family tree yet', 'familienstammbaum' ),
			'Start with yourself or the person you know most about. Then add parents, spouses and children right in the tree.' => __( 'Start with yourself or the person you know most about. Then add parents, spouses and children right in the tree.', 'familienstammbaum' ),
			'Create first person' => __( 'Create first person', 'familienstammbaum' ),
			'No data has been published yet.' => __( 'No data has been published yet.', 'familienstammbaum' ),
			'1 archive entry' => __( '1 archive entry', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'%d archive entries' => __( '%d archive entries', 'familienstammbaum' ),
			'Add father' => __( 'Add father', 'familienstammbaum' ),
			'Add mother' => __( 'Add mother', 'familienstammbaum' ),
			'Add child' => __( 'Add child', 'familienstammbaum' ),
			'Add spouse' => __( 'Add spouse', 'familienstammbaum' ),
			'Show more ancestors' => __( 'Show more ancestors', 'familienstammbaum' ),
			'Children' => __( 'Children', 'familienstammbaum' ),
			'Main person' => __( 'Main person', 'familienstammbaum' ),
			'Parents' => __( 'Parents', 'familienstammbaum' ),
			'Grandparents' => __( 'Grandparents', 'familienstammbaum' ),
			'Great-grandparents' => __( 'Great-grandparents', 'familienstammbaum' ),
			'2nd great-grandparents' => __( '2nd great-grandparents', 'familienstammbaum' ),
			'3rd great-grandparents' => __( '3rd great-grandparents', 'familienstammbaum' ),
			'4th great-grandparents' => __( '4th great-grandparents', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'Generation %d' => __( 'Generation %d', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'with %s' => __( 'with %s', 'familienstammbaum' ),
			'other parent unknown' => __( 'other parent unknown', 'familienstammbaum' ),
			'1 child – show more' => __( '1 child – show more', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'%d children – show more' => __( '%d children – show more', 'familienstammbaum' ),
			'No matches' => __( 'No matches', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'%d more – refine your search' => __( '%d more – refine your search', 'familienstammbaum' ),
			'Loading …' => __( 'Loading …', 'familienstammbaum' ),
			'Remove link' => __( 'Remove link', 'familienstammbaum' ),
			'Close' => __( 'Close', 'familienstammbaum' ),
			'(no name)' => __( '(no name)', 'familienstammbaum' ),
			'This person\'s tree' => __( 'This person\'s tree', 'familienstammbaum' ),
			'Edit' => __( 'Edit', 'familienstammbaum' ),
			'edit' => __( 'edit', 'familienstammbaum' ),
			'Delete' => __( 'Delete', 'familienstammbaum' ),
			'Birth name' => __( 'Birth name', 'familienstammbaum' ),
			'Birth' => __( 'Birth', 'familienstammbaum' ),
			'Life events' => __( 'Life events', 'familienstammbaum' ),
			'Further details of living persons are only visible to logged-in members.' => __( 'Further details of living persons are only visible to logged-in members.', 'familienstammbaum' ),
			'Death' => __( 'Death', 'familienstammbaum' ),
			'Occupation' => __( 'Occupation', 'familienstammbaum' ),
			'Status' => __( 'Status', 'familienstammbaum' ),
			'living' => __( 'living', 'familienstammbaum' ),
			'No details.' => __( 'No details.', 'familienstammbaum' ),
			'No parents recorded.' => __( 'No parents recorded.', 'familienstammbaum' ),
			'Spouses and children' => __( 'Spouses and children', 'familienstammbaum' ),
			'None recorded.' => __( 'None recorded.', 'familienstammbaum' ),
			'Other parent unknown' => __( 'Other parent unknown', 'familienstammbaum' ),
			'Marriage:' => __( 'Marriage:', 'familienstammbaum' ),
			'Marriage details unknown' => __( 'Marriage details unknown', 'familienstammbaum' ),
			'Siblings' => __( 'Siblings', 'familienstammbaum' ),
			'Notes' => __( 'Notes', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'Really delete “%s”? All links to this person will be removed. This cannot be undone.' => __( 'Really delete “%s”? All links to this person will be removed. This cannot be undone.', 'familienstammbaum' ),
			'Person deleted.' => __( 'Person deleted.', 'familienstammbaum' ),
			'Remove the link to this parent? The persons themselves are kept.' => __( 'Remove the link to this parent? The persons themselves are kept.', 'familienstammbaum' ),
			'Remove this partnership? Shared children stay linked to the other parent.' => __( 'Remove this partnership? Shared children stay linked to the other parent.', 'familienstammbaum' ),
			'Remove the link to this child? The persons themselves are kept.' => __( 'Remove the link to this child? The persons themselves are kept.', 'familienstammbaum' ),
			'Link removed.' => __( 'Link removed.', 'familienstammbaum' ),
			'Given name(s)' => __( 'Given name(s)', 'familienstammbaum' ),
			'Surname' => __( 'Surname', 'familienstammbaum' ),
			'if different' => __( 'if different', 'familienstammbaum' ),
			'Sex' => __( 'Sex', 'familienstammbaum' ),
			'Date of birth' => __( 'Date of birth', 'familienstammbaum' ),
			'e.g. 12 Mar 1850, about 1850' => __( 'e.g. 12 Mar 1850, about 1850', 'familienstammbaum' ),
			'Place of birth' => __( 'Place of birth', 'familienstammbaum' ),
			'Date of death' => __( 'Date of death', 'familienstammbaum' ),
			'e.g. Apr 1920, before 1930' => __( 'e.g. Apr 1920, before 1930', 'familienstammbaum' ),
			'Place of death' => __( 'Place of death', 'familienstammbaum' ),
			'Person is still living' => __( 'Person is still living', 'familienstammbaum' ),
			'Choose photo' => __( 'Choose photo', 'familienstammbaum' ),
			'Remove photo' => __( 'Remove photo', 'familienstammbaum' ),
			'Choosing photos requires permission to upload files.' => __( 'Choosing photos requires permission to upload files.', 'familienstammbaum' ),
			'Notes / sources' => __( 'Notes / sources', 'familienstammbaum' ),
			'Select photo' => __( 'Select photo', 'familienstammbaum' ),
			'Use photo' => __( 'Use photo', 'familienstammbaum' ),
			'Cancel' => __( 'Cancel', 'familienstammbaum' ),
			'Save' => __( 'Save', 'familienstammbaum' ),
			'Saved.' => __( 'Saved.', 'familienstammbaum' ),
			'Person created.' => __( 'Person created.', 'familienstammbaum' ),
			'Father added.' => __( 'Father added.', 'familienstammbaum' ),
			'Mother added.' => __( 'Mother added.', 'familienstammbaum' ),
			'Spouse added.' => __( 'Spouse added.', 'familienstammbaum' ),
			'Child added.' => __( 'Child added.', 'familienstammbaum' ),
			'Second parent' => __( 'Second parent', 'familienstammbaum' ),
			'Date of marriage' => __( 'Date of marriage', 'familienstammbaum' ),
			'e.g. 5 Jun 1875' => __( 'e.g. 5 Jun 1875', 'familienstammbaum' ),
			'Place of marriage' => __( 'Place of marriage', 'familienstammbaum' ),
			'for' => __( 'for', 'familienstammbaum' ),
			'Choose existing person' => __( 'Choose existing person', 'familienstammbaum' ),
			'Enter a name …' => __( 'Enter a name …', 'familienstammbaum' ),
			'Add' => __( 'Add', 'familienstammbaum' ),
			'Please choose a person from the list.' => __( 'Please choose a person from the list.', 'familienstammbaum' ),
			'FILE' => __( 'FILE', 'familienstammbaum' ),
			'No pictures or documents yet.' => __( 'No pictures or documents yet.', 'familienstammbaum' ),
			'Photos' => __( 'Photos', 'familienstammbaum' ),
			'Documents' => __( 'Documents', 'familienstammbaum' ),
			'Add pictures / documents' => __( 'Add pictures / documents', 'familienstammbaum' ),
			'Adding requires permission to upload files.' => __( 'Adding requires permission to upload files.', 'familienstammbaum' ),
			'Add pictures and documents to the archive' => __( 'Add pictures and documents to the archive', 'familienstammbaum' ),
			'Add to archive' => __( 'Add to archive', 'familienstammbaum' ),
			'Photo' => __( 'Photo', 'familienstammbaum' ),
			'Other document' => __( 'Other document', 'familienstammbaum' ),
			'Type' => __( 'Type', 'familienstammbaum' ),
			'Date' => __( 'Date', 'familienstammbaum' ),
			'e.g. 1923, 4 Jun 1990' => __( 'e.g. 1923, 4 Jun 1990', 'familienstammbaum' ),
			'Title' => __( 'Title', 'familienstammbaum' ),
			'Description / source' => __( 'Description / source', 'familienstammbaum' ),
			'e.g. registry office, no. 123/1990' => __( 'e.g. registry office, no. 123/1990', 'familienstammbaum' ),
			'1 file' => __( '1 file', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'%d files' => __( '%d files', 'familienstammbaum' ),
			'Added to the archive.' => __( 'Added to the archive.', 'familienstammbaum' ),
			'Open file' => __( 'Open file', 'familienstammbaum' ),
			'Open original' => __( 'Open original', 'familienstammbaum' ),
			'Use as profile picture' => __( 'Use as profile picture', 'familienstammbaum' ),
			'Move forward' => __( 'Move forward', 'familienstammbaum' ),
			'Move back' => __( 'Move back', 'familienstammbaum' ),
			'Remove' => __( 'Remove', 'familienstammbaum' ),
			/* translators: placeholders are numbers or names filled in by the app. */
			'Remove “%s” from this person\'s archive? The file itself stays in the media library.' => __( 'Remove “%s” from this person\'s archive? The file itself stays in the media library.', 'familienstammbaum' ),
			'Removed from the archive.' => __( 'Removed from the archive.', 'familienstammbaum' ),
			'Profile picture changed.' => __( 'Profile picture changed.', 'familienstammbaum' ),
			'Marriage details' => __( 'Marriage details', 'familienstammbaum' ),
			'Edit person' => __( 'Edit person', 'familienstammbaum' ),
			'Create new person' => __( 'Create new person', 'familienstammbaum' ),
			'Edit archive entry' => __( 'Edit archive entry', 'familienstammbaum' ),
		);
		// Send only texts that differ from the English source.
		foreach ( $t as $en => $tr ) {
			if ( $en === $tr ) {
				unset( $t[ $en ] );
			}
		}
		return $t;
	}
}
