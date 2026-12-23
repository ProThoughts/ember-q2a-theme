# Ember

![The Ember home page on a computer in light mode and on a phone in dark mode](00-cover.png)

A warm, plain, mobile friendly theme for [Question2Answer](https://www.question2answer.org/).

- Compact question lists with votes, answers and views in front
- Green always means solved, so you can see it at a glance
- Search in the middle of a slim bar that stays in view, with suggestions as you type
- Seven theme colours, or your own
- Light and dark mode; visitors can switch for themselves
- A copy button on code blocks
- Supports right-to-left languages

## What is included

| Folder | Needed? | What it is |
|---|---|---|
| `qa-theme/ember` | Yes | The theme |
| `qa-plugin/ember-settings` | Optional | A settings page for the colour, light or dark, font, category icons and side boxes |

Without the plugin, the theme uses its standard look: copper, Fira Sans, and automatic category icons.

## Requirements

- Question2Answer 1.8 or later (tested with 1.8.8)
- PHP 7.0 or later (tested with 7.0, 7.4, 8.0, 8.2 and 8.4)
- An up-to-date browser

## Install

1. Back up your site.
2. Copy these two folders into your Question2Answer site:

   | Copy this folder | Into your site's |
   |---|---|
   | `qa-theme/ember` | `qa-theme` folder |
   | `qa-plugin/ember-settings` (optional) | `qa-plugin` folder |

   Copy only these two. Don't replace your site's whole `qa-theme` or `qa-plugin` folder, because your other themes and plugins are in there.
3. Turn the theme on:
   - **With the plugin:** go to **Admin > Plugins**, open the options for "Ember settings" and click **Use Ember on computers and phones**.
   - **Without the plugin:** go to **Admin > General** and choose Ember for both **Site theme** and **Theme for mobiles**.

If an "Enabled" box is shown beside the plugin and is not ticked, tick it and save first.

## Settings

Go to **Admin > Plugins > Ember settings > options** to change:

- the main colour
- light, dark, or the visitor's own device setting
- the font
- the line under the site name on the home page
- the flame and the small squares in the band at the top
- the boxes beside questions: "Can you help?" and "New here?", hot questions, popular tags and related questions
- the icon for each category

The site description in the footer is Question2Answer's own home page description. Links and pages come from your site's own menus.

## Clean web addresses

The theme works with addresses that leave out `index.php`, at the top of a domain or in a subfolder. This is a Question2Answer setting: rename `.htaccess-example` to `.htaccess`, then choose the first **URL structure** in **Admin > General**.

On newer versions of Apache, that option may not show "OK", and profile pages for names with a space may say "Forbidden". This happens with any theme. To fix it, change the end of the last `RewriteRule` line in `.htaccess` from `[L]` to `[BCTLS,L]`. If the site then shows a server error, your Apache is too old for this change, so put `[L]` back.

## Font and privacy

Fira Sans, and Fira Mono for code, are loaded from Google Fonts, so visitors' browsers contact Google. To avoid that, either:

- choose "The visitor's system font" in the settings, or
- put `fira-sans-400.woff2`, `fira-sans-500.woff2` and `fira-sans-600.woff2` in `qa-theme/ember/fonts`. The theme then uses those files instead.

## Translate

The theme has a few words of its own. Copy `lang/ember-lang-default.php` to `lang/ember-lang-xx.php`, where `xx` is your site's language code (for example `de`), and change the text on the right of each line. Keep every `^` sign. The settings page is in English only.

## Update

Copy the same two folders over the old ones. Your settings are kept in the database. Keep a copy of any files you changed yourself.

## Remove

Choose another theme for both **Site theme** and **Theme for mobiles** in **Admin > General**, then delete the two folders.

## Author

[ProThoughts](https://github.com/prothoughts)

## Licence

GNU General Public License, version 2 or (at your option) any later version. See the `LICENSE` file.
