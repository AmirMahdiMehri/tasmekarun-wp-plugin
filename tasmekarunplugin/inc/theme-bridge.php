<?php
defined( 'ABSPATH' ) || exit;

/* ---------- ابزار: آیا مقدار، رنگ است؟ ---------- */
function tk_is_color_val( $v ) {
	$v = trim( (string) $v );
	return (bool) preg_match( '/^#([0-9a-fA-F]{3,8})$/', $v ) || (bool) preg_match( '/^rgba?\(/i', $v );
}
/* ---------- خواندن رنگ از ساختار تو در توی قالب (لایهٔ idle) ---------- */
function tk_theme_color_from( $v ) {
	if ( is_string( $v ) && tk_is_color_val( $v ) ) { return trim( $v ); }
	if ( is_array( $v ) ) {
		if ( isset( $v['idle'] ) && is_string( $v['idle'] ) && tk_is_color_val( $v['idle'] ) ) { return trim( $v['idle'] ); }
		foreach ( $v as $x ) { if ( is_string( $x ) && tk_is_color_val( $x ) ) { return trim( $x ); } }
	}
	return null;
}
function tk_theme_get_opts() {
	$opts = get_option( 'xts-woodmart-options', array() );
	return is_array( $opts ) ? $opts : array();
}
/* ---------- رنگ اصلی قالب (کلید روشن) ---------- */
function tk_theme_primary_color() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }
	$opts = tk_theme_get_opts();
	$best = null;
	foreach ( array( 'primary-color', 'color-primary', 'primary_color', 'color_primary', 'primary' ) as $k ) {
		if ( isset( $opts[ $k ] ) ) { $best = tk_theme_color_from( $opts[ $k ] ); if ( $best ) { break; } }
	}
	if ( ! $best ) {
		foreach ( $opts as $k => $v ) {
			if ( is_string( $k ) && false !== strpos( $k, 'primary' ) ) { $best = tk_theme_color_from( $v ); if ( $best ) { break; } }
		}
	}
	$cache = $best ? $best : '#0E3A40';
	return $cache;
}
/* ---------- رنگ ثانویهٔ قالب (کلید خاموش) ---------- */
function tk_theme_secondary_color() {
	static $cache = null;
	if ( null !== $cache ) { return $cache; }
	$opts = tk_theme_get_opts();
	$best = null;
	foreach ( array( 'secondary-color', 'color-secondary', 'secondary_color', 'color_secondary', 'secondary' ) as $k ) {
		if ( isset( $opts[ $k ] ) ) { $best = tk_theme_color_from( $opts[ $k ] ); if ( $best ) { break; } }
	}
	if ( ! $best ) {
		foreach ( $opts as $k => $v ) {
			if ( is_string( $k ) && false !== strpos( $k, 'second' ) ) { $best = tk_theme_color_from( $v ); if ( $best ) { break; } }
		}
	}
	$cache = $best ? $best : '#cfd8dc';
	return $cache;
}
/* ---------- رنگ نهایی کلیدها: override دستی ← رنگ اصلی ---------- */
function tk_toggle_color() {
	$set = get_option( 'tk_settings', array() );
	if ( is_array( $set ) && ! empty( $set['tk_toggle_color'] ) ) { return trim( $set['tk_toggle_color'] ); }
	return tk_theme_primary_color();
}
/* ---------- تزریق رنگ: روشن = اصلی | خاموش = ثانویه ---------- */
add_action( 'admin_head', 'tk_admin_toggle_color' );
function tk_admin_toggle_color() {
	$on  = esc_attr( tk_theme_primary_color() );
	$off = esc_attr( tk_theme_secondary_color() );
	echo '<style>.tk-sw span{background:' . $off . ' !important}.tk-sw input:checked+span{background:' . $on . ' !important}</style>';
}
add_action( 'wp_head', 'tk_front_toggle_color', 20 );
function tk_front_toggle_color() {
	$on  = esc_attr( tk_theme_primary_color() );
	$off = esc_attr( tk_theme_secondary_color() );
	echo '<style>.tk-unit-track{background:' . $off . ' !important}.tk-unit input:checked + .tk-unit-track{background:' . $on . ' !important}</style>';
}
/* ---------- واحد پول روی کالاها (پیش‌فرض: تومان) ---------- */
function tk_prices_toman() {
	$set = get_option( 'tk_settings', array() );
	if ( is_array( $set ) && array_key_exists( 'prices_toman', $set ) ) { return (bool) $set['prices_toman']; }
	return true;
}
function tk_money_display( $rial ) {
	if ( null === $rial ) { return ''; }
	$rial = (float) $rial;
	return tk_prices_toman() ? number_format_i18n( round( $rial / 10 ) ) . ' تومان' : number_format_i18n( $rial ) . ' ریال';
}
/* ---------- نمایش خوانای شماره: همراه ۴-۳-۴ | ثابت ۳ + جفت‌ها ---------- */
function tk_pretty_phone( $raw ) {
	$d = preg_replace( '/\D/', '', (string) $raw );
	if ( '' === $d ) { return trim( (string) $raw ); }
	if ( 0 === strpos( $d, '09' ) && 11 === strlen( $d ) ) {
		$out = substr( $d, 0, 4 ) . ' ' . substr( $d, 4, 3 ) . ' ' . substr( $d, 7, 4 );
	} elseif ( 0 === strpos( $d, '0' ) && strlen( $d ) >= 8 ) {
		$head = substr( $d, 0, 3 ); $groups = str_split( substr( $d, 3 ), 2 );
		if ( count( $groups ) > 1 && 1 === strlen( end( $groups ) ) ) { $last = array_pop( $groups ); $groups[ count( $groups ) - 1 ] .= $last; }
		$out = $head . ' ' . implode( ' ', $groups );
	} else {
		return trim( (string) $raw );
	}
	return "\u{2068}" . str_replace(
		array('0','1','2','3','4','5','6','7','8','9'),
		array('۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'),
		$out
	) . "\u{2069}";
}
/* ---------- شماره‌ها به تفکیک محل نمایش ---------- */
function tk_phones_for( $where ) {
	$set = get_option( 'tk_settings', array() );
	$out = array();
	$main = isset( $set['phone'] ) ? trim( (string) $set['phone'] ) : '';
	if ( '' !== $main ) { $out[] = $main; }
	foreach ( ( isset( $set['extra_phones'] ) && is_array( $set['extra_phones'] ) ? $set['extra_phones'] : array() ) as $ep ) {
		$num = isset( $ep['num'] ) ? trim( (string) $ep['num'] ) : '';
		if ( '' === $num ) { continue; }
		$sc = isset( $ep['scope'] ) ? $ep['scope'] : 'all';
		if ( 'all' === $sc || $sc === $where ) { $out[] = $num; }
	}
	return array_values( array_unique( $out ) );
}
function tk_phones_str( $where, $sep = '  |  ' ) {
	return implode( $sep, array_map( 'tk_pretty_phone', tk_phones_for( $where ) ) );
}