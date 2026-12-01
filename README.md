# Sortly Waste Guide — WordPress theme

A responsive smart waste-sorting guide with photo upload, camera capture, and disposal recommendations.

## Install

This repository root is the theme directory. To install from a ZIP, create a ZIP containing these files at its top level:

- `style.css`
- `index.php`
- `functions.php`
- `app.js`

In WordPress, go to **Appearance → Themes → Add New → Upload Theme**, upload the ZIP, and activate **Sortly Waste Guide**.

## Configure image AI

After activating the theme, open **Settings → Sortly AI** in WordPress. Add an HTTPS OpenAI-compatible vision chat-completions endpoint, model name, and API key. The key remains server-side in WordPress; it is not exposed to visitors. The classifier sends a selected image to that provider only after the visitor requests analysis. Provider usage may incur charges. The public endpoint limits each IP to 12 requests per minute and accepts images up to 5 MB.

Without API credentials, visitors can still choose an item category manually to get disposal guidance. The model identifies material category and item; disposal guidance is a general built-in guide and may differ from local rules. Verify local collection requirements.
