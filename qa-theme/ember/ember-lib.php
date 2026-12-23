<?php
/*
	Ember theme for Question2Answer: icons, colours and the few database queries the theme needs.
	Used by qa-theme.php and by the ember-settings plugin.

	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

if (!defined('EMBER_VERSION')) {
	define('EMBER_VERSION', '1.0.0');
}


require_once QA_INCLUDE_DIR . 'util/string.php';


/**
 * First letter of a name, in capitals.
 */
function ember_initial($text)
{
	$letter = qa_substr(trim($text), 0, 1);

	return function_exists('mb_strtoupper') ? mb_strtoupper($letter, 'UTF-8') : strtoupper($letter);
}


/**
 * Text on one line, cut after a whole word if it is too long.
 */
function ember_one_line($text, $length)
{
	$text = trim((string)preg_replace('/\s+/u', ' ', $text));
	$short = qa_substr($text, 0, $length);

	return $short === $text ? $text : preg_replace('/[\s.,;:]*\S*$/u', '', $short) . '…';
}


/**
 * Settings and their defaults. The theme works without the plugin: an option that was never saved is empty.
 */
function ember_opt($name)
{
	$defaults = array(
		'brand' => 'copper', // key from ember_presets(), or 'custom'
		'custom' => '#96502f',
		'mode' => 'auto', // auto, light or dark
		'font' => 'fira', // fira or system
		'tagline' => '',
		'flame' => '1',
		'sparks' => '1',
		'help' => '1',
		'hot' => '1',
		'tags' => '1',
		'related' => '1',
	);

	$value = (string)qa_opt('ember_' . $name);

	return $value === '' && isset($defaults[$name]) ? $defaults[$name] : $value;
}


/**
 * Theme colours: name and colour. White text is easy to read on every one except gold, which the
 * stylesheet turns into a real gold with dark text; the colour here is for its links.
 */
function ember_presets()
{
	return array(
		'copper' => array('Copper', '#96502f'),
		'gold' => array('Gold', '#7d5c00'),
		'rust' => array('Rust', '#87351f'),
		'plum' => array('Plum', '#8a3b5c'),
		'moss' => array('Moss', '#2f6b3c'),
		'ocean' => array('Ocean', '#1f6284'),
		'slate' => array('Slate', '#4d5a68'),
	);
}


/**
 * The chosen theme colour as a hex code. A custom colour that is too light for white text is darkened
 * until it reads well (contrast of at least 5.5 to 1).
 */
function ember_accent()
{
	$presets = ember_presets();
	$key = ember_opt('brand');

	if ($key !== 'custom') {
		return isset($presets[$key]) ? $presets[$key][1] : $presets['copper'][1];
	}

	$hex = ember_opt('custom');

	return preg_match('/^#[0-9a-f]{6}$/i', $hex) ? ember_readable($hex) : $presets['copper'][1];
}


/**
 * Darken a colour until white text on it is easy to read.
 */
function ember_readable($hex)
{
	$rgb = array(hexdec(substr($hex, 1, 2)), hexdec(substr($hex, 3, 2)), hexdec(substr($hex, 5, 2)));

	for ($i = 0; $i < 60; $i++) {
		$light = 0;
		foreach (array(0.2126, 0.7152, 0.0722) as $n => $weight) {
			$c = $rgb[$n] / 255;
			$light += $weight * ($c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4));
		}
		if (1.05 / ($light + 0.05) >= 5.5) {
			break;
		}
		foreach ($rgb as $n => $c) {
			$rgb[$n] = $c * 0.96;
		}
	}

	return sprintf('#%02x%02x%02x', round($rgb[0]), round($rgb[1]), round($rgb[2]));
}


/**
 * All icons, drawn for this theme on a 24 x 24 grid as one stroked path each.
 */
function ember_icon_paths()
{
	return array(
		// Interface
		'ui-home' => 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
		'ui-help' => 'M20 5H4v12h4v3l4-3h8zM9.8 9.3a2.2 2.2 0 1 1 3 2.1c-.6.3-.8.6-.8 1.2M12 14.5v.1',
		'ui-grid' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
		'ui-user' => 'M12 4a4 4 0 1 0 0 8 4 4 0 0 0 0-8M4 21c0-4 3.5-6 8-6s8 2 8 6',
		'ui-search' => 'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14M20 20l-4-4',
		'ui-bell' => 'M6 10a6 6 0 0 1 12 0c0 6 2 7 2 7H4s2-1 2-7M10 20.5h4',
		'ui-plus' => 'M12 5v14M5 12h14',
		'ui-check' => 'M5 12.5l4.5 4.5L19 7.5',
		'ui-up' => 'M6 14.5l6-6 6 6',
		'ui-down' => 'M6 9.5l6 6 6-6',
		'ui-moon' => 'M19.5 14.5A8 8 0 0 1 9.5 4.5a8 8 0 1 0 10 10',
		'ui-menu' => 'M4 7h16M4 12h16M4 17h16',
		'ui-close' => 'M6 6l12 12M18 6L6 18',
		'ui-tag' => 'M4 4h7l9 9-7 7-9-9zM8.2 8.2v.1',
		'ui-people' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7M2.5 20c.5-4 3-6 6.5-6s6 2 6.5 6M16 4.5a3.5 3.5 0 0 1 0 6.5M18 14.500c2 .8 3.200 2.700 3.500 5.500',
		'ui-list' => 'M4 6h16M4 12h16M4 18h10',
		'ui-ask' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M9.6 9.5a2.4 2.4 0 1 1 3.600 2.100c-.8.5-1.200.9-1.200 1.900M12 16.6v.1',
		'ui-fire' => 'M12 3c1 4 5.500 6 5.500 11a5.500 5.500 0 0 1-11 0c0-2 1-3.500 2-4.500.5 1.500 1.200 2 2 2.200C10 8.500 10.500 5.500 12 3z',
		'ui-clock' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M12 7.500V12l3 2',
		'ui-page' => 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
		'ui-reply' => 'M9 7L4 12l5 5M4 12h9a7 7 0 0 1 7 6',
		'ui-go' => 'M9 6l6 6-6 6',
		'ui-star' => 'M12 4l2.5 5.2 5.5.8-4 4 1 5.7-5-2.7-5 2.7 1-5.7-4-4 5.5-.8z',

		'ui-sun' => 'M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8M12 2.5v2M12 19.5v2M2.5 12h2M19.5 12h2M5.3 5.3l1.4 1.4M17.3 17.3l1.4 1.4M5.3 18.7l1.4-1.4M17.3 6.7l1.4-1.4',

		// Categories
		'code' => 'M8 7l-5 5 5 5M16 7l5 5-5 5M13.5 5l-3 14',
		'database' => 'M12 3.5c4.5 0 7.5 1.2 7.5 3s-3 3-7.5 3-7.5-1.2-7.5-3 3-3 7.5-3M4.5 6.5v11c0 1.8 3 3 7.5 3s7.5-1.2 7.5-3v-11M4.5 12c0 1.8 3 3 7.5 3s7.5-1.2 7.5-3',
		'server' => 'M4 4h16v7H4zM4 13h16v7H4zM8 7.5v.1M8 16.5v.1',
		'window' => 'M4 4h16v16H4zM4 9.5h16M10 9.5V20',
		'terminal' => 'M3 5h18v14H3zM7 9l3 3-3 3M12.5 15H17',
		'branch' => 'M6 3v12M6 15a3 3 0 1 0 0 6 3 3 0 0 0 0-6M18 3a3 3 0 1 0 0 6 3 3 0 0 0 0-6M18 9c0 5-5 5-9 7',
		'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
		'flask' => 'M9 3h6M10 3v6l-5 9a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-9V3M7.5 15h9',
		'phone' => 'M7 3h10v18H7zM11 18h2',
		'laptop' => 'M5 5h14v10H5zM2.5 19h19',
		'pencil' => 'M4 20l4-1L19 8l-3-3L5 16zM14 7l3 3',
		'mail' => 'M3 6h18v12H3zM3 7l9 7 9-7',
		'cloud' => 'M7 18a4 4 0 0 1-.5-8A6 6 0 0 1 18 9a4.5 4.5 0 0 1-.5 9z',
		'briefcase' => 'M4 8h16v11H4zM9 8V5h6v3M4 13h16',
		'chart' => 'M4 4v16h16M8 16v-4M12.5 16V8M17 16v-6',
		'chip' => 'M7 7h10v10H7zM10 3.5V7M14 3.5V7M10 17v3.5M14 17v3.5M3.5 10H7M3.5 14H7M17 10h3.5M17 14h3.5',
		'globe' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M3 12h18M12 3c3 3 3.5 6 3.5 9s-.5 6-3.5 9c-3-3-3.5-6-3.5-9S9 6 12 3',
		'book' => 'M12 6c-2-1.5-5-2-8-2v14c3 0 6 .5 8 2 2-1.5 5-2 8-2V4c-3 0-6 .5-8 2zM12 6v14',
		'school' => 'M12 4L2 9l10 5 10-5zM6 11.5V17c3.5 2.5 8.5 2.5 12 0v-5.5M22 9v5',
		'calculator' => 'M6 3h12v18H6zM9 7h6M9 12v.1M12 12v.1M15 12v.1M9 16v.1M12 16v.1M15 16v.1',
		'atom' => 'M12 11.5v1M12 8c5.5 0 9 1.8 9 4s-3.5 4-9 4-9-1.8-9-4 3.5-4 9-4M8.5 10c2.8-4.8 6-6.9 7.9-5.8s1.6 5-1.1 9.8-6 6.9-7.9 5.8-1.7-5 1.1-9.8',
		'leaf' => 'M5 19c0-9 5-14 15-14 0 10-5 14-11 14-2 0-3-1-3-1M5 20c2-5 5-8 9-10',
		'heart' => 'M12 20C6 16 3.5 12.5 3.5 9A4.5 4.5 0 0 1 12 7a4.5 4.5 0 0 1 8.5 2c0 3.5-2.5 7-8.5 11z',
		'pulse' => 'M3 12h4l2.5-6 4.5 12 2.5-6H21',
		'food' => 'M7 3v7M4 3v4a3 3 0 0 0 6 0V3M7 10v11M17 21v-7M17 14c-2.5 0-3-2-3-5 0-4 2-6 3-6z',
		'cup' => 'M5 8h12v7a4 4 0 0 1-4 4H9a4 4 0 0 1-4-4zM17 10h1.5a2.5 2.5 0 0 1 0 5H17M9 2.5V5M13 2.5V5',
		'home' => 'M4 11l8-7 8 7v9H4zM10 20v-6h4v6',
		'tools' => 'M14.5 6.5a4.5 4.5 0 0 1 5.7-2.8L17 7l.5 2 2 .5 3-3c.6 3-1.6 5.5-4.5 5.5-.8 0-1.5-.2-2-.5L7 20.5 3.5 17l9-9c-.3-.5.5-1.2 2-1.5',
		'car' => 'M4 16v-4l2-6h12l2 6v4zM4 12h16M6 16v2.5M18 16v2.5M7.5 14v.1M16.5 14v.1',
		'plane' => 'M12 3c1.2 0 1.7 1.5 1.7 3v3.5L21 14v2l-7.3-2v4l2.3 1.5V21l-4-1-4 1v-1.5l2.3-1.5v-4L3 16v-2l7.3-4.5V6c0-1.5.5-3 1.7-3z',
		'map' => 'M9 5L3 7.5V19l6-2.5 6 2.5 6-2.5V5l-6 2.5zM9 5v11.5M15 7.5V19',
		'pin' => 'M12 21c-5-5-7-8-7-11a7 7 0 0 1 14 0c0 3-2 6-7 11zM12 7.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5',
		'money' => 'M3 6h18v12H3zM12 9.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M6 9v.1M18 15v.1',
		'cart' => 'M3 4h2.5L8 15h10l2.5-8H6.5M9 19.5v.1M17 19.5v.1',
		'scale' => 'M12 4v16M8 20h8M5 7h14M5 7l-3 7h6zM19 7l-3 7h6z',
		'camera' => 'M4 8h4l1.5-3h5L16 8h4v11H4zM12 10a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7',
		'music' => 'M9 18V5l11-2v13M6.5 15.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M17.5 13.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5',
		'film' => 'M3 5h18v14H3zM8 5v14M16 5v14M3 12h18',
		'game' => 'M7 7h10a5 5 0 0 1 4.5 7l-1 3a2 2 0 0 1-3.5.5L15 15H9l-2 2.5a2 2 0 0 1-3.5-.5l-1-3A5 5 0 0 1 7 7zM8 9.5v3M6.5 11h3M16 11v.1',
		'ball' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M12 8l4 3-1.5 4.5h-5L8 11zM12 3v5M20.5 9.5L16 11M17.5 19l-3-3.5M6.5 19l3-3.5M3.5 9.5L8 11',
		'dumbbell' => 'M7 6v12M17 6v12M4 9v6M20 9v6M7 12h10',
		'paw' => 'M12 12c-3 0-5.5 3-5.5 5.5 0 3 3 2.5 5.5 2.5s5.5.5 5.5-2.5C17.5 15 15 12 12 12M5 9.5v2M9.5 5v2.5M14.5 5v2.5M19 9.5v2',
		'baby' => 'M12 4a8 8 0 1 0 0 16 8 8 0 0 0 0-16M9 11v.1M15 11v.1M9.5 14.5c1.5 1.5 3.5 1.5 5 0M12 4c-1.5 1-1 2.5.5 2.5',
		'people' => 'M9 5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7M2.5 20c0-3.5 2.5-5 6.5-5s6.5 1.5 6.5 5M16 5.3a3.5 3.5 0 0 1 0 6.4M18 15.3c2.3.6 3.5 2.2 3.5 4.7',
		'chat' => 'M4 5h16v11h-8l-4 4v-4H4zM8 9h8M8 12.5h5',
		'language' => 'M3 6h10M8 3.5V6M11 6c-1 4-4 7-7.5 8.5M5.5 9c1 2.5 3.5 4.5 6 5.5M12.5 20.5L17 10l4.5 10.5M14 17h6',
		'flag' => 'M5 21V4M5 5h13l-2.5 4L18 13H5',
		'news' => 'M4 5h13v14H6a2 2 0 0 1-2-2zM17 9h3v8a2 2 0 0 1-2 2M7.5 9h6M7.5 12.5h6M7.5 16h4',
		'calendar' => 'M4 6h16v14H4zM4 10.5h16M8 3.5V8M16 3.5V8',
		'bulb' => 'M9 17c0-2-3-3.5-3-7a6 6 0 0 1 12 0c0 3.5-3 5-3 7zM9.5 20.5h5',
		'gear' => 'M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.2 2.2M16.2 16.2l2.2 2.2M5.6 18.4l2.2-2.2M16.2 7.8l2.2-2.2',
		'key' => 'M8 10a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9M11.5 11.5L20 3M16 7l3 3',
		'link' => 'M10 14a4 4 0 0 0 6 0l3-3a4.2 4.2 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4.2 4.2 0 0 0 6 6l1-1',
		'palette' => 'M12 3a9 9 0 1 0 0 18c2 0 2-1.5 1.5-2.5-.7-1.5.3-3 2-3H18a3 3 0 0 0 3-3C21 7 17 3 12 3M7.5 12v.1M9.5 8v.1M14.5 8v.1',
		'star' => 'M12 4l2.5 5.2 5.5.8-4 4 1 5.7-5-2.7-5 2.7 1-5.7-4-4 5.5-.8z',
	);
}


/**
 * Words in a category name that suggest an icon. The first match wins, so more exact words come first.
 */
function ember_icon_words()
{
	return array(
		'branch' => 'git github gitlab version',
		'database' => 'database databases sql mysql mariadb postgres postgresql mongodb redis oracle data',
		'phone' => 'mobile phone phones android ios iphone app apps',
		'window' => 'front frontend css html browser browsers wordpress theme themes',
		'cloud' => 'hosting cloud aws azure devops deployment domain domains',
		'server' => 'server servers backend nginx apache linux network networking',
		'terminal' => 'terminal shell bash command windows unix',
		'mail' => 'email emails mail smtp newsletter',
		'shield' => 'security privacy safety insurance password passwords',
		'flask' => 'testing test tests lab chemistry experiment',
		'chip' => 'ai machine hardware electronics robotics computer computers technology tech',
		'code' => 'php code coding programming python java javascript ruby developer development software api laravel react',
		'palette' => 'design art arts crafts drawing painting',
		'pencil' => 'writing editing blog blogging content homework',
		'briefcase' => 'career careers job jobs work business office startup',
		'chart' => 'marketing analytics statistics seo stats economics sales',
		'money' => 'finance money bank banking investing tax taxes crypto budget',
		'cart' => 'shop shopping store ecommerce products buy',
		'scale' => 'law legal politics government rights',
		'school' => 'education school university college exam exams students courses',
		'calculator' => 'math maths mathematics accounting algebra',
		'atom' => 'science physics space astronomy',
		'leaf' => 'nature garden gardening environment plants biology farming agriculture',
		'pulse' => 'health medical medicine doctor fitness wellness',
		'dumbbell' => 'gym exercise workout',
		'heart' => 'love relationship relationships dating marriage charity',
		'food' => 'food cooking recipe recipes restaurant restaurants',
		'cup' => 'coffee tea drink drinks lounge',
		'tools' => 'repair tools diy maintenance construction plumbing',
		'home' => 'home house property estate furniture',
		'car' => 'car cars auto vehicle vehicles driving motorcycle transport',
		'plane' => 'travel flights holiday holidays vacation tourism visa',
		'pin' => 'local places city cities location',
		'map' => 'geography maps countries',
		'book' => 'book books reading literature history religion philosophy docs documentation tutorials',
		'camera' => 'photo photos photography camera',
		'music' => 'music audio songs guitar piano',
		'film' => 'movie movies film films tv video entertainment',
		'game' => 'game games gaming xbox playstation nintendo',
		'ball' => 'sport sports football soccer cricket basketball tennis',
		'paw' => 'pet pets animal animals dog dogs cat cats',
		'baby' => 'baby babies parenting kids children pregnancy',
		'people' => 'people society family community social culture',
		'language' => 'language languages english spanish grammar translation',
		'news' => 'news announcements media',
		'calendar' => 'event events schedule',
		'chat' => 'general other misc off discussion feedback support help',
		'globe' => 'web website websites internet world',
		'gear' => 'settings configuration engineering tooling plugins plugin',
		'bulb' => 'ideas idea tips suggestions',
	);
}


/**
 * Pick an icon from the words in a category name, or null if nothing fits.
 */
function ember_match_icon($title)
{
	$words = preg_split('/[^\p{L}\p{N}]+/u', qa_strtolower($title), -1, PREG_SPLIT_NO_EMPTY);

	foreach (ember_icon_words() as $icon => $list) {
		if (is_array($words) && array_intersect($words, explode(' ', $list))) {
			return $icon;
		}
	}

	return null;
}


/**
 * Icon as inline SVG. Paired tags only, because Q2A's output() removes the slash from <path/>.
 */
function ember_svg($name, $class = '')
{
	$paths = ember_icon_paths();
	if (!isset($paths[$name])) {
		return '';
	}

	return '<svg class="em-i' . ($class === '' ? '' : ' ' . $class) . '" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $paths[$name] . '"></path></svg>';
}


/**
 * All categories in the admin's order: id => title, url, icon, count, parent.
 */
function ember_categories()
{
	static $categories = null;

	if ($categories !== null) {
		return $categories;
	}

	$categories = array();

	if (!qa_using_categories()) {
		return $categories;
	}

	$rows = qa_db_read_all_assoc(qa_db_query_sub(
		'SELECT c.categoryid, c.parentid, c.title, c.content, c.qcount, c.backpath, m.content AS icon FROM ^categories c' .
		' LEFT JOIN ^categorymetas m ON m.categoryid=c.categoryid AND m.title=$ ORDER BY c.position LIMIT 1000',
		'ember_icon'
	));
	$paths = ember_icon_paths();

	foreach ($rows as $row) {
		$icon = (string)$row['icon'];
		if ($icon !== 'letter' && !isset($paths[$icon])) {
			$icon = ember_match_icon($row['title']);
		}

		$categories[$row['categoryid']] = array(
			'id' => $row['categoryid'],
			'parent' => $row['parentid'],
			'title' => $row['title'],
			'about' => (string)$row['content'],
			'count' => (int)$row['qcount'],
			'icon' => $icon,
			'chosen' => (string)$row['icon'],
			'url' => qa_path_html('questions/' . implode('/', array_reverse(explode('/', $row['backpath'])))),
		);
	}

	return $categories;
}


/**
 * The most used tags (tag => number of questions), read once per page.
 */
function ember_popular_tags()
{
	static $tags = null;

	if ($tags === null) {
		$tags = qa_using_tags() ? qa_db_single_select(qa_db_popular_tags_selectspec(0, 10)) : array();
	}

	return $tags;
}


/**
 * Answers and best answers for some users: id => aposts, aselecteds.
 */
function ember_answer_counts($userids)
{
	if (!count($userids)) {
		return array();
	}

	return qa_db_read_all_assoc(qa_db_query_sub('SELECT userid, aposts, aselecteds FROM ^userpoints WHERE userid IN ($)', $userids), 'userid');
}


/**
 * The theme's mark, shown in front of a site name that is plain text.
 */
function ember_flame()
{
	return '<svg class="em-flame" viewBox="0 0 46 46" aria-hidden="true"><path d="M4 4h38v30H25l-10 9v-9H4z"></path>' .
		'<path d="M23 10c1 5 7 6.5 7 12.5a7 7 0 0 1-14 0c0-3 1.5-4.8 3-6 .3 2 1.2 2.8 2.2 3C20.5 16.5 21 13 23 10z"></path></svg>';
}


/**
 * Small squares that get denser towards the end of the band. Always the same ones.
 */
function ember_sparks()
{
	$html = '';
	$seed = 7;
	$next = function () use (&$seed) {
		$seed = ($seed * 16807) % 2147483647;
		return $seed / 2147483647;
	};

	for ($x = 0; $x < 27; $x++) {
		for ($y = 0; $y < 6; $y++) {
			$heat = $x / 27 * (.35 + $y / 7);
			if ($next() < $heat * .8) {
				$sizes = array(6, 9, 13);
				$size = $sizes[(int)($next() * 3)];
				$html .= '<rect x="' . ($x * 16 + 8) . '" y="' . ($y * 16 - 2) . '" width="' . $size . '" height="' . $size . '" fill="' . ($next() < .5 ? '#fff' : '#ffcf8a') .
					'" opacity="' . number_format(.06 + $heat * $next() * .32, 2, '.', '') . '"></rect>';
			}
		}
	}

	return '<svg class="em-sparks" viewBox="0 0 440 92" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">' . $html . '</svg>';
}


/**
 * A category as a small link with its icon.
 */
function ember_category_label($category)
{
	return '<a class="em-cat" href="' . $category['url'] . '">' . ember_category_icon($category) . qa_html($category['title']) . '</a>';
}


/**
 * A category's icon, or its first letter when no icon fits.
 */
function ember_category_icon($category)
{
	if ($category['icon'] && $category['icon'] !== 'letter') {
		return ember_svg($category['icon']);
	}

	return '<span class="em-i em-letter" aria-hidden="true">' . qa_html(ember_initial($category['title'])) . '</span>';
}


