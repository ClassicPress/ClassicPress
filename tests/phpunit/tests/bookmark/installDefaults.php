<?php

/**
 * @group bookmark
 * @covers ::wp_install_defaults
 */
class Tests_Bookmark_InstallDefaults extends WP_UnitTestCase {
	/**
	 * @dataProvider data_install_default_links
	 * @group ms-excluded
	 */
	public function test_default_links_are_installed( $failed_table, $expected_count, $strict_mode = false ) {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Class teardown leaves the seed links but deletes their taxonomy data.
		// Use empty temporary tables so the installer also gets fresh post IDs.
		$tables          = array( 'links', 'terms', 'term_taxonomy', 'term_relationships', 'posts', 'postmeta', 'comments' );
		$original_tables = array();
		$failed          = false;
		$skip            = in_array( $failed_table, array( 'terms', 'term_taxonomy' ), true ) ? 1 : 0;
		$reject          = static function ( $query ) use ( $wpdb, $failed_table, &$failed, &$skip ) {
			if ( $failed || ! $failed_table || ! str_starts_with( $query, "INSERT INTO `{$wpdb->$failed_table}`" ) ) {
				return $query;
			}

			// Let the post category succeed before rejecting the link category.
			if ( $skip > 0 ) {
				--$skip;
				return $query;
			}

			$failed = true;
			return $query . ' INVALID';
		};

		try {
			foreach ( $tables as $table ) {
				$temporary_table = $wpdb->$table . '_install';
				$this->assertNotFalse( $wpdb->query( $wpdb->prepare( 'CREATE TEMPORARY TABLE %i LIKE %i', $temporary_table, $wpdb->$table ) ) );
				$original_tables[ $table ] = $wpdb->$table;
				$wpdb->$table              = $temporary_table;
			}

			delete_option( 'default_link_category' );
			populate_options();
			wp_cache_flush();

			if ( $strict_mode ) {
				$original_mode = $wpdb->get_var( 'SELECT @@SESSION.sql_mode' );
				$this->assertNotFalse( $wpdb->query( "SET SESSION sql_mode = 'STRICT_TRANS_TABLES'" ) );
			}

			$suppress_errors = $wpdb->suppress_errors( (bool) $failed_table );
			add_filter( 'query', $reject );
			try {
				wp_install_defaults( get_current_user_id() );
			} finally {
				remove_filter( 'query', $reject );
				$wpdb->suppress_errors( $suppress_errors );
				if ( $strict_mode ) {
					$wpdb->query( $wpdb->prepare( 'SET SESSION sql_mode = %s', $original_mode ) );
				}
			}

			$this->assertSame( (bool) $failed_table, $failed );
			if ( 0 === $expected_count ) {
				$this->assertFalse( get_term_by( 'slug', 'blogroll', 'link_category' ) );
				$this->assertSame( array(), get_bookmarks( array( 'hide_invisible' => false ) ) );
			} else {
				$this->assert_default_links( $expected_count );
			}
			$this->assertSame( $expected_count + 1, (int) $wpdb->get_var( "SELECT COUNT(*) FROM $wpdb->term_relationships" ) );
		} finally {
			foreach ( $original_tables as $table => $original_table ) {
				$wpdb->query( $wpdb->prepare( 'DROP TEMPORARY TABLE %i', $wpdb->$table ) );
				$wpdb->$table = $original_table;
			}
			wp_cache_flush();
		}
	}

	public function data_install_default_links() {
		return array(
			'all inserts succeed'     => array( null, 5 ),
			'strict SQL mode'         => array( null, 5, true ),
			'link fails'              => array( 'links', 4 ),
			'relationship fails'      => array( 'term_relationships', 4 ),
			'category term fails'     => array( 'terms', 0 ),
			'category taxonomy fails' => array( 'term_taxonomy', 0 ),
		);
	}

	/**
	 * @group ms-required
	 */
	public function test_default_links_are_installed_on_new_site() {
		$site_id = self::factory()->blog->create();
		$this->assertIsInt( $site_id );

		switch_to_blog( $site_id );
		try {
			$this->assert_default_links();
		} finally {
			restore_current_blog();
		}
	}

	private function assert_default_links( $expected_count = 5 ) {
		$category = get_term_by( 'slug', 'blogroll', 'link_category' );
		$this->assertInstanceOf( WP_Term::class, $category );
		$this->assertSame( $category->term_id, (int) get_option( 'default_link_category' ) );

		$expected = array(
			'https://docs.classicpress.net/'              => array( 'Documentation', '' ),
			'https://www.classicpress.net/blog/'          => array( 'ClassicPress News', 'https://www.classicpress.net/blog/feed/' ),
			'https://forums.classicpress.net/'            => array( 'Support Forums', '' ),
			'https://directory.classicpress.net/plugins/' => array( 'Plugins', '' ),
			'https://directory.classicpress.net/themes/'  => array( 'Themes', '' ),
		);
		if ( 4 === $expected_count ) {
			unset( $expected['https://docs.classicpress.net/'] );
		}

		$links  = get_bookmarks( array( 'hide_invisible' => false ) );
		$actual = array();

		$this->assertCount( count( $expected ), $links );
		foreach ( $links as $link ) {
			$actual[ $link->link_url ] = array( $link->link_name, $link->link_rss );
			$this->assertSame( '', $link->link_notes );
			$this->assertSame( array( $category->term_id ), wp_get_object_terms( $link->link_id, 'link_category', array( 'fields' => 'ids' ) ) );
		}

		$this->assertSameSetsWithIndex( $expected, $actual );
		$related_ids = get_objects_in_term( $category->term_id, 'link_category' );
		$this->assertEqualSets( wp_list_pluck( $links, 'link_id' ), $related_ids );
		$this->assertSame( count( $related_ids ), $category->count );

		$link_id = wp_insert_link(
			array(
				'link_name' => 'Example',
				'link_url'  => 'https://example.org/',
			),
			true
		);

		$this->assertIsInt( $link_id );
		$this->assertGreaterThan( 0, $link_id );
		$this->assertSame( array( $category->term_id ), wp_get_object_terms( $link_id, 'link_category', array( 'fields' => 'ids' ) ) );
		wp_delete_link( $link_id );
	}
}
