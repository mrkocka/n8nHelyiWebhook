# n8n Local Webhook for WordPress

[Magyar leírás](README.hu.md)

A WordPress plugin for connecting form submissions and other outbound WordPress HTTP API requests to self-hosted n8n workflows. It supports local development with a private IPv4 endpoint and optional header authentication for a configured n8n webhook.

## How it works

| Feature | Behavior |
| --- | --- |
| Local webhook access | Adds a WordPress URL-validation exception for one exact RFC 1918 IPv4 webhook URL, including its configured port. |
| Header authentication | Adds `X-Webhook-Key` to requests for one exact configured webhook URL and disables redirects on those requests. |
| WordPress settings | Uses the Settings API and requires `manage_options`. Local access and authentication can be enabled independently. |

Both features support the n8n `/webhook-test/` and `/webhook/` paths. The plugin works with callers that use the WordPress HTTP API, such as Elementor Pro’s Webhook action.

## Installation

[Download the plugin ZIP from mrkocka.hu](https://mrkocka.hu/download.php?slug=project-download-n8n-helyi-webhook)

Requires WordPress 5.9 or later and PHP 7.4 or later. The plugin’s settings screen is in Hungarian.

1. Copy the repository files into `wp-content/plugins/n8n-helyi-webhook/` so that `n8n-helyi-webhook.php` is directly inside that folder.
2. Activate **n8n helyi webhook** under **Plugins**.
3. Open **Settings → n8n helyi webhook**.

## Try it with n8n

1. Create an n8n workflow with a Webhook node that accepts POST. Copy its test URL and select **Listen for test event**.
2. For a private IPv4 endpoint, enable **Helyi tesztelés** in WordPress and paste the full test URL. For example, `http://192.168.1.50:5678/webhook-test/contact-form`. The WordPress server must be able to reach the address.
3. For authentication, select **Header Auth** in the n8n Webhook node and set the header name to `X-Webhook-Key`. Use the same randomly generated secret on both sides. In WordPress, enable **Header Auth** and enter the full webhook URL and the secret. The plugin accepts 32–512 printable ASCII characters without spaces.
4. Configure Elementor Pro’s Webhook action with the same URL, submit the form, and inspect the received payload in n8n.
5. For continuous use, publish the n8n workflow and replace the test URL with the production URL in the sender and applicable plugin settings. Re-enter the key when changing the authenticated URL.

The key is stored in the WordPress options database and included in database backups. Use HTTPS for public endpoints. On a private HTTP endpoint, the key travels without transport encryption.

## Source and license

The plugin is distributed under [GPL-2.0-or-later](LICENSE). See [readme.txt](readme.txt) for the changelog and more information about configuration and data handling.
