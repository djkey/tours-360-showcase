# 3D Tour Showcase

WordPress plugin for managing and displaying 360 tours by categories.

The plugin is optimized for performance: on page load it renders only category title and tour buttons. The 360 scene is initialized only after clicking a button, inside a modal viewer.

## Features

- Categories (groups) with title and optional description
- Tours inside categories with title, optional description, and panorama URL
- Frontend output as elegant tour buttons
- Modal 360 viewer (Pannellum) opened on click
- Group display modes:
  - Equal blocks (multiple in row)
  - One button per row
- Sorting:
  - A-Z
  - Z-A
  - Date descending
  - Date ascending
  - Manual drag-and-drop
- Per-tour visibility toggle
- Per-tour viewer settings:
  - Initial yaw
  - Initial pitch
  - Initial hfov (zoom)
  - Show/hide controls
  - Auto-rotate on open

## Shortcode

```text
[t360_group id="123"]
```

Replace `123` with your group ID.

## Quick Local Test (Docker)

```bash
git clone https://github.com/djkey/tours-360-showcase.git
cd tours-360-showcase/docker-start && docker compose up -d
```

Then open http://localhost:8090, finish WordPress setup, and activate plugin **3D Tour Showcase**.

## Installation (Production)

1. Download plugin ZIP from Releases.
2. WordPress admin -> Plugins -> Add New -> Upload Plugin.
3. Upload ZIP and activate **3D Tour Showcase**.
4. Create groups/tours in admin menu **3D Тури**.

## Requirements

- WordPress 6.0+
- PHP 8.0+

## License

GPL-2.0-or-later

## Author

Oleksandr Samuskov
