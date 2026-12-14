# seljeDrive Document Library for OneDrive

A WordPress plugin that displays a shared OneDrive (Personal) folder in the frontend as an explorer-style document library via shortcode, using Microsoft Graph.

Full documentation, the Microsoft app registration guide, FAQ, privacy/third-party service details and changelog are in [readme.txt](readme.txt).

## Features

- Embed a shared OneDrive folder as a browsable document library
- Breadcrumb navigation and search within the folder
- Open and download actions (configurable)
- Optional thumbnails/icons
- Access control per library: public, logged-in users, or specific roles

## Installation

Upload a plugin ZIP via `Plugins -> Add New -> Upload Plugin` and activate it. Then go to `Settings -> seljeDrive Document Library for OneDrive` to connect Microsoft and create libraries. Embed a library with the shortcode shown in the Libraries list:

```text
[so_doc_library id="YOUR_LIBRARY_ID"]
```

Connecting Microsoft needs your own app registration in the Azure Portal; the steps are in [readme.txt](readme.txt).

## Support the project

Find this free plugin useful? You can support my work by [buying me a coffee](https://buymeacoffee.com/seljesoft).

## License

MIT. You are free to use, change and share this code, also in your own and commercial projects, as long as you keep the copyright notice: "Copyright (c) Seljenes Konsult (seljeSoft)". See [LICENSE.txt](LICENSE.txt).

OneDrive and Microsoft are trademarks of Microsoft Corporation. This plugin is not affiliated with or endorsed by Microsoft. WordPress is a trademark of the WordPress Foundation. This plugin is not affiliated with or sponsored by the WordPress Foundation.
