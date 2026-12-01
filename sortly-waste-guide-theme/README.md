# Sortly Waste Guide — WordPress theme

A standalone WordPress theme version of the Sortly smart waste guide.

## Install

1. Zip the `sortly-waste-guide-theme` folder (the ZIP must contain `style.css`, `index.php`, `functions.php`, and `app.js` at its root).
2. In WordPress, open **Appearance → Themes → Add New → Upload Theme** and upload the ZIP.
3. Activate **Sortly Waste Guide**.

The theme enqueues its own CSS and JavaScript, adds standard document title support, and provides the responsive photo-upload and camera interface.

## Important: classifier status

The current front-end classification is a demo. It infers a few categories from the uploaded file name and otherwise returns general waste; it does not analyze image pixels or contact an AI service. A real classifier requires connecting a vision model/API and, ideally, a local recycling-rules source. The included disposal advice is general and local rules can differ.
