<?php
/**
 * Uninstall: remove the add-on definitions stored on products.
 *
 * Order item meta is intentionally kept, because orders are financial records.
 *
 * @package OptionSprout
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_post_meta_by_key( '_optionsprout_addons' );
