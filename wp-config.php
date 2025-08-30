<?php
define( 'WP_CACHE', true );

/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the web site, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * Localized language
 * * ABSPATH
 *
 * @link https://wordpress.org/support/article/editing-wp-config-php/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'u124034089_9m3u7' );

/** Database username */
define( 'DB_USER', 'u124034089_kIc2h' );

/** Database password */
define( 'DB_PASSWORD', '9LxM7;a^;y2SAkXx' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',          'S}){Zc1np8ZIH{Cb3U12~x>,]mh_/At !uub9b7 #Is(V+hMO@Yk%`)JM-n,X? *' );
define( 'SECURE_AUTH_KEY',   'a3@8B,,iOa2/cR+wga5b~k`i c:!BZIq7D6{&2#@1!9Dq7/rZO2@ZOA,N@g#!l=f' );
define( 'LOGGED_IN_KEY',     '3V7iS?b<uK$O{8)M>X7]$^*}9m}clZWJ1Xo,eF|VJw?sWb%)$>aasU(M<*cV2_sW' );
define( 'NONCE_KEY',         '(`W25dFC_U`G;20?0Ct|<:u!t(wIJz3+Wg47MDVRs{T]N)A>wf<a$EZ]_@@YFDH(' );
define( 'AUTH_SALT',         'PPbNL)Ka{Hbbg.}LD;0oq,w(fa%NuYCkBteU#&-Kmj?NuLk]@eY)=/|WKXp;A^xT' );
define( 'SECURE_AUTH_SALT',  'GH>Q&K*S|u<sJXPD^P@Fwzg0sRJz7nyyNg;$m!{cgQ&trO3!p$S]@OhU[N*+H|{b' );
define( 'LOGGED_IN_SALT',    'A#[Pk!$bUJ+1V$S%Ztws++PA6.^YtBb<`Z/LXY;F2W.;`[YZQX^aE}{c2_~h?NDX' );
define( 'NONCE_SALT',        'op@)}1k>Wu9&,/ua_)jM.ZYbwh6{:54h<`=0L?]EuF#_Dq,:wrgU/i)(>k602##i' );
define( 'WP_CACHE_KEY_SALT', '8-)OS.=3!PR[x=@/rIldtdqMJ;dYb=_korxH;p/`VB&B|y;r(E:fX^H>G,id&@$`' );


/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 */
$table_prefix = 'wp_';


/* Add any custom values between this line and the "stop editing" line. */



/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://wordpress.org/support/article/debugging-in-wordpress/
 */
if ( ! defined( 'WP_DEBUG' ) ) {
	define( 'WP_DEBUG', false );
}

define( 'FS_METHOD', 'direct' );
define( 'COOKIEHASH', '35a68c786176da39e800c99fc05c0605' );
define( 'WP_AUTO_UPDATE_CORE', 'minor' );
define( 'SURECART_ENCRYPTION_KEY', '3V7iS?b<uK$O{8)M>X7]$^*}9m}clZWJ1Xo,eF|VJw?sWb%)$>aasU(M<*cV2_sW' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
