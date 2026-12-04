=== n8n helyi webhook ===
Tags: webhook, authentication, forms, local development
Requires at least: 5.9
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Exact URL exceptions for local webhooks and outgoing X-Webhook-Key authentication.

== Description ==

Configure the plugin under Settings > n8n helyi webhook.

* The local exception permits one exact RFC 1918 IPv4 webhook URL through WordPress HTTP API URL validation.
* Header Auth independently adds X-Webhook-Key to one exact configured webhook URL.
* Supports /webhook-test/ and /webhook/ endpoint paths.
* Works with Elementor Pro's webhook action and other callers using the WordPress HTTP API.
* Existing 1.0.0 local settings are retained. Header Auth defaults to off.
* The saved key is not rendered back into the settings page. Leave it blank to retain it.
* Changing the authenticated URL requires re-entering the key or deleting it.
* Authenticated requests do not follow redirects to prevent forwarding the key.

== Installation ==

Upload the ZIP through Plugins > Add New > Upload Plugin and activate it.
For an existing installation, select the option to replace the installed version.
Open Settings > n8n helyi webhook and save your settings.

For n8n Header Auth, use Name X-Webhook-Key and set Value to the same secret.
Use a randomly generated 32-512 character printable ASCII secret without spaces.
Both sides must use the same key.
The sender URL must match the configured URL exactly.
When switching from test to production, update the form and the plugin URL.
Publish the n8n workflow for continuous production requests.

For public endpoints use HTTPS. Local HTTP requests send the key without transport encryption.
If using local HTTP, the separate local URL exception must also be configured and enabled.
Move the earlier manually installed n8n-local-demo.php outside wp-content/mu-plugins.

== Data handling ==

The plugin stores configuration and the secret in the site's WordPress options database.
Database backups therefore contain the key. Access to settings requires manage_options.
The plugin uses WordPress Settings API nonce and capability checks.
The plugin itself does not send telemetry or perform background requests.
When a caller requests the configured endpoint, WordPress sends that caller's payload
and the configured key to the endpoint selected by the administrator.
The plugin does not create an n8n account or supply a hosted service.
Learn about n8n at https://n8n.io/ and WordPress HTTP API at
https://developer.wordpress.org/plugins/http-api/.

== Frequently Asked Questions ==

= Does turning off Header Auth remove the saved key? =
No. It stops the plugin adding the header. Use the delete checkbox to remove the key.
Remove any duplicate custom authentication snippet if it adds the same header separately.

= Does uninstalling remove configuration? =
This version retains configuration. Delete the n8n_helyi_webhook option explicitly
if you want to remove stored settings and the saved key.

= Is this already accepted by WordPress.org? =
No. This is a development release for testing. Directory submission, internationalization,
Plugin Check and review remain separate release work.

== Changelog ==

= 1.1.0 =
* Independent Header Auth settings for an exact local or HTTPS webhook endpoint.
* Hidden saved key, explicit key deletion, URL validation and redirect protection.
* Retained the local exception and existing 1.0.0 options.

= 1.0.0 =
* Local webhook exception and administrator settings page.
