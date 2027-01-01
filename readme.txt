=== Kadenz ===
Contributors: kadenz
Tags: events, concerts, band, venue, embed
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.2
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Show your Kadenz dates, open slots or profile card on your WordPress site.

== Description ==

Kadenz is a network for live music. With this plugin, Acts, venues, promoters and service providers show what is on their public Kadenz profile on their own website.

* Block "Kadenz" for the block editor
* Shortcode `[kadenz]` for the classic editor, text widgets and theme editors that accept shortcodes
* Dates, open slots (venues and promoters) or a profile card (service providers get the card)
* Posters or list; dark, light or like your website; accent colour, corners, number of entries
* Rendered by your website's server with its own picture copies (or pictures on click), or as the embed line of Kadenz with "load on click"

By default your server fetches the widget from Kadenz and prints it into the page. It stores copies of the pictures in your uploads folder and delivers them itself, so that visitors' browsers do not contact Kadenz or its storage until they follow a link. Your server sends no data about visitors to Kadenz.

The plugin needs the widget of Kadenz 1.41.0 or later. As long as Kadenz answers in another form, visitors see nothing and editors see a note.

= Icon for the link to your profile =

With WordPress 6.9 or later, the core block "Social Icons" offers Kadenz as well: add it, choose "Kadenz" and paste the address of your profile. The icon is part of your page and loads nothing from Kadenz. While the plugin is off, WordPress shows its icon for sharing instead; the link keeps working.

= How fast changes appear =

Your server keeps an answer of Kadenz for five minutes; if Kadenz cannot be reached, the last answer is shown for at most one hour. Picture copies are deleted when an answer no longer contains them, the profile is gone or no page has built the widget for two days (the next view fetches them again); an hourly task checks this too (WordPress runs such tasks only while the site gets visits). If Kadenz cannot confirm the copies, they are deleted after a day.

This holds for the plugin only. **A page cache stores the finished page and does not run the plugin**, so hidden or removed content can stay visible as long as that cache keeps the page, often for hours or longer. Set the cache to one hour or less for pages with Kadenz content, or empty it; a page kept for more than two days can also miss its pictures. Browsers and content delivery networks may also keep a picture they already loaded. With the embed line, the widget is loaded anew in the browser and a page cache does not hold it back.

Below the widget Kadenz prints a link "Dates via Kadenz" (or to the profile). It is part of what the service delivers.

= How long a page can wait =

In the default mode a page view waits only when something has to be fetched: at most 3 seconds for a widget and about 7 seconds for its pictures, so about 10 seconds for a page with one widget. While Kadenz answers slowly, each further widget can add 3 seconds. If Kadenz or its picture storage cannot be reached or is busy, further requests of that kind pause for at least one minute.

= Shortcode =

`[kadenz slug="your-name" show="events" view="list" theme="site" accent="c9a86f" radius="6" count="4" doors="1" more="1" lang="de"]`

Every attribute is optional. Without it, the value under Settings > Kadenz is used.

= For consent plugins =

The filter `kadenz_embed_html` receives the HTML of each widget, its values and whether "load on click" is on.

== External services ==

This plugin shows content of the service Kadenz (kadenz.live). How it connects depends on Settings > Kadenz > "How the widget is loaded".

**By this website (default).** Your web server asks kadenz.live for the widget: when a page with it is shown and the last answer is older than five minutes, once an hour to check the picture copies, and when you preview the block. After an error it waits at least one minute. The request contains the profile name and the display settings. Kadenz sees the IP address of your server and the user agent "Kadenz-WordPress/version"; your site's address and data about visitors are not sent. Your server also fetches the pictures once from nbg1.your-objectstorage.com/kadenz-media/ (Hetzner, Germany) or kadenz.live, and again after a week.

If you choose "Load from Kadenz on click" for the pictures, no copies are stored. The visitor's browser loads the pictures only after a click on the button; Hetzner or kadenz.live then receive the IP address and user agent, no referrer.

**Embed line.** "Load on click" is on by default: nothing is transferred until the visitor clicks the button. Then, or at once if you switch it off, the visitor's browser loads a script, the widget content and the pictures from Kadenz. Transferred are the IP address, the user agent and the address of the website (Origin header), together with the profile name and display settings. The plugin asks the browser to send no referrer with the script; the browser names the address of the website nevertheless, because script and content come from another site. If an editor opens a page, your server also asks Kadenz whether it offers the widget.

kadenz.live is delivered through Cloudflare, which receives the same data as Kadenz. Following a link in the widget takes the visitor to kadenz.live.

* Terms: https://kadenz.live/legal/agb
* Privacy policy: https://kadenz.live/legal/datenschutz

== Installation ==

1. Upload the plugin folder to `wp-content/plugins/` and activate it.
2. Enter your profile name (slug) under Settings > Kadenz. It is the last part of your profile address; you may also paste the whole address.
3. Add the block "Kadenz" or the shortcode `[kadenz]` to a page.

== Frequently Asked Questions ==

= The widget does not appear =

Open the page while signed in as an editor: a note names the reason. Check the profile name; the profile has to be public on Kadenz. In the default mode your server has to reach https://kadenz.live; if it may not, choose "Embed line". With the embed line, a content security policy has to allow kadenz.live, and plugins that combine or move scripts must leave the script where it is, because the widget draws itself at that place.

== Changelog ==

= 0.1.2 =
* Ready for the plugin directory of WordPress: updates come from there.

= 0.1.1 =
* The core block "Social Icons" offers Kadenz (WordPress 6.9 or later).
* Square brackets in titles and names are shown as text.
* The button of the embed line and the privacy text also name the address of the website.
* A shorter wait when the picture storage cannot be reached.
* Picture copies of widgets that are no longer shown are deleted after two days.
* Deactivating the plugin for a network removes the copies of every site.
* WordPress no longer looks for updates of this plugin in its own directory.

= 0.1.0 =
* First version.
