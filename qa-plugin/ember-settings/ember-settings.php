<?php
/*
	Ember settings plugin for Question2Answer: the form under Admin > Plugins > Ember settings > options.

	Author: ProThoughts, https://github.com/prothoughts
	License: GPLv2 or later
*/

if (!defined('QA_VERSION')) { // don't allow this page to be requested directly from browser
	header('Location: ../../');
	exit;
}

class ember_settings
{
	private $switches = array(
		'flame' => 'Show the flame beside the site name (not used with a logo picture)',
		'sparks' => 'Show the small squares in the band at the top',
		'help' => 'Show "Can you help?" to members and "New here?" to visitors',
		'hot' => 'Show hot questions beside question lists',
		'tags' => 'Show popular tags beside question lists',
		'related' => 'Show related questions beside each question',
	);

	public function admin_form(&$qa_content)
	{
		$lib = QA_THEME_DIR . 'ember/ember-lib.php';

		if (!is_file($lib))
			return array('fields' => array(array('type' => 'static', 'value' => 'The Ember theme was not found. Copy the ember folder into qa-theme first.')));

		require_once $lib;
		require_once QA_INCLUDE_DIR . 'db/metas.php';

		$ok = null;
		$errors = array();

		if (qa_clicked('ember_use')) {
			$errors = $this->save(); // keep anything else changed on the form
			qa_opt('site_theme', 'ember');
			qa_opt('site_theme_mobile', 'ember');
			$ok = 'Ember is now used on computers and phones.';
		}
		if (qa_clicked('ember_save')) {
			$errors = $this->save();
			$ok = count($errors) ? null : 'Settings saved.';
		}

		$modes = array('auto' => 'Follow each visitor\'s device', 'light' => 'Light', 'dark' => 'Dark');
		$fonts = array('fira' => 'Fira Sans', 'system' => 'The visitor\'s system font');
		$local = count(glob(QA_THEME_DIR . 'ember/fonts/fira-sans*.woff2') ?: array()) > 0;

		$fields = array();

		if (qa_opt('site_theme') !== 'ember' || qa_opt('site_theme_mobile') !== 'ember') {
			$fields[] = array(
				'type' => 'custom',
				'label' => 'Ember is not used on every device yet',
				'html' => '<input type="submit" name="ember_use" value="Use Ember on computers and phones" class="qa-form-tall-button">',
				'note' => 'Question2Answer has one theme setting for computers and another for phones.',
			);
		}

		$fields['brand'] = array('label' => 'Main colour', 'type' => 'custom', 'html' => $this->colours(), 'error' => isset($errors['custom']) ? $errors['custom'] : null);
		$fields['mode'] = array(
			'label' => 'Light or dark:', 'type' => 'select', 'tags' => 'name="ember_mode"', 'options' => $modes, 'match_by' => 'key', 'value' => ember_opt('mode'),
			'note' => 'Visitors can always switch for themselves from the menu.',
		);
		$fields['font'] = array(
			'label' => 'Font:', 'type' => 'select', 'tags' => 'name="ember_font"', 'options' => $fonts, 'match_by' => 'key', 'value' => ember_opt('font'),
			'note' => $local ? 'Fira Sans is loaded from your own site.'
				: 'Fira Sans is loaded from Google Fonts. To load it from your own site, put fira-sans-400.woff2, fira-sans-500.woff2 and fira-sans-600.woff2 in qa-theme/ember/fonts.',
		);
		$fields['tagline'] = array(
			'label' => 'Line under the site name', 'tags' => 'name="ember_tagline" maxlength="90"', 'value' => qa_html(ember_opt('tagline')),
			'note' => 'Shown on the home page. Leave empty to use the home page description from Admin > General.',
		);
		foreach ($this->switches as $name => $label)
			$fields[$name] = array('label' => $label, 'type' => 'checkbox', 'tags' => 'name="ember_' . $name . '"', 'value' => ember_opt($name));

		if (count(ember_categories()))
			$fields['icons'] = array('label' => 'Category icons', 'type' => 'custom', 'html' => $this->icons(), 'note' => 'Automatic picks an icon from the words in the category name, or shows its first letter.');

		return array(
			'ok' => $ok,
			'fields' => $fields,
			'buttons' => array(array('label' => 'Save Changes', 'tags' => 'name="ember_save"')),
		);
	}

	/**
	 * Store the form. Returns an array of errors; valid fields are saved even if another one has an error.
	 */
	private function save()
	{
		$errors = array();
		$brand = (string)qa_post_text('ember_brand');
		$custom = strtolower(trim((string)qa_post_text('ember_custom')));
		$mode = (string)qa_post_text('ember_mode');

		if (preg_match('/^#[0-9a-f]{6}$/', $custom))
			qa_opt('ember_custom', $custom);
		elseif ($brand === 'custom')
			$errors['custom'] = 'Please enter the colour as # and six letters or numbers, such as #2b5fa8.';

		if (!isset($errors['custom']) && ($brand === 'custom' || array_key_exists($brand, ember_presets())))
			qa_opt('ember_brand', $brand);

		qa_opt('ember_mode', in_array($mode, array('auto', 'light', 'dark')) ? $mode : 'auto');
		qa_opt('ember_font', qa_post_text('ember_font') === 'system' ? 'system' : 'fira');
		qa_opt('ember_tagline', qa_substr(trim((string)qa_post_text('ember_tagline')), 0, 90));
		foreach (array_keys($this->switches) as $name)
			qa_opt('ember_' . $name, qa_post_text('ember_' . $name) ? '1' : '0');

		$this->save_metas('ember_icon', array_merge(array('letter'), $this->icon_names()));

		return $errors;
	}

	/**
	 * Store one choice for each category. An empty choice means automatic, so nothing is kept for it.
	 */
	private function save_metas($title, $allowed)
	{
		$posted = qa_post_array($title);
		$saved = qa_db_read_all_assoc(qa_db_query_sub('SELECT categoryid, content FROM ^categorymetas WHERE title=$', $title), 'categoryid', 'content');

		foreach (qa_db_read_all_values(qa_db_query_sub('SELECT categoryid FROM ^categories')) as $id) {
			$value = isset($posted[$id]) ? (string)$posted[$id] : null;
			if ($value === null || $value === (isset($saved[$id]) ? $saved[$id] : ''))
				continue;
			if ($value === '')
				qa_db_categorymeta_clear($id, $title);
			elseif (in_array($value, $allowed, true))
				qa_db_categorymeta_set($id, $title, $value);
		}
	}

	private function icon_names()
	{
		return array_values(array_filter(array_keys(ember_icon_paths()), function ($name) {
			return strpos($name, 'ui-') !== 0;
		}));
	}

	private function colours()
	{
		$now = ember_opt('brand');
		$html = '<div class="ems-colours">';
		foreach (ember_presets() as $key => $preset) {
			$html .= '<label><input type="radio" name="ember_brand" value="' . $key . '"' . ($now === $key ? ' checked' : '') . '><i style="background:' . ($key === 'gold' ? '#dfae35' : $preset[1]) . '"></i>' . $preset[0] . '</label>';
		}
		$html .= '<label><input type="radio" name="ember_brand" value="custom"' . ($now === 'custom' ? ' checked' : '') . '><i style="background:' . qa_html(ember_opt('custom')) . '"></i>My own</label></div>' .
			'<div class="ems-own"><label>My own colour: <input type="text" name="ember_custom" value="' . qa_html(ember_opt('custom')) . '" size="9" maxlength="7" class="qa-form-tall-number" style="width:auto;min-width:100px"></label> ' .
			'<input type="color" value="' . qa_html(ember_opt('custom')) . '" aria-label="Pick a colour"> <small>Light colours are darkened a little so white text stays easy to read.</small></div>';

		return $html . $this->style();
	}

	/**
	 * One row per category, and one shared panel of icons that opens next to the row being changed.
	 */
	private function icons()
	{
		$names = $this->icon_names();
		$html = '<div class="ems-icons">';

		foreach ($this->ordered() as $item) {
			list($category, $depth) = $item;
			$chosen = $category['chosen'] === 'letter' || in_array($category['chosen'], $names, true) ? $category['chosen'] : '';
			$auto = $category;
			$auto['icon'] = ember_match_icon($category['title']);

			$html .= '<div class="ems-row" style="margin-inline-start:' . ($depth * 24) . 'px">' .
				'<button type="button" aria-expanded="false"><span class="ems-now">' . ember_category_icon($category) . '</span>' .
				'<b>' . qa_html($category['title']) . '</b><small>' . ($chosen === '' ? 'Automatic' : 'Chosen') . '</small></button>' .
				'<input type="hidden" name="ember_icon[' . (int)$category['id'] . ']" value="' . qa_html($chosen) . '">' .
				'<template>' . ember_category_icon($auto) . '</template><template>' . ember_category_icon(array('icon' => 'letter') + $category) . '</template></div>';
		}

		$html .= '<div class="ems-grid" hidden><div class="ems-pics"><button type="button" data-icon="">Automatic icon</button><button type="button" data-icon="letter">First letter</button>';
		foreach ($names as $name)
			$html .= '<button type="button" data-icon="' . $name . '" title="' . $name . '" aria-label="' . $name . '">' . ember_svg($name) . '</button>';

		return $html . '</div></div></div>' . $this->script();
	}

	private function ordered($parent = null, $depth = 0)
	{
		$rows = array();
		foreach (ember_categories() as $category) {
			if ($category['parent'] == $parent) {
				$rows[] = array($category, $depth);
				if ($depth < 6)
					$rows = array_merge($rows, $this->ordered($category['id'], $depth + 1));
			}
		}

		return $rows;
	}

	private function style()
	{
		return '<style>
.ems-colours{display:flex;flex-wrap:wrap;gap:8px}
.ems-colours label{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:0 14px 0 10px;border:1px solid #8886;border-radius:4px;cursor:pointer}
.ems-colours input{margin:0!important}.ems-colours i{width:22px;height:22px;border-radius:50%}
.ems-own{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:12px}.ems-own input[type=color]{width:50px;height:44px;padding:2px;border:1px solid #8886;border-radius:4px;background:none}
.ems-icons{display:grid;gap:6px;max-width:560px}
.ems-row button{display:flex;align-items:center;gap:13px;width:100%;min-height:48px;padding:6px 14px;border:1px solid #8886;border-radius:4px;background:none;color:inherit;font:inherit;text-align:start;cursor:pointer}
.ems-row small{margin-inline-start:auto;opacity:.75}.ems-now{display:grid;place-content:center;width:34px;height:34px;border-radius:4px;background:var(--chip);color:inherit}
.ems-icons svg,.ems-icons .em-letter{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.ems-icons .em-letter{display:grid;place-content:center;font-size:17px;font-weight:700;line-height:1}
.ems-grid{padding:12px;border:1px solid #8886;border-radius:4px}
.ems-pics{display:grid;grid-template-columns:repeat(auto-fill,minmax(44px,1fr));gap:4px}
.ems-grid button{display:grid;place-content:center;min-height:44px;border:0;border-radius:4px;background:none;color:inherit;font:inherit;text-align:center;cursor:pointer}
.ems-grid button:not([title]){grid-column:span 3;border:1px solid #8886}
.ems-grid button:hover{background:#8883}.ems-grid button[aria-pressed=true]{background:#8883;box-shadow:inset 0 0 0 2px currentColor}
</style>';
	}

	private function script()
	{
		return '<script>
(function () {
	var box = document.querySelector(".ems-icons"), grid = box.querySelector(".ems-grid"), row = null;
	function close() { if (row) row.querySelector("button").setAttribute("aria-expanded", "false"); grid.hidden = true; row = null; }
	function field(r) { return r.querySelector("input[name^=ember_icon]"); }
	function mark() {
		var icon = field(row).value;
		grid.querySelectorAll("button").forEach(function (b) { b.setAttribute("aria-pressed", String(b.getAttribute("data-icon") === icon)); });
		row.querySelector("small").textContent = icon ? "Chosen" : "Automatic";
	}
	box.addEventListener("click", function (e) {
		var button = e.target.closest("button");
		if (!button) return;
		if (button.hasAttribute("data-icon")) {
			var icon = button.getAttribute("data-icon"), t = row.querySelectorAll("template");
			field(row).value = icon;
			row.querySelector(".ems-now").innerHTML = icon === "" ? t[0].innerHTML : icon === "letter" ? t[1].innerHTML : button.innerHTML;
			mark();
			return;
		}
		var next = button.parentNode, same = next === row;
		close();
		if (same) return;
		row = next;
		button.setAttribute("aria-expanded", "true");
		row.after(grid);
		grid.hidden = false;
		mark();
	});
	var text = document.querySelector("[name=ember_custom]"), pick = document.querySelector(".ems-own [type=color]"), own = document.querySelector("[name=ember_brand][value=custom]");
	function set(v) { own.checked = true; if (/^#[0-9a-f]{6}$/i.test(v)) own.nextElementSibling.style.background = v; }
	pick.addEventListener("input", function () { text.value = pick.value; set(pick.value); });
	text.addEventListener("input", function () { set(text.value); if (/^#[0-9a-f]{6}$/i.test(text.value)) pick.value = text.value; });
})();
</script>';
	}
}
