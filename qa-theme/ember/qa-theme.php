<?php
/*
	Ember theme for Question2Answer

	A slim bar and a coloured band on top, a plain list with the numbers first, one main colour.
	Settings live in the companion plugin, ember-settings; without it the theme uses its defaults.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

require_once __DIR__ . '/ember-lib.php';

class qa_html_theme extends qa_html_theme_base
{
	protected $theme = 'ember';
	protected $ranking_block_layout = true;

	protected $em_words;
	protected $em_person = false; // details for the top of user pages

	// Pages that are one list of questions
	protected $em_lists = array('qa', 'questions', 'hot', 'unanswered', 'activity', 'tag', 'search', 'user-questions', 'user-answers', 'user-activity');


	// ---- Setup ----

	public function initialize()
	{
		parent::initialize();

		if (!is_array($this->content)) // refreshing part of a page
			return;

		$brand = ember_opt('brand');
		$presets = ember_presets();
		if ($brand !== 'custom' && !isset($presets[$brand]))
			$brand = 'copper';

		$this->content['html_tags'] = (isset($this->content['html_tags']) ? $this->content['html_tags'] : '') .
			($this->isRTL ? ' dir="rtl"' : '') . ' data-mode="' . (ember_opt('mode') === 'dark' ? 'dark' : 'light') . '" data-color="' . $brand . '"' .
			($brand === 'copper' ? '' : ' style="--base:' . ember_accent() . '"');

		// the home page has no sort links of its own
		if ($this->template === 'qa' && empty($this->content['navigation']['sub'])) {
			require_once QA_INCLUDE_DIR . 'app/q-list.php';
			$slugs = array();
			$categories = ember_categories();
			foreach ($this->em_category_ids() as $id) {
				if (isset($categories[$id]))
					$slugs = explode('/', $this->em_category_path($id));
			}
			if (!count($slugs) || QA_ALLOW_UNINDEXED_QUERIES) // sorting one category is switched off on big sites
				$this->content['navigation']['sub'] = qa_qs_sub_navigation('recent', $slugs);
		}
	}

	/**
	 * A phrase from the theme's language file, as HTML. ^ (or ^1, ^2) is replaced by the HTML given.
	 */
	protected function em_t($key, $first = '', $second = '')
	{
		if (!isset($this->em_words)) {
			$this->em_words = require __DIR__ . '/lang/ember-lang-default.php';
			$code = preg_replace('/[^A-Za-z0-9-]/', '', (string)qa_opt('site_language'));
			$file = __DIR__ . '/lang/ember-lang-' . $code . '.php';
			if ($code !== '' && $code !== 'default' && is_file($file))
				$this->em_words = array_merge($this->em_words, (array)(require $file));
		}

		return strtr(qa_html($this->em_words[$key]), array('^1' => $first, '^2' => $second, '^' => $first));
	}

	protected function em_number($n)
	{
		return qa_html(qa_format_number((int)$n));
	}

	protected function em_capture($method, ...$args)
	{
		ob_start();
		$this->$method(...$args);

		return trim(ob_get_clean());
	}

	protected function em_category_ids()
	{
		return isset($this->content['categoryids']) ? array_filter((array)$this->content['categoryids']) : array();
	}

	protected function em_category_path($id)
	{
		$row = qa_db_read_one_value(qa_db_query_sub('SELECT backpath FROM ^categories WHERE categoryid=#', $id), true);

		return implode('/', array_reverse(explode('/', (string)$row)));
	}

	/**
	 * The category a list page is about, or null.
	 */
	protected function em_list_category()
	{
		if (!in_array($this->template, array('qa', 'questions', 'hot', 'unanswered', 'activity')))
			return null;

		$ids = $this->em_category_ids();
		$categories = ember_categories();

		return count($ids) && isset($categories[end($ids)]) ? $categories[end($ids)] : null;
	}

	protected function em_is_home()
	{
		return $this->template === 'qa' && !count($this->em_category_ids());
	}

	protected function em_can_ask()
	{
		return isset($this->content['navigation']['main']['ask']['url']) ? $this->content['navigation']['main']['ask'] : null;
	}

	/**
	 * "3 questions" and the like, from Q2A's own language files.
	 */
	protected function em_count($n, $word)
	{
		return $n == 1 ? qa_lang_html_sub('main/1_' . $word, '1', '1') : qa_lang_html_sub('main/x_' . $word . 's', $this->em_number($n));
	}

	protected function em_is_list()
	{
		return in_array($this->template, $this->em_lists) && isset($this->content['q_list']);
	}

	/**
	 * "3 hours ago" from a post, with whatever the language puts around it.
	 */
	protected function em_when($post)
	{
		if (!isset($post['when']['data']))
			return '';

		return (isset($post['when']['prefix']) ? $post['when']['prefix'] : '') . $post['when']['data'] . (isset($post['when']['suffix']) ? $post['when']['suffix'] : '');
	}


	// ---- Head ----

	public function head_metas()
	{
		$this->output(
			'<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>',
			'<meta name="theme-color" content="#242120"/>'
		);
		parent::head_metas();

		// before the stylesheet, so a visitor's own choice never flashes
		$this->output('<script>(function(r,d){var m;try{m=localStorage.getItem("ember-mode")}catch(e){}' .
			'if(!m&&d=="auto"&&matchMedia("(prefers-color-scheme:dark)").matches)m="dark";' .
			'if(m=="dark"||m=="light")r.dataset.mode=m})(document.documentElement,' . qa_js(ember_opt('mode')) . ')</script>');
	}

	public function head_css()
	{
		$this->em_font();
		parent::head_css();
	}

	public function css_name()
	{
		return 'qa-styles.css?' . EMBER_VERSION;
	}

	/**
	 * Fira Sans from the theme's fonts folder if the files are there, otherwise from Google Fonts.
	 */
	protected function em_font()
	{
		if (ember_opt('font') !== 'fira')
			return;

		$files = array();
		foreach (array(400, 500, 600) as $weight) {
			foreach (glob(__DIR__ . '/fonts/fira-sans*-' . $weight . '.woff2') ?: array() as $file)
				$files[] = array($weight, $file);
		}

		if (count($files)) {
			$css = '';
			foreach ($files as $file) {
				$css .= '@font-face{font-family:"Fira Sans";font-weight:' . $file[0] . ';font-display:swap;src:url(' .
					$this->rooturl . 'fonts/' . rawurlencode(basename($file[1])) . ') format("woff2")}';
			}
			$this->output('<style>' . $css . '</style>');
		} else {
			$this->output(
				'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>',
				'<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fira+Mono&amp;family=Fira+Sans:wght@400;500;600&amp;display=swap"/>'
			);
		}
	}

	public function head_script()
	{
		parent::head_script();
		$this->output('<script src="' . $this->rooturl . 'js/ember.js?' . EMBER_VERSION . '" defer></script>');
	}


	// ---- Page layout ----

	public function body_content()
	{
		$this->output('<a class="em-skip" href="#em-main">' . $this->em_t('skip') . '</a>');
		$this->body_prefix();
		$this->notices();
		$this->widgets('full', 'top');
		$this->header();
		$this->em_band();

		$extratags = isset($this->content['wrapper_tags']) ? $this->content['wrapper_tags'] : '';
		$narrow = in_array($this->template, array('login', 'register', 'forgot', 'reset', 'confirm', 'feedback', 'message', 'unsubscribe'));
		$rail = $narrow || $this->template === 'admin' ? '' : $this->em_capture('sidepanel');

		$this->output('<div class="qa-body-wrapper em-w em-app"' . $extratags . '>', '');
		$this->em_side();
		$this->output('<main class="em-page' . ($narrow ? ' em-narrow' : '') . '" id="em-main" tabindex="-1" data-copy="' . $this->em_t('copy') . '" data-copied="' . $this->em_t('copied') . '">');
		$this->widgets('full', 'high');

		$question = $this->template === 'question' && isset($this->content['q_view']);
		if ($question)
			$this->em_cap_question($this->content['q_view']);

		$this->output('<div class="em-cols' . ($rail === '' || in_array($this->template, array('categories', 'tags')) ? ' em-single' : '') . '">');
		$this->main();
		if ($rail !== '')
			$this->output_raw($rail);
		$this->output('</div>');
		$this->widgets('full', 'low');
		$this->output('</main>', '</div> <!-- END body-wrapper -->');

		$this->footer();
		$this->body_suffix();
	}

	public function main()
	{
		$content = $this->content;
		$hidden = !empty($content['hidden']) ? ' qa-main-hidden' : '';
		$list = $this->em_is_list();

		$this->output('<div class="qa-main' . $hidden . '">');
		$this->widgets('main', 'top');
		$this->em_cap();
		$this->page_title_error();

		if ($list)
			$this->em_controls();
		elseif (!empty($content['navigation']['sub'])) {
			$this->output('<div class="em-tabs">');
			$this->nav('sub');
			$this->output('</div>');
		}
		$this->widgets('main', 'high');

		$this->main_parts($content);
		if ($list && empty($content['q_list']['qs']) && $this->em_is_home()) // elsewhere the title says it
			$this->output('<p class="em-empty">' . (isset($content['title']) ? $content['title'] : '') . '</p>');

		$this->widgets('main', 'low');
		$this->page_links();
		$this->suggest_next();
		$this->widgets('main', 'bottom');
		$this->output('</div> <!-- END qa-main -->', '');
	}

	/**
	 * The title is shown by em_cap(), so only messages are left here.
	 */
	public function page_title_error()
	{
		if (isset($this->content['success']))
			$this->success($this->content['success']);
		if (isset($this->content['error']))
			$this->error($this->content['error']);
	}

	public function main_part($key, $part)
	{
		if ($this->template === 'categories' && $key === 'nav_list' && count(ember_categories()))
			$this->em_all_categories();
		else
			parent::main_part($key, $part);
	}


	// ---- Header: a slim bar that stays, and a coloured band that scrolls away ----

	public function header()
	{
		$menu = $this->em_t('show_menu');
		$this->output('<header class="qa-header">', '<div class="em-w em-bar">', '<div class="em-lead">',
			'<button type="button" class="em-ico em-menu" data-em-side aria-controls="em-side" aria-expanded="false" aria-label="' . $menu . '">' . ember_svg('ui-menu') . '</button>');
		$this->logo();
		$this->output('</div>');
		$this->search();
		$this->em_tools();
		$this->output('</div>', '</header> <!-- END qa-header -->', '');
	}

	/**
	 * The site's logo picture, or its name with the theme's flame in front.
	 */
	public function logo()
	{
		$flame = strpos($this->content['logo'], '<img') === false && ember_opt('flame') ? ember_flame() : '';
		$this->output('<div class="qa-logo">' . $flame, $this->content['logo'], '</div>');
	}

	protected function em_band()
	{
		$tagline = ember_opt('tagline') === '' ? ember_one_line((string)qa_opt('home_description'), 90) : trim(ember_opt('tagline'));
		$home = $this->em_is_home();

		$this->output('<div class="em-band' . ($home ? ' em-home' : '') . '">', '<div class="em-w">', '<div>');
		$this->logo();
		if ($home && $tagline !== '')
			$this->output('<p>' . qa_html($tagline) . '</p>');
		$this->output('</div>');
		if (ember_opt('sparks'))
			$this->output(ember_sparks());
		$this->output('</div>', '</div>');
	}

	/**
	 * Right side of the bar: ask (once the page's own button has scrolled away), updates, account.
	 */
	protected function em_tools()
	{
		$user = $this->content['navigation']['user'];
		$logged = qa_is_logged_in();
		$ask = $this->em_can_ask();

		$this->output('<div class="em-tools">');

		if ($ask && $this->template !== 'ask') {
			$label = $this->em_t('ask_a_question');
			$this->output('<a class="em-btn em-ask" href="' . $ask['url'] . '" aria-label="' . $label . '">' . ember_svg('ui-plus') . '<span>' . $label . '</span></a>');
		}
		if (isset($user['updates']))
			$this->output('<a class="em-ico em-bell" href="' . $user['updates']['url'] . '" aria-label="' . $user['updates']['label'] . '" title="' . $user['updates']['label'] . '">' . ember_svg('ui-bell') . '</a>');
		if (isset($user['login']['url']))
			$this->output('<a class="em-login" href="' . $user['login']['url'] . '">' . $user['login']['label'] . '</a>');

		$label = $this->em_t($logged ? 'your_account' : 'menu');
		$links = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();

		$this->output('<div class="em-has-pop">',
			'<button type="button" class="em-me" data-em-open="em-menu" aria-expanded="false" aria-controls="em-menu" aria-label="' . $label . '" title="' . $label . '">' .
			($logged ? $this->em_face($this->em_me(), 28, false) . (QA_FINAL_EXTERNAL_USERS ? '' : '<small>' . $this->em_number(qa_get_logged_in_points()) . '</small>') : '<span class="em-ico">' . ember_svg('ui-user') . '</span>') . '</button>',
			'<div class="em-pop" id="em-menu" hidden>');
		$this->nav_user_search_menu(isset($links['admin']) ? array('admin' => $links['admin']) : array());
		$this->output('</div>', '</div>', '</div>');
	}

	/**
	 * Account links, with the profile first. Goes through nav('user') so plugins can still change it.
	 */
	protected function nav_user_search_menu($admin)
	{
		$first = array();
		if (qa_is_logged_in() && !QA_FINAL_EXTERNAL_USERS)
			$first['profile'] = array('url' => qa_path_html('user/' . qa_get_logged_in_handle()), 'label' => $this->em_t('my_profile'));

		$this->content['navigation']['user'] = $first + $admin + $this->content['navigation']['user'];
		$this->nav('user');
	}

	public function logged_in()
	{
		if (!qa_is_logged_in())
			return;

		parent::logged_in();
		$points = (int)qa_get_logged_in_points();
		$this->output('<div class="em-points">' . ($points == 1 ? qa_lang_html_sub('main/1_point', '1', '1') : qa_lang_html_sub('main/x_points', $this->em_number($points))) . '</div>');
	}

	public function search()
	{
		$ask = $this->em_can_ask();
		$this->output('<div class="qa-search"' . ($ask ? ' data-ask="' . $ask['url'] . '" data-ask-label="' . $this->em_t('ask_this', '^') . '"' : '') . '>');
		$this->output('<form ' . $this->content['search']['form_tags'] . ' role="search">', isset($this->content['search']['form_extra']) ? $this->content['search']['form_extra'] : '');
		$this->search_field($this->content['search']);
		$this->search_button($this->content['search']);
		$this->output('</form>', '<div class="em-hits" hidden></div>', '</div>');
	}

	public function search_field($search)
	{
		$hint = $this->em_t('search_hint');
		$this->output('<input type="search" ' . $search['field_tags'] . ' value="' . (isset($search['value']) ? $search['value'] : '') .
			'" class="qa-search-field" placeholder="' . $hint . '" aria-label="' . $hint . '" autocomplete="off"/>');
	}

	public function search_button($search)
	{
		$this->output('<button type="submit" class="qa-search-button" aria-label="' . $search['button_label'] . '" title="' . $search['button_label'] . '">' . ember_svg('ui-search') . '</button>');
	}


	// ---- Menu on the left; slides in on phones ----

	protected function em_side()
	{
		$this->output('<nav class="em-side" id="em-side" aria-label="' . $this->em_t('main_menu') . '">', '<div>');
		$this->nav('main');

		$tops = array();
		foreach (ember_categories() as $category) {
			if (!$category['parent'])
				$tops[] = $category;
		}
		if (count($tops)) {
			$here = $this->em_list_category();
			$categories = ember_categories();
			while ($here && $here['parent'] && isset($categories[$here['parent']]))
				$here = $categories[$here['parent']];

			$this->output('<h2>' . qa_lang_html('main/nav_categories') . '</h2>', '<ul>');
			foreach (count($tops) > 10 ? array_slice($tops, 0, 8) : $tops as $category) {
				$this->output('<li><a href="' . $category['url'] . '"' . ($here && $here['id'] == $category['id'] ? ' aria-current="page"' : '') . '>' . ember_category_icon($category) .
					'<span class="em-name">' . qa_html($category['title']) . '</span></a></li>');
			}
			if (isset($this->content['navigation']['main']['categories']['url']) || count($tops) > 10) {
				$this->output('<li><a href="' . qa_path_html('categories') . '"' . ($this->template === 'categories' ? ' aria-current="page"' : '') . '>' . ember_svg('ui-grid') .
					'<span class="em-name">' . $this->em_t('all_categories', count($tops)) . '</span></a></li>');
			}
			$this->output('</ul>');
		}
		$this->output('<button type="button" class="em-mode" data-em-mode><span>' . ember_svg('ui-moon') . $this->em_t('dark_mode') . '</span><span>' . ember_svg('ui-sun') . $this->em_t('light_mode') . '</span></button>',
			'</div>', '</nav>', '<button type="button" class="em-shade" data-em-side aria-label="' . $this->em_t('close_menu') . '" tabindex="-1"></button>');
	}

	/**
	 * Main links get an icon, and "Unanswered" the number waiting. Categories have their own list below.
	 */
	public function nav($navtype, $level = null)
	{
		if ($navtype === 'main' && isset($this->content['navigation']['main'])) {
			$all = $this->content['navigation']['main'];
			$links = $all;
			unset($links['ask'], $links['admin']);
			if (count(ember_categories()))
				unset($links['categories']);

			$icons = array('$' => 'ui-home', 'qa' => 'ui-home', 'activity' => 'ui-clock', 'questions' => 'ui-list', 'hot' => 'ui-fire', 'unanswered' => 'ui-ask', 'tag' => 'ui-tag', 'categories' => 'ui-grid', 'user' => 'ui-people');
			$waiting = (int)qa_opt('cache_unaqcount');

			foreach ($links as $key => $link) {
				if (!isset($link['label']))
					continue;
				$links[$key]['label'] = ember_svg(isset($icons[$key]) ? $icons[$key] : 'ui-page') . '<span class="em-name">' . $link['label'] . '</span>' .
					($key === 'unanswered' && $waiting ? '<span class="em-n em-wait">' . $this->em_number($waiting) . '</span>' : '');
			}

			$this->content['navigation']['main'] = $links;
			parent::nav($navtype, $level);
			$this->content['navigation']['main'] = $all;
			return;
		}

		parent::nav($navtype, $level);
	}


	// ---- Top of the page ----

	/**
	 * Title, with the ask button beside it on lists. Question pages have their own, above both columns.
	 */
	protected function em_cap()
	{
		if ($this->template === 'question' && isset($this->content['q_view']))
			return;

		$category = $this->em_list_category();

		if (preg_match('/^user(-|$)/', $this->template) && $this->em_load_person()) {
			$this->em_cap_person();
			return;
		}

		$this->output('<div class="em-cap">', '<div>');
		if ($category)
			$this->em_cap_category($category);
		else {
			$this->em_heading($this->em_is_home() ? $this->em_t('explore_questions') : (isset($this->content['title']) ? null : $this->content['site_title']));
			$this->em_follow();
		}
		$this->output('</div>');

		$ask = $this->em_can_ask();
		if ($ask && $this->em_is_list())
			$this->output('<a class="em-btn" href="' . $ask['url'] . '">' . $this->em_t('ask_a_question') . '</a>');
		$this->output('</div>');
	}

	protected function em_cap_category($category)
	{
		$categories = ember_categories();
		$parent = $category['parent'] && isset($categories[$category['parent']]) ? $categories[$category['parent']] : null;

		if ($parent)
			$this->output(ember_category_label($parent));
		$this->em_heading(qa_html($category['title']));
		$this->em_follow();
		if ($category['about'] !== '')
			$this->output('<p>' . qa_html($category['about']) . '</p>');

		$children = '';
		foreach ($categories as $child) {
			if ($child['parent'] == $category['id'])
				$children .= ember_category_label($child);
		}
		if ($children !== '')
			$this->output('<div class="em-kids">' . $children . '</div>');
	}

	protected function em_heading($html = null)
	{
		$this->output('<div class="qa-main-heading">', '<h1 dir="auto">');
		if (isset($html))
			$this->output($html);
		else
			$this->title();
		$this->output('</h1>', '</div>');
	}

	/**
	 * The follow (favorite) button, in the form it needs.
	 */
	protected function em_follow()
	{
		if (!isset($this->content['favorite']))
			return;

		$favorite = $this->content['favorite'];
		$this->output('<form ' . $favorite['form_tags'] . '>');
		$this->favorite();
		$this->form_hidden_elements(isset($favorite['form_hidden']) ? $favorite['form_hidden'] : null);
		$this->output('</form>');
	}

	/**
	 * "Closed" is shown as a label under the title, not inside it.
	 */
	public function title()
	{
		$q_view = isset($this->content['q_view']) ? $this->content['q_view'] : null;
		$url = isset($q_view['url']) ? $q_view['url'] : false;

		if (isset($this->content['title']))
			$this->output($url ? '<a href="' . $url . '">' : '', $this->content['title'], $url ? '</a>' : '');
	}

	public function favorite_button($tags, $class)
	{
		if (isset($tags))
			$this->output('<button type="submit" ' . $tags . ' value="1" class="' . $class . '-button">' . ember_svg('ui-star') . '<span>' . $this->em_t($class === 'qa-favorite' ? 'favorite' : 'unfavorite') . '</span></button>');
	}

	protected function em_cap_question($q_view)
	{
		$raw = isset($q_view['raw']) ? $q_view['raw'] : array();
		$categories = ember_categories();
		$when = $this->em_when($q_view);

		$this->output('<header class="em-qh">');
		$this->em_heading();
		$this->output('<div class="em-facts">');
		if (!empty($q_view['closed']['state']))
			$this->output('<span class="em-pill">' . $q_view['closed']['state'] . '</span>');
		if ($when !== '')
			$this->output('<span>' . $this->em_t('asked') . ' <b>' . $when . '</b></span>');
		if (isset($raw['views']) && qa_opt('do_count_q_views'))
			$this->output('<span>' . $this->em_t($raw['views'] == 1 ? 'viewed_once' : 'viewed', '<b>' . $this->em_number($raw['views']) . '</b>') . '</span>');
		if (isset($raw['categoryid'], $categories[$raw['categoryid']]))
			$this->output(ember_category_label($categories[$raw['categoryid']]));
		foreach ($this->em_answers_on_page() as $a_item) {
			if (!empty($a_item['selected']))
				$this->output('<a class="em-solved" href="#a' . (int)$a_item['raw']['postid'] . '">' . ember_svg('ui-check') . $this->em_t('see_best') . '</a>');
		}
		$this->output('</div>', '</header>');
	}

	/**
	 * Account, points and rank of the person a user page is about.
	 */
	protected function em_load_person()
	{
		if (QA_FINAL_EXTERNAL_USERS || !strlen((string)qa_request_part(1)))
			return false;

		$handle = qa_request_part(1);
		list($account, $points, $rank) = qa_db_select_with_pending(
			qa_db_user_account_selectspec($handle, false), qa_db_user_points_selectspec($handle), qa_db_user_rank_selectspec($handle)
		);

		if (!is_array($account) || !isset($account['userid']))
			return false;

		$this->em_person = array('account' => $account, 'points' => is_array($points) ? $points : array(), 'rank' => (int)$rank);

		return true;
	}

	protected function em_cap_person()
	{
		$account = $this->em_person['account'];
		$points = $this->em_person['points'];

		$this->output('<header class="em-person">', $this->em_face($account, 76, false), '<div>');
		$this->em_heading(qa_html($account['handle']));
		$this->output('<p>' . qa_html(qa_user_level_string($account['level'])) . ', ' .
			$this->em_t('member_for', qa_html(qa_time_to_string(max(1, qa_opt('db_time') - $account['created'])))) . '</p>', '</div>', '<div class="em-do">');
		$this->em_follow();
		if (qa_opt('allow_private_messages') && qa_is_logged_in() && qa_get_logged_in_userid() != $account['userid'] && !($account['flags'] & QA_USER_FLAGS_NO_MESSAGES))
			$this->output('<a class="em-btn em-line" href="' . qa_path_html('message/' . $account['handle']) . '">' . $this->em_t('send_message') . '</a>');
		$this->output('</div>', '</header>');

		$stats = array(
			array($this->em_number(isset($points['points']) ? $points['points'] : 0), 'points'),
			array($this->em_person['rank'] ? '#' . $this->em_number($this->em_person['rank']) : '–', 'ranked'),
			array($this->em_number(isset($points['aposts']) ? $points['aposts'] : 0), 'answers'),
			array($this->em_number(isset($points['aselecteds']) ? $points['aselecteds'] : 0), 'best_answers'),
		);
		$this->output('<div class="em-nums">');
		foreach ($stats as $stat)
			$this->output('<span><b>' . $stat[0] . '</b>' . $this->em_t($stat[1]) . '</span>');
		$this->output('</div>');
	}


	// ---- People ----

	protected function em_me()
	{
		$user = qa_get_logged_in_user_cache();
		if (QA_FINAL_EXTERNAL_USERS || !is_array($user))
			return array('handle' => qa_get_logged_in_handle());

		return $user;
	}

	/**
	 * Avatar at a given size: the person's picture, or a square with their initial. $prefix 'o' reads the
	 * other person in activity lists.
	 */
	protected function em_face($raw, $size, $link = true, $prefix = '', $name = null)
	{
		$get = function ($key) use ($raw, $prefix) {
			return isset($raw[$prefix . $key]) ? $raw[$prefix . $key] : null;
		};
		$handle = $get('handle');
		$html = null;

		if (QA_FINAL_EXTERNAL_USERS) {
			if ($get('userid') !== null)
				$html = qa_get_external_avatar_html($get('userid'), $size * 2, false);
		} elseif (strlen((string)$handle))
			$html = qa_get_user_avatar_html($get('flags'), $get('email'), $handle, $get('avatarblobid'), $get('avatarwidth'), $get('avatarheight'), $size * 2);

		$inner = '';
		if (strlen((string)$html) && preg_match('/<img[^>]*>/', $html, $match))
			$inner = str_replace('<img', '<img loading="lazy"', $match[0]);

		return $this->em_circle($inner, strlen((string)$handle) ? $handle : $name, $size, $link && strlen((string)$handle) && !QA_FINAL_EXTERNAL_USERS ? qa_path_html('user/' . $handle) : null);
	}

	protected function em_circle($image, $name, $size, $url = null)
	{
		$name = trim((string)$name);
		$tones = array(45, 100, 155, 235, 325);
		if ($image === '')
			$image = $name === '' ? ember_svg('ui-user') : qa_html(ember_initial($name));

		$tag = $url === null ? 'span' : 'a';

		return '<' . $tag . ' class="em-av" style="--s:' . $size . 'px;--u:' . $tones[abs(crc32($name)) % 5] . '"' . ($url === null ? '' : ' href="' . $url . '" tabindex="-1"') . ' aria-hidden="true">' . $image . '</' . $tag . '>';
	}

	public function avatar($item, $class, $prefix = null)
	{
		if (isset($item['raw']) || isset($item['avatar'])) {
			$raw = isset($item['raw']) && is_array($item['raw']) ? $item['raw'] : array();
			if (isset($raw['fromhandle'])) {
				foreach (array('handle', 'flags', 'email', 'avatarblobid', 'avatarwidth', 'avatarheight') as $key)
					$raw[$key] = isset($raw['from' . $key]) ? $raw['from' . $key] : null;
			}
			$name = isset($item['who']['data']) ? strip_tags($item['who']['data']) : (isset($item['label']) ? strip_tags($item['label']) : '');
			if (isset($raw['handle']) || !isset($item['avatar']))
				$html = $this->em_face($raw, 40, true, '', $name);
			else
				$html = $this->em_circle($item['avatar'], $name, 40);
			$this->output('<span class="' . $class . '-avatar">', $html, '</span>');
		}
	}

	/**
	 * On question pages put the person first: "elena, asked 2 hours ago".
	 */
	public function post_meta($post, $class, $prefix = null, $separator = '<br/>')
	{
		if (in_array($class, array('qa-q-view', 'qa-a-item', 'qa-c-item', 'qa-message'))) {
			$post['meta_order'] = '^who^what^when';
			foreach (array('who', 'who_2') as $key) {
				if (isset($post[$key]['prefix']))
					$post[$key]['prefix'] = '';
			}
		}

		parent::post_meta($post, $class, $prefix, $separator);
	}


	// ---- Question lists ----

	/**
	 * Popular tags on the left, ways to sort on the right.
	 */
	protected function em_controls()
	{
		$tags = in_array($this->template, array('qa', 'questions', 'hot', 'unanswered')) && !$this->em_list_category() ? array_slice(ember_popular_tags(), 0, 6, true) : array();
		$tabs = !empty($this->content['navigation']['sub']);

		if (!$tabs && !count($tags)) {
			$this->output('<div class="em-ctl em-bare"></div>');
			return;
		}

		$this->output('<div class="em-ctl">');
		if (count($tags)) {
			$this->output('<div class="em-quick">');
			foreach ($tags as $tag => $count)
				$this->output('<a class="qa-tag-link" href="' . qa_path_html('tag/' . $tag) . '">' . qa_html($tag) . '</a>');
			$this->output('</div>');
		}
		if ($tabs)
			$this->nav('sub');
		$this->output('</div>');
	}

	public function q_list_item($q_item)
	{
		$raw = isset($q_item['raw']) ? $q_item['raw'] : array();

		if ($this->template === 'admin' || !empty($q_item['form']) || !isset($raw['acount'])) {
			$this->em_plain_item($q_item, $raw);
			return;
		}

		$votes = isset($raw['netvotes']) ? (int)$raw['netvotes'] : 0;
		$this->output('<div class="qa-q-list-item' . rtrim(' ' . (isset($q_item['classes']) ? $q_item['classes'] : '')) . '" ' . (isset($q_item['tags']) ? $q_item['tags'] : '') . '>', '<div class="em-num">');
		if (!empty($q_item['vote_view']))
			$this->output('<b>' . $this->em_number($votes) . ' ' . $this->em_t($votes == 1 ? 'vote' : 'votes') . '</b>');
		$this->em_state($raw);
		if (isset($q_item['views_raw']) || isset($q_item['views'])) {
			$views = isset($raw['views']) ? (int)$raw['views'] : 0;
			$this->output('<span' . ($views >= 10000 ? ' class="em-warm">' . ember_svg('ui-fire') : '>') . $this->em_short($views) . ' ' . $this->em_t($views == 1 ? 'view' : 'views') . '</span>');
		}
		$this->output('</div>', '<div class="em-main">');
		$this->q_item_title($q_item);
		$this->q_item_content($q_item);
		$this->em_item_under($q_item, $raw);
		$this->output('</div>', '</div> <!-- END qa-q-list-item -->', '');
	}

	/**
	 * 14k instead of 14,200, so the column of numbers stays narrow.
	 */
	protected function em_short($n)
	{
		return $n >= 10000 ? qa_html(qa_format_number(round($n / 1000))) . 'k' : $this->em_number($n);
	}

	/**
	 * Number of answers: filled with a tick when solved, outlined when answered, plain when nobody has yet.
	 */
	protected function em_state($raw)
	{
		$n = (int)$raw['acount'];
		$solved = isset($raw['selchildid']);

		$this->output('<span class="em-st' . ($solved ? ' done' : ($n ? '' : ' none')) . '"' . ($solved ? ' title="' . $this->em_t('solved') . '"' : '') . '>' .
			($solved ? ember_svg('ui-check') : '') . $this->em_count($n, 'answer') . '</span>');
	}

	/**
	 * Category, tags and what happened last, with the person first.
	 */
	protected function em_item_under($q_item, $raw)
	{
		$class = 'qa-q-item';
		$categories = ember_categories();

		$this->output('<div class="em-under">');
		if (!empty($q_item['closed']['state']))
			$this->output('<span class="em-pill">' . $q_item['closed']['state'] . '</span>');
		if (isset($raw['categoryid'], $categories[$raw['categoryid']]))
			$this->output(ember_category_label($categories[$raw['categoryid']]));
		$this->post_tags($q_item, $class);

		$other = isset($raw['opostid']) && array_key_exists('ohandle', $raw);
		if (isset($q_item['who']['prefix']))
			$q_item['who']['prefix'] = '';
		$this->output('<span class="em-act">', isset($q_item['who']) ? $this->em_face($raw, 23, true, $other ? 'o' : '', isset($q_item['who']['data']) ? strip_tags($q_item['who']['data']) : null) : '');
		$this->post_meta_who($q_item, $class);
		$this->post_meta_what($q_item, $class);
		$this->post_meta_when($q_item, $class);
		$this->output('</span>');
		$this->post_meta_flags($q_item, $class);
		$this->output('</div>');
	}

	/**
	 * Lists for moderators: the post itself with its buttons.
	 */
	protected function em_plain_item($q_item, $raw)
	{
		$this->output('<div class="qa-q-list-item em-mod' . rtrim(' ' . (isset($q_item['classes']) ? $q_item['classes'] : '')) . '" ' . (isset($q_item['tags']) ? $q_item['tags'] : '') . '>',
			'<div class="em-main qa-q-item-main">');
		$this->q_item_title($q_item);
		$this->q_item_content($q_item);
		$this->em_item_under($q_item, $raw);
		$this->q_item_buttons($q_item);
		$this->output('</div>', '</div> <!-- END qa-q-list-item -->', '');
	}

	public function q_item_title($q_item)
	{
		$this->output('<h2 class="qa-q-item-title" dir="auto"><a href="' . $q_item['url'] . '">' . $q_item['title'] . '</a></h2>');
	}


	// ---- Voting: buttons instead of inputs, so they can hold icons. Also used when a vote is refreshed. ----

	public function post_hover_button($post, $element, $value, $class)
	{
		if (isset($post[$element]))
			$this->output('<button type="submit" ' . $post[$element] . ' value="1" class="' . $class . '-button">' . $this->em_button_face($element) . '</button>');
	}

	public function post_disabled_button($post, $element, $value, $class)
	{
		if (isset($post[$element]))
			$this->output('<button type="submit" ' . $post[$element] . ' value="1" class="' . $class . '-disabled" disabled="disabled">' . $this->em_button_face($element) . '</button>');
	}

	protected function em_button_face($element)
	{
		switch ($element) {
			case 'vote_up_tags':
				return ember_svg('ui-up');
			case 'vote_down_tags':
				return ember_svg('ui-down');
			case 'select_tags':
				return ember_svg('ui-check') . '<span>' . $this->em_t('choose_best') . '</span>';
			case 'unselect_tags':
				return '<span>' . $this->em_t('remove_best') . '</span>';
		}

		return '';
	}


	// ---- Question page ----

	protected function em_answers_on_page()
	{
		return isset($this->content['a_list']['as']) ? $this->content['a_list']['as'] : array();
	}

	public function q_view($q_view)
	{
		if (empty($q_view))
			return;

		$this->output('<div class="qa-q-view em-post' . (!empty($q_view['hidden']) ? ' qa-q-view-hidden' : '') .
			rtrim(' ' . (isset($q_view['classes']) ? $q_view['classes'] : '')) . '"' . rtrim(' ' . (isset($q_view['tags']) ? $q_view['tags'] : '')) . '>');
		$this->em_votes($q_view, true);

		$this->output('<div class="qa-q-view-main">');
		$this->q_view_content($q_view);
		$this->q_view_extra($q_view);
		$this->q_view_follows($q_view);
		$this->q_view_closed($q_view);
		$this->post_tags($q_view, 'qa-q-view');
		$this->em_end($q_view, 'qa-q-view', 'q_view_buttons');
		$this->c_list(isset($q_view['c_list']) ? $q_view['c_list'] : null, 'qa-q-view');
		$this->c_form(isset($q_view['c_form']) ? $q_view['c_form'] : null);
		$this->output('</div>', '</div> <!-- END qa-q-view -->', '');
	}

	public function a_list_item($a_item)
	{
		$best = !empty($a_item['selected']);
		$class = !empty($a_item['hidden']) ? ' qa-a-list-item-hidden' : ($best ? ' qa-a-list-item-selected em-best' : '');

		$this->output('<div class="qa-a-list-item em-post' . $class . rtrim(' ' . (isset($a_item['classes']) ? $a_item['classes'] : '')) . '" ' . (isset($a_item['tags']) ? $a_item['tags'] : '') . '>');
		$this->em_votes($a_item);

		$this->output('<div class="qa-a-item-main">');
		if ($best)
			$this->output('<div class="em-flag">' . ember_svg('ui-check') . $this->em_t('best_answer') . '</div>');
		$this->error(isset($a_item['error']) ? $a_item['error'] : '');
		$this->a_item_content($a_item);
		$this->em_end($a_item, 'qa-a-item', 'a_item_buttons');
		$this->c_list(isset($a_item['c_list']) ? $a_item['c_list'] : null, 'qa-a-item');
		$this->c_form(isset($a_item['c_form']) ? $a_item['c_form'] : null);
		$this->output('</div>', '</div> <!-- END qa-a-list-item -->', '');
	}

	/**
	 * The column beside a post: votes, and the star that follows the question.
	 */
	protected function em_votes($post, $follow = false)
	{
		$this->output('<div class="em-vote">');
		if (isset($post['main_form_tags'])) {
			$this->output('<form ' . $post['main_form_tags'] . '>');
			$this->voting($post);
			$this->form_hidden_elements(isset($post['voting_form_hidden']) ? $post['voting_form_hidden'] : null);
			$this->output('</form>');
		} else
			$this->voting($post);
		if ($follow)
			$this->em_follow();
		$this->output('</div>');
	}

	/**
	 * Under a post: its buttons on the left, who wrote it on the right.
	 */
	protected function em_end($post, $class, $buttons)
	{
		$this->output('<div class="em-end">');

		if (isset($post['main_form_tags']))
			$this->output('<form ' . $post['main_form_tags'] . '>');
		if ($buttons === 'a_item_buttons')
			$this->a_selection($post);
		$this->$buttons($post);
		if (isset($post['main_form_tags'])) {
			$this->form_hidden_elements(isset($post['buttons_form_hidden']) ? $post['buttons_form_hidden'] : null);
			$this->output('</form>');
		}

		$name = isset($post['who']['data']) ? strip_tags($post['who']['data']) : null;
		if (isset($post['who']['prefix']))
			$post['who']['prefix'] = '';
		// without the brackets Question2Answer puts around them
		$points = isset($post['who']['points']) ? $post['who']['points'] : null;
		unset($post['who']['points']);

		$this->output('<div class="em-card' . ($class === 'qa-q-view' ? ' own' : '') . '">', '<div class="em-when">');
		$this->post_meta_what($post, $class);
		$this->post_meta_when($post, $class);
		$this->post_meta_where($post, $class);
		$this->output('</div>', $this->em_face(isset($post['raw']) ? $post['raw'] : array(), 34, true, '', $name), '<div>');
		$this->post_meta_who($post, $class);
		$this->output_split($points, $class . '-who-points');
		$this->output('</div>');
		$this->post_meta_flags($post, $class);
		if (!empty($post['what_2'])) {
			$this->output('<div class="em-then"><span>' . $post['what_2'] . '</span>');
			$this->output_split(isset($post['when_2']) ? $post['when_2'] : null, $class . '-when');
			$this->output_split(isset($post['who_2']) ? $post['who_2'] : null, $class . '-who');
			$this->output('</div>');
		}
		$this->output('</div>', '</div>');
	}

	public function a_selection($post)
	{
		$this->post_hover_button($post, 'select_tags', '', 'qa-a-select');
		$this->post_hover_button($post, 'unselect_tags', '', 'qa-a-unselect');
	}

	/**
	 * Answering comes first, housekeeping after it.
	 */
	public function q_view_buttons($q_view)
	{
		if (!empty($q_view['form']['buttons'])) {
			$buttons = $q_view['form']['buttons'];
			$first = array_intersect_key($buttons, array('answer' => 1, 'comment' => 1));
			$q_view['form']['buttons'] = $first + $buttons;
		}

		parent::q_view_buttons($q_view);
	}

	/**
	 * Q2A's small button labels are in lower case; start them with a capital.
	 */
	public function form_button_data($button, $key, $style)
	{
		if ($style === 'light' && isset($button['label']) && preg_match('/^\p{Ll}/u', $button['label']))
			$button['label'] = ember_initial($button['label']) . qa_substr($button['label'], 1);

		parent::form_button_data($button, $key, $style);
	}

	public function a_form($a_form)
	{
		if (empty($a_form))
			return;

		$this->output('<div class="qa-a-form em-sheet"' . (isset($a_form['id']) ? (' id="' . $a_form['id'] . '"') : '') . (!empty($a_form['collapse']) ? ' style="display:none;"' : '') . '>');
		$this->form($a_form);
		$this->c_list(isset($a_form['c_list']) ? $a_form['c_list'] : null, 'qa-a-item');
		$this->output('</div> <!-- END qa-a-form -->', '');
	}


	// ---- Similar questions, on the ask page and under the search box ----

	public function q_ask_similar($q_list, $pretext = '')
	{
		if (!count($q_list))
			return;

		$this->output('<div class="qa-ask-similar">');
		if (strlen($pretext))
			$this->output('<p class="qa-ask-similar-title">' . $this->em_t('may_answer') . '</p>');
		$this->output('<ul class="em-links">');
		foreach ($q_list as $q) {
			$this->output('<li><a href="' . qa_q_path_html($q['postid'], $q['title']) . '" target="_blank">' .
				$this->em_tally(isset($q['acount']) ? $q['acount'] : 0, isset($q['selchildid'])) . '<span>' . qa_html(qa_block_words_replace($q['title'], qa_get_block_words_preg())) . '</span></a></li>');
		}
		$this->output('</ul>', '</div>');
	}

	/**
	 * A small number in front of a question link: green when the question is solved.
	 */
	protected function em_tally($n, $solved)
	{
		return '<i' . ($solved ? ' class="done" title="' . $this->em_t('solved') . '"' : '') . '>' . $this->em_number($n) . '</i>';
	}


	// ---- Lists of users, tags and categories ----

	protected $em_scores = array();
	protected $em_place = 0;

	public function ranking($ranking)
	{
		if (isset($ranking['type']) && $ranking['type'] === 'users' && !empty($ranking['items'])) {
			$ids = array();
			foreach ($ranking['items'] as $item) {
				if (isset($item['raw']['userid']))
					$ids[] = $item['raw']['userid'];
			}
			$this->em_scores = ember_answer_counts($ids);
			$this->em_place = isset($ranking['sort']) && $ranking['sort'] === 'points' ? (int)qa_get_start() + 1 : 0;
		}

		parent::ranking($ranking);
	}

	public function ranking_item($item, $class, $spacer = false)
	{
		if ($class === 'qa-top-users') {
			$this->output('<span class="em-place">' . ($this->em_place ? $this->em_place++ : '') . '</span>');
			$this->avatar(array('raw' => array()) + $item, $class);
			$id = isset($item['raw']['userid']) ? $item['raw']['userid'] : null;
			if (isset($id, $this->em_scores[$id]) && $this->em_scores[$id]['aposts']) {
				$score = $this->em_scores[$id];
				$item['label'] .= '<small>' . $this->em_count((int)$score['aposts'], 'answer') . ', ' . $this->em_t('n_best', $this->em_number($score['aselecteds'])) . '</small>';
			}
			$this->ranking_label($item, $class);
			if (isset($item['score'])) {
				if ($this->em_place)
					$item['score'] = '<b>' . $item['score'] . '</b> ' . $this->em_t('points');
				$this->ranking_score($item, $class);
			}
			return;
		}

		$this->ranking_label($item, $class);
		if (isset($item['count']))
			$this->ranking_cell($class === 'qa-top-tags' ? ($item['count'] === '1' ? $this->em_count(1, 'question') : qa_lang_html_sub('main/x_questions', $item['count'])) : $item['count'], $class . '-count');
		if (isset($item['score']))
			$this->ranking_score($item, $class);
	}

	/**
	 * Every category with its icon, and its sub-categories below it.
	 */
	protected function em_all_categories()
	{
		$children = array();
		foreach (ember_categories() as $category)
			$children[$category['parent'] ? $category['parent'] : 0][] = $category;

		$this->output('<div class="em-every">');
		foreach (isset($children[0]) ? $children[0] : array() as $category) {
			$this->output('<div>', '<a class="em-block" href="' . $category['url'] . '">' . ember_category_icon($category) . '<b>' . qa_html($category['title']) . '</b><span title="' . $this->em_count($category['count'], 'question') . '">' . $this->em_number($category['count']) . '</span></a>');
			if ($category['about'] !== '')
				$this->output('<p>' . qa_html($category['about']) . '</p>');
			$this->em_subcategories($children, $category['id']);
			$this->output('</div>');
		}
		$this->output('</div>');
	}

	protected function em_subcategories($children, $id)
	{
		if (empty($children[$id]))
			return;

		$this->output('<ul>');
		foreach ($children[$id] as $category) {
			$this->output('<li><a href="' . $category['url'] . '">' . qa_html($category['title']) . ' <small>' . $this->em_number($category['count']) . '</small></a>');
			$this->em_subcategories($children, $category['id']);
			$this->output('</li>');
		}
		$this->output('</ul>');
	}


	// ---- Side column ----

	/**
	 * Is a standard widget already placed somewhere? Then the theme does not add its own version.
	 */
	protected function em_has_widget($classname)
	{
		if (!empty($this->content['widgets'])) {
			foreach ($this->content['widgets'] as $region) {
				foreach ($region as $place) {
					foreach ($place as $module) {
						if ($module instanceof $classname)
							return true;
					}
				}
			}
		}

		return false;
	}

	public function sidepanel()
	{
		$html = $this->em_capture('em_rail');
		if ($html !== '') {
			$this->output('<aside class="qa-sidepanel">');
			$this->output_raw($html);
			$this->output('</aside>', '');
		}
	}

	protected function em_rail()
	{
		$lists = in_array($this->template, array('qa', 'questions', 'hot', 'unanswered', 'activity', 'tag', 'search', 'users', 'user')) || strpos($this->template, 'user-') === 0;

		if ($this->template === 'ask')
			$this->em_rail_tips('ask_title', array('ask_1', 'ask_2', 'ask_3'));
		if ($this->template === 'question' && isset($this->content['q_view']) && ember_opt('related') && !$this->em_has_widget('qa_related_qs'))
			$this->em_rail_related();

		$this->widgets('side', 'top');
		if ($lists && ember_opt('help'))
			$this->em_rail_help();
		$this->sidebar();
		$this->widgets('side', 'high');

		if ($lists && ember_opt('hot'))
			$this->em_rail_hot();
		if ($lists && ember_opt('tags'))
			$this->em_rail_tags();

		$this->widgets('side', 'low');
		if (isset($this->content['sidepanel']))
			$this->output_raw($this->content['sidepanel']);
		$this->feed();
		$this->widgets('side', 'bottom');
	}

	protected function em_rail_tips($title, $tips)
	{
		$this->output('<section class="em-help">', '<h2>' . $this->em_t($title) . '</h2>', '<ol>');
		foreach ($tips as $tip)
			$this->output('<li><span>' . $this->em_t($tip) . '</span></li>');
		$this->output('</ol>', '</section>');
	}

	/**
	 * Members see questions nobody has answered yet; visitors see how the site works.
	 */
	protected function em_rail_help()
	{
		if (!qa_is_logged_in()) {
			$this->em_rail_tips('new_here', array('new_1', 'new_2', 'new_3'));
			return;
		}
		if ($this->template === 'unanswered')
			return;

		$waiting = array_values(qa_db_single_select(qa_db_unanswered_qs_selectspec(null, null, 0, null, false, false, 3)));
		if (!count($waiting))
			return;

		$block = qa_get_block_words_preg();
		$this->output('<section class="em-help">', '<h2>' . $this->em_t('can_you_help') . '</h2>', '<ul class="em-links em-need">');
		foreach ($waiting as $q)
			$this->output('<li><a href="' . qa_q_path_html($q['postid'], $q['title']) . '"><span dir="auto">' . qa_html(qa_block_words_replace($q['title'], $block)) . '</span><b>' . $this->em_t('answer') . '</b></a></li>');
		$this->output('</ul>', '</section>');
	}

	/**
	 * Questions as links with their number of votes.
	 */
	protected function em_rail_list($title, $questions)
	{
		if (!count($questions))
			return;

		$block = qa_get_block_words_preg();
		$this->output('<section>', '<h2>' . $title . '</h2>', '<ul class="em-links">');
		foreach ($questions as $q)
			$this->output('<li><a href="' . qa_q_path_html($q['postid'], $q['title']) . '">' . $this->em_tally($q['netvotes'], isset($q['selchildid'])) . '<span dir="auto">' . qa_html(qa_block_words_replace($q['title'], $block)) . '</span></a></li>');
		$this->output('</ul>', '</section>');
	}

	protected function em_rail_hot()
	{
		if ($this->template !== 'hot')
			$this->em_rail_list($this->em_t('hot_questions'), qa_db_single_select(qa_db_qs_selectspec(null, 'hotness', 0, null, null, false, false, 4)));
	}

	protected function em_rail_related()
	{
		require_once QA_INCLUDE_DIR . 'app/format.php';
		require_once QA_INCLUDE_DIR . 'app/options.php';

		$questions = qa_db_single_select(qa_db_related_qs_selectspec(null, $this->content['q_view']['raw']['postid'], 5));
		$least = qa_match_to_min_score(qa_opt('match_related_qs'));
		foreach ($questions as $key => $question) {
			if ($question['score'] < $least)
				unset($questions[$key]);
		}
		$this->em_rail_list(qa_lang_html('main/related_qs_title'), $questions);
	}

	protected function em_rail_tags()
	{
		$tags = array_slice(ember_popular_tags(), 0, 5, true);
		if (!count($tags))
			return;

		$this->output('<section>', '<h2>' . $this->em_t('popular_tags') . '</h2>', '<ul class="em-tags">');
		foreach ($tags as $tag => $count)
			$this->output('<li><a class="qa-tag-link" href="' . qa_path_html('tag/' . $tag) . '">' . qa_html($tag) . '</a>' . $this->em_count((int)$count, 'question') . '</li>');
		$this->output('</ul>', '</section>');
	}


	// ---- Footer ----

	public function footer()
	{
		$this->output('<footer class="qa-footer">', '<div class="em-w">');
		$this->widgets('full', 'bottom');
		$this->output('<div class="em-foot">', '<div>', '<div class="em-site">' . qa_html(qa_opt('site_title')) . '</div>');
		$about = trim((string)qa_opt('home_description'));
		if ($about !== '')
			$this->output('<p>' . qa_html($about) . '</p>');
		$this->output('</div>');

		$links = isset($this->content['navigation']['main']) ? $this->content['navigation']['main'] : array();
		unset($links['admin'], $links['ask']);
		$html = array();
		foreach ($links as $link) {
			if (isset($link['url']) && count($html) < 6)
				$html[] = '<li><a href="' . $link['url'] . '">' . $link['label'] . '</a></li>';
		}
		$this->em_foot_column($this->em_t('explore'), $html);

		// the busiest categories, so the footer stays short however many there are
		$tops = array();
		foreach (ember_categories() as $category) {
			if (!$category['parent'])
				$tops[] = $category;
		}
		usort($tops, function ($a, $b) {
			return $b['count'] - $a['count'];
		});
		$html = array();
		foreach (array_slice($tops, 0, 8) as $category)
			$html[] = '<li><a href="' . $category['url'] . '">' . qa_html($category['title']) . '</a></li>';
		$this->em_foot_column(qa_lang_html('main/nav_categories'), $html);

		$ask = $this->em_can_ask();
		$this->output('<div>', '<h2>' . $this->em_t('this_site') . '</h2>');
		if ($ask)
			$this->output('<ul><li><a href="' . $ask['url'] . '">' . $this->em_t('ask_a_question') . '</a></li></ul>');
		$this->nav('footer');
		$this->output('</div>', '</div>');
		$this->attribution();
		$this->output('</div>', '</footer> <!-- END qa-footer -->', '');
	}

	public function attribution()
	{
		$this->output(
			'<div class="qa-attribution">',
			'<span>Powered by <a href="http://www.question2answer.org/">Question2Answer</a></span>',
			'<span>' . $this->em_t('theme_by', '<a href="https://github.com/prothoughts">ProThoughts</a>') . '</span>',
			'</div>'
		);
	}

	protected function em_foot_column($title, $items)
	{
		if (count($items))
			$this->output('<div>', '<h2>' . $title . '</h2>', '<ul>' . implode('', $items) . '</ul>', '</div>');
	}
}
