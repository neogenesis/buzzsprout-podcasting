=== Buzzsprout Podcasting ===
Contributors: molehill
Donate link: http://www.buzzsprout.com/
Tags: audio, audio player, Blubrry, buzzsprout, castmyblog, embed, enclosure, episode, episodes, feed, feedburner, flash, flv, id3, HTML5, HTML5 audio, iphone, iTunes, m4v, media, mediacaster, media player, mp3, MP4, music, player, plugin, podbean, podcast, podcast.de, podcaster, podcasting, podlove, post, posts, rss, rss2, seriously simple podcasting, simple, simple podcasting, social, soundcloud, statistics, stats, webm, WP-boxCast, youtube, zune
Requires at least: 2.7
Tested up to: 6.6.2
Stable tag: 1.9.0

Automatically import and manage podcast episodes from Buzzsprout RSS feeds. Supports multiple feeds, creates podcast post types with episode metadata, and syncs episodes hourly.

== Description ==
[Buzzsprout](http://www.buzzsprout.com) is the best way to publish a podcast online. From secure and reliable hosting to full iTunes support, HTML5 players, show statistics, and of course, this WordPress plugin, Buzzsprout has everything you need to publish and promote your podcast!

= The Buzzsprout WordPress Plugin =
The Buzzsprout podcasting plugin automatically imports your podcast episodes from your Buzzsprout RSS feeds and creates them as WordPress posts. It supports multiple RSS feeds, creates podcast categories automatically, and syncs episodes every hour.

= New Features in Version 1.9.0 =

* **Podcast Post Type**: Episodes are now imported as a custom post type "podcast" with full WordPress post functionality
* **Multiple RSS Feeds**: Add multiple podcast RSS feeds - each feed creates its own podcast category
* **Automatic Category Creation**: Each RSS feed automatically creates a podcast category named after the podcast title
* **Category Metadata**: Podcast images and descriptions are automatically synced to category metadata
* **Episode Metadata**: Episode MP3 URLs and duration are stored as post meta for easy access
* **Automatic Migration**: Episodes are automatically imported from RSS feeds every hour via WP Cron
* **Migration Logging**: Comprehensive logging system tracks all migration activities
* **Manual Sync**: Trigger manual sync from the settings page
* **Unique Episode Detection**: Prevents duplicate episodes based on episode title

* Comes free with all Buzzsprout plans
* Is easy to install into your WordPress dashboard
* Works with all self hosted (WordPress.org) accounts

You can learn more about Buzzsprout and create a FREE account at
[www.buzzsprout.com](http://www.buzzsprout.com).

= More reasons you’ll love Buzzsprout: =

= Secure Hosting Dedicated to Your Podcast =
Whether you have a large show or you’re just getting started, a hosting provider is an important piece to a successful podcast. Why? It’s built specifically for your podcast. From upload speeds to download speeds, audio optimization, tagging and show statistics, Buzzsprout helps your podcast grow.

= Complete iTunes Support =
A full interactive walkthrough on how to submit your podcast feed to iTunes and get your podcast published in the world’s largest podcast catalog.

* iTunes podcast specifications support
* Byte-range request support
* Optimized show description and tagging
* Upload iTunes artwork

= Podcast Migration Tool =
Want to switch from your old podcast hosting server?  Buzzsprout’s podcast migration tool lets you drop your feed URL in Buzzsprout, then takes care of the rest.

= FeedBurner =
Buzzsprout allows you to have as much control over your RSS feed as you want by providing you with a feed that can be run through FeedBurner.

= HTML5 and Flash Audio Players =
Choose from 3 HTML5 and Flash audio players to embed in your wordpress site. All players automatically update every time you publish a new episode.

= Play Count Statistics =
Tracking your show’s growth is important. Buzzsprout provides statistics like podcast plays over time, all time plays, and play count trend so you can see the response to each episode over time.

= Want to Learn More About Starting a Podcast? =
Learn how with Buzzsprout’s free [how to create a podcast guide](http://www.buzzsprout.com/resources/how-to-start-your-own-podcast/).

== Installation ==
1. Download the plugin
2. Extract into a folder
3. Upload the entire folder to `wp-content/plugins/` directory of your WordPress installation
4. Enable it via Plugins panel
5. Go to Settings->Buzzsprout Podcasting and add one or more RSS feed URLs
6. Episodes will automatically sync every hour, or you can trigger a manual sync from the settings page

== Screenshots ==
1. Buzzsprout’s simple wordpress plugin sits in your “add media” bin and fetches episodes from your Buzzsprout account for easy embedding into your pages or posts.
2. More than just a plugin, Buzzsprout provides beautifully designed HTML5 Audio Players (with Flash and Silverlight fallback) options for embedding.
3. The large player automatically updates with your newest episodes and can be customized to only fetch episodes with specific tags.

= Usage =

= Automatic Episode Import =
1. Add one or more RSS feed URLs in Settings->Buzzsprout Podcasting
2. Episodes will automatically sync every hour from your RSS feeds
3. Each RSS feed creates a podcast category automatically (named after the podcast title)
4. Episodes are imported as "podcast" post type with the following data:
   * Episode title → Post title
   * Episode description → Post content
   * Episode date → Post date
   * Episode MP3 URL → Stored in post meta `_podcast_episode_mp3_url`
   * Episode duration → Stored in post meta `_podcast_episode_duration`
5. View imported episodes in the "Podcasts" menu in your WordPress admin
6. Check migration logs in the settings page to monitor sync activity

= Manual Episode Embedding (Legacy Feature) =
1. The Buzzsprout Podcasting plugin drops a new option into your "Add Media" window. Click the add media icon and then select the "Buzzsprout Podcasting" tab to select the episode you would like to include within your post.
2. Once you select the episode you would like to include, a shortcode will be added to your post. You can feel free to move this around, to wherever you would like the episode to appear within your post.

== Changelog ==
= 1.9.0 =
* Major update: Added automatic episode migration from RSS feeds
* New podcast post type for managing episodes
* Support for multiple RSS feeds
* Automatic podcast category creation from RSS feeds
* Category images and descriptions synced from RSS
* Episode metadata (MP3 URL and duration) stored as post meta
* WP Cron integration for hourly automatic sync
* Migration logging system for monitoring
* Manual sync button in settings
* Unique episode detection to prevent duplicates

= 1.8.7 =
* Fix for shortcode tag insertion bug

= 1.8.6 =
* Updated for latest version of WordPress 6.4

= 1.8.5 =
* Updated to sanitize shortcodes

= 1.8.4 =
* Updated for latest version of WordPress 6.3.2

= 1.8.3 =
* Updated for latest version of WordPress 6.1.1

= 1.8.2 =
* Updated for latest version of WordPress 5.4

= 1.8.1 =
* Fix for episode selection bug

= 1.8 =
* Fix for RSS items not loading

= 1.7 =
* Fix for MIME type bug

= 1.6 =
* Improved support for page caching

= 1.5 =
* Compatibility with prefix urls

= 1.4 =
* Updated for latest version of WordPress 5.2.3

= 1.3.2 =
* Buzzsprout has a new format for RSS Feed URLs.
* Please install this update and then log into your Buzzsprout account to get your new feed URL.
* Feed URLs now start with https://feeds.buzzsprout.com/...

= 1.3.1 =
* Updated for new Buzzsprout feed URLs.

= 1.3 =
* Updated for latest version of WordPress 4.9.5

= 1.2.8 =
* Update for latest RSS feed validator

= 1.2.7 =
* Update for latest WordPress with https support
* https fix

= 1.2.6 =
* Fix to work with new GUID

= 1.2.5 =
* Updated code for latest wordpress

= 1.2.4 =
* Enhancement for latest wordpress build

= 1.2.3 =
* Added a few new icons and a link to review the plugin

= 1.2.2 =
* Resolved an issue where latest episodes were not appearing immediately

= 1.2.1 =
* Updated for Buzzsprout new HTML5 Audio Player
* Compatability update for PHP 5.4x

= 1.2 =
* Reworked the plugin to adhere to changes to WordPress core when version 3.3.1 was released.
* Now adds a tab to the media upload Thickbox

= 1.0.1 =
* New episodes are now immediately available - prevents RSS cache

= 1.0 =
* Initial version

== Upgrade Notice ==

= 1.9.0 =
Major update with automatic episode migration. Episodes from your RSS feeds will now be automatically imported as podcast posts. Multiple RSS feeds are now supported, and each feed creates its own podcast category. Check the settings page for migration logs and manual sync options.

= 1.8.5 =
Updated for latest version of WordPress 6.4

= 1.8.5 =
Updated to sanitize shortcodes

= 1.8.4 =
Updated for latest version of WordPress 6.2.3

= 1.8.2 =
Updated for latest version of WordPress 5.4

= 1.8.1 =
Fix for episode selection bug

= 1.8 =
Fix for RSS items not loading

= 1.7 =
Fix for MIME type bug

= 1.6 =
Improved support for page caching

= 1.5 =
Compatibility with prefix urls

= 1.4 =
Updated for latest version of WordPress 5.2.3

= 1.3.2 =
Buzzsprout has a new format for RSS Feed URLs. Please install this update and then log into your Buzzsprout account to get your new feed URL. It will start with https://feeds.buzzsprout.com/...

= 1.3.1 =
Buzzsprout has a new format for RSS Feed URLs. Please install this update and then log into your Buzzsprout account to get your new feed URL. It will start with https://feeds.buzzsprout.com/...

= 1.3 =
Updated for latest version of WordPress 4.9.5

= 1.2.8 =
This version fixes an issue with validating RSS feeds.

= 1.2.7 =
This version fixes an issue where your shortcode may not work if your site runs https.

= 1.2.2 =
This version fixes an issue where your latest episode may not appear within your media browser immediately.

= 1.2.1 =
This version fixes an issue when running PHP 5.4x

= 1.2 =
This version fixes the issue where the icon would not display and changed the implementation to add a new tab to the media upload tabbed Thickbox.

= 1.0.1 =
This version fixes an issue where newly uploaded episodes would not immediately show up on the episode list within WordPress.
