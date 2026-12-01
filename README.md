# Sortly Waste Guide — WordPress theme

A responsive smart waste-sorting guide with photo upload, camera capture, and disposal recommendations.

## Install

This repository root is the theme directory. To install from a ZIP, create a ZIP containing these files at its top level:

- `style.css`
- `index.php`
- `functions.php`
- `app.js`

In WordPress, go to **Appearance → Themes → Add New → Upload Theme**, upload the ZIP, and activate **Sortly Waste Guide**.

## Classifier status

The current classifier is a demo. It infers a few categories from an uploaded file's name and otherwise returns general waste. It does not analyze image pixels or call an AI service. Actual AI classification requires connecting a vision model/API. Disposal advice is general; local recycling rules can differ.
