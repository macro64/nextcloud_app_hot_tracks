# Changelog

## 1.0.15

- A repeated Strava callback no longer leaves a connection error above the activity list when the account is already connected

## 1.0.14

- Administration settings lead with a Strava API application guide: link to strava.com/settings/api, each form field, and the callback domain without a path
- Client ID and client secret are saved on that same page

## 1.0.13

- Author email is no longer published on the App Store page
- App icon is cropped tighter so store thumbnails fill the square

## 1.0.12

- Store description is plain text (the App Store does not render HTML)

## 1.0.11

- App icon for Nextcloud and the App Store

## 1.0.10

- Store description covers sync, heatmap, bikerouter.de and the shared API subscription

## 1.0.9

- Administration settings hold only the shared login for the server
- Login service URL is hidden behind a “Strava Auth-Proxy” checkbox
- Personal settings hold the Strava ID and the Strava connect and disconnect buttons

## 1.0.8

- Fix client-secret handling: do not treat undecryptable ciphertext as “still set”, and never re-encrypt broken secrets
- Trim pasted client secrets on save

## 1.0.7

- GPX export includes heart rate when Strava provides it (Garmin TrackPointExtension)
- Activity detail chart shows elevation plus speed and heart rate when available

## 1.0.6

- Heatmap time range and activity filter moved into the main header controls
- Clearer Sync / Download labels; disconnect also available on the admin page when the admin is connected

## 1.0.5

- Clearer stepwise onboarding in the app and personal settings; secondary options stay collapsed
- Admin page defaults to “nothing to configure”; shared login and operator URLs are tucked away
- Disconnect Strava from the app and personal settings
- OAuth callback no longer depends only on the PHP session (fixes failed connects behind proxies)
- German translations for the new setup copy

## 1.0.4

- OSM map tiles work under Nextcloud's `Referrer-Policy: no-referrer` via Leaflet `referrerPolicy`
- Empty-state markup under the heatmap and activity list no longer leaks Vue source into the UI

## 1.0.3

- Personal auth proxy settings save the proxy client id and secret directly, so the form no longer depends on the inline script

## 1.0.2

- README and store copy in English
- UI strings follow the Nextcloud l10n standard, with English as the source language and German in `l10n/de`

## 1.0.1

- The admin client secret and webhook token are stored encrypted with `ICrypto` (existing plaintext values are migrated on read)
- Auth proxy URLs reject private and reserved IP literals and embedded credentials
- The sync API no longer returns internal exception text to the client

## 1.0.0

- Per-person Strava connection, direct or through an auth proxy
- Sync for the last month, the last year, five years, or the full history
- Sport filters, a week overview with a heatmap, GPX export, and a copy into a chosen folder
- Webhooks for created, updated, and deleted activities
