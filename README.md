# Ember

![The Ember home page on a computer in light mode and on a phone in dark mode](screenshots/00-cover.png)

A warm, plain, mobile friendly theme for [Question2Answer](https://www.question2answer.org/).

- Compact question lists with votes, answers and views in front
- Green always means solved, so you can see it at a glance
- Search in the middle of a slim bar that stays in view, with suggestions as you type
- Seven theme colours, or your own
- Light and dark mode; visitors can switch for themselves
- A copy button on code blocks
- Supports right-to-left languages

## Screenshots

Click any picture to see it full size.

### Home page

Solid green is solved, a green outline is answered, and plain text still needs an answer.

<a href="screenshots/01-home.png"><img src="screenshots/01-home.png" alt="The home page in light mode" width="100%"></a>

### Questions and answers

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/03-question.png"><img src="screenshots/03-question.png" alt="A solved question with related questions beside it" width="100%"></a><br><sub>The question, with a link straight to the best answer</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/13-best-answer.png"><img src="screenshots/13-best-answer.png" alt="A best answer on a green background with comments under it" width="100%"></a><br><sub>The best answer, with a copy button on code</sub></td>
</tr>
</table>

### Light and dark

Follows each visitor's device, and they can switch for themselves.

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/02-home-dark.png"><img src="screenshots/02-home-dark.png" alt="The home page in dark mode" width="100%"></a><br><sub>Home page</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/14-question-dark.png"><img src="screenshots/14-question-dark.png" alt="A question in dark mode" width="100%"></a><br><sub>Question page</sub></td>
</tr>
</table>

### Categories

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/04-categories.png"><img src="screenshots/04-categories.png" alt="All categories with their icons" width="100%"></a><br><sub>An icon for every category</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/19-category.png"><img src="screenshots/19-category.png" alt="The page of one category" width="100%"></a><br><sub>A category page</sub></td>
</tr>
</table>

### Find it or ask it

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/12-search.png"><img src="screenshots/12-search.png" alt="Search suggestions under the search box" width="100%"></a><br><sub>Suggestions appear as you type; green means solved</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/05-ask.png"><img src="screenshots/05-ask.png" alt="The page for asking a question" width="100%"></a><br><sub>Asking a question</sub></td>
</tr>
</table>

### People

<a href="screenshots/06-profile.png"><img src="screenshots/06-profile.png" alt="A member profile with points and answers" width="100%"></a>

### On phones

<table>
<tr>
<td width="25%" valign="top" align="center"><a href="screenshots/08-phone-home.png"><img src="screenshots/08-phone-home.png" alt="The home page on a phone" width="100%"></a><br><sub>Home</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/17-phone-answer.png"><img src="screenshots/17-phone-answer.png" alt="A best answer on a phone" width="100%"></a><br><sub>Best answer</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/16-phone-menu.png"><img src="screenshots/16-phone-menu.png" alt="The menu open on a phone" width="100%"></a><br><sub>Menu</sub></td>
<td width="25%" valign="top" align="center"><a href="screenshots/10-phone-dark.png"><img src="screenshots/10-phone-dark.png" alt="The home page on a phone in dark mode" width="100%"></a><br><sub>Dark mode</sub></td>
</tr>
</table>

### Pick your colour

Gold, Ocean, Moss and Plum are shown here. Copper, Rust and Slate are also included, or you can use your own.

<a href="screenshots/11-colours.png"><img src="screenshots/11-colours.png" alt="The home page in gold, ocean, moss and plum" width="100%"></a>

### Easy settings

The optional plugin adds a settings page, so there are no files to edit.

<table>
<tr>
<td width="50%" valign="top" align="center"><a href="screenshots/07-settings.png"><img src="screenshots/07-settings.png" alt="The settings page with colours, font and side boxes" width="100%"></a><br><sub>Theme colour, font and side boxes</sub></td>
<td width="50%" valign="top" align="center"><a href="screenshots/18-category-icons.png"><img src="screenshots/18-category-icons.png" alt="Choosing an icon for a category" width="100%"></a><br><sub>Category icons</sub></td>
</tr>
</table>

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
2. On this page, click **Code**, then **Download ZIP**, and unzip the file on your computer.
3. Copy these two folders into your Question2Answer site:

   | Copy this folder | Into your site's |
   |---|---|
   | `qa-theme/ember` | `qa-theme` folder |
   | `qa-plugin/ember-settings` (optional) | `qa-plugin` folder |

   Copy only these two. Don't replace your site's whole `qa-theme` or `qa-plugin` folder, because your other themes and plugins are in there.
4. Turn the theme on:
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

Download the ZIP again and copy the same two folders over the old ones. Your settings are kept in the database. Keep a copy of any files you changed yourself.

## Remove

Choose another theme for both **Site theme** and **Theme for mobiles** in **Admin > General**, then delete the two folders.

## Author

[ProThoughts](https://github.com/prothoughts)

## Licence

GNU General Public License, version 2 or (at your option) any later version. See the [LICENSE](LICENSE) file.
