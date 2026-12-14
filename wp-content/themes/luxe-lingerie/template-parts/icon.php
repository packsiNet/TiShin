<?php
defined( 'ABSPATH' ) || exit;

$paths = array(
	'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
	'search'  => '<circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 4 4"/>',
	'account' => '<circle cx="12" cy="8" r="3"/><path d="M5 20v-2a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v2"/>',
	'bag'     => '<path d="M6 8h12l2 12H4L6 8Zm3 0V6a3 3 0 0 1 6 0v2"/>',
	'arrow'   => '<path d="M4 12h16m-6-6 6 6-6 6"/>',
	'arrow-up-left' => '<path d="M6 18V6h12M6 6l12 12"/>',
	'down'    => '<path d="m6 9 6 6 6-6"/>',
	'play'    => '<path d="m9 5 11 7-11 7V5Z"/>',
	'heart'   => '<path d="M20 9c0 4-8 9-8 9S4 13 4 9a4 4 0 0 1 8-1 4 4 0 0 1 8 1Z"/>',
	'close'   => '<path d="m6 6 12 12M18 6 6 18"/>',
);
$name = $args['name'] ?? '';
if ( isset( $paths[ $name ] ) ) :
	?>
	<svg class="luxe-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><?php echo $paths[ $name ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed source markup. ?></svg>
	<?php
endif;
