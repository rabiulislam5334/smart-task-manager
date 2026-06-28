# Smart Task Manager

A lightweight, Plugin Directory–ready WordPress plugin that lets site administrators
create, edit, filter, and track tasks from a dedicated wp-admin page.

---

## Part 1 – Written Plan

### What the plugin does and how it works

Smart Task Manager adds a **"Task Manager"** top-level menu to the WordPress admin.
From that single page an administrator can:

- **Add a task** – enter a title, set status, priority, and an optional due date.
- **Edit a task** – update any field at any time.
- **Filter tasks** – view All / Pending / Completed with live counts.
- **Delete a task** – permanently removes the post and its meta (no Trash round-trip).
- **View all tasks** – a styled table showing title, status badge, priority badge, due date, creation date, and action buttons.
- **See overdue tasks** – pending tasks past their due date are highlighted automatically.
- **Dashboard Widget** – a glanceable overview of task counts and the 5 most recent tasks on the WordPress Dashboard.

All form interactions use the standard WordPress `admin-post.php` → nonce check → DB write → `wp_safe_redirect` pattern.
Notices are stored in a per-user transient (not exposed in the URL).

### File and folder structure

```
smart-task-manager/
├── smart-task-manager.php                ← Plugin header, constants, bootstrap
├── uninstall.php                         ← Cleans all data on plugin deletion
├── includes/
│   ├── class-stm-post-type.php           ← CPT registration
│   ├── class-stm-admin.php               ← Menu, form handling, table rendering
│   └── class-stm-dashboard-widget.php    ← WP Dashboard Widget
├── assets/
│   ├── css/
│   │   └── admin.css                     ← Scoped admin + widget + responsive styles
│   └── js/
│       └── admin.js                      ← Admin JS (placeholder, ready for extension)
├── languages/                            ← Ready for .pot translation files
└── README.md                             ← This file
```

### How tasks are stored – Custom Post Type (CPT)

Tasks are stored as a **Custom Post Type** (`stm_task`) rather than WordPress options.

| Concern | CPT choice |
|---|---|
| **Scalability** | `get_posts()` handles thousands of rows; `get_option()` loads everything at once |
| **Native integration** | Inherits WP capability system without custom tables |
| **Extendability** | Future features (categories, due dates, priorities) slot in naturally |
| **Best practice** | WordPress Handbook recommends CPT for structured, repeating data |

Each task stores three post-meta keys:

| Key | Values |
|---|---|
| `_stm_status` | `pending` \| `completed` |
| `_stm_priority` | `high` \| `medium` \| `low` |
| `_stm_due_date` | `YYYY-MM-DD` (optional) |

The CPT is **not public** (`'public' => false`, `'show_ui' => false`),
so tasks never appear in front-end queries or default admin screens.

### Plugin Directory readiness

| Standard | Implementation |
|---|---|
| **Coding standards** | WordPress PHP Coding Standards – Yoda conditions, proper spacing, DocBlocks |
| **Naming conventions** | Prefix `stm_` on all functions, hooks, meta keys, and CSS classes; classes named `STM_*` |
| **Security** | Nonce on every form; `check_admin_referer()`; capability checks; all output escaped; all input sanitised; date validated via `DateTime::createFromFormat()` |
| **i18n** | Every user-facing string in `__()` / `_x()` / `esc_html_e()` with literal `'smart-task-manager'` text domain (no constants, for `.pot` compatibility) |
| **No hardcoded values** | Plugin URL/path via constants; date format reads `get_option('date_format')` |
| **Asset loading** | CSS/JS enqueued only on the plugin's own admin page |
| **Direct-access guard** | `if ( ! defined( 'ABSPATH' ) ) { exit; }` at the top of every file |
| **Notices** | Stored in a per-user transient — never exposed in the URL |
| **Uninstall** | `uninstall.php` deletes all `stm_task` posts, meta, and transients on plugin deletion |
| **Activation / deactivation** | Hooks flush rewrite rules correctly |

---

## Part 2 – Installation

1. Download the ZIP file.
2. In WordPress admin go to **Plugins → Add New → Upload Plugin**.
3. Choose the ZIP file and click **Install Now**, then **Activate**.
4. A new **Task Manager** item appears in the left-hand admin menu.
5. A **Task Manager – Overview** widget appears on the WordPress Dashboard.

---

## How tasks are stored

Tasks are WordPress custom posts of type `stm_task`.
Status, priority, and due date are stored as post-meta keys.
No custom database tables are created.
All data is removed automatically when the plugin is deleted.

---

## Features

- ✅ Add tasks with title, status, priority, and optional due date
- ✅ Edit existing tasks
- ✅ Delete tasks with confirmation prompt
- ✅ Filter tasks by All / Pending / Completed (with counts)
- ✅ Priority levels: High / Medium / Low (colour-coded badges)
- ✅ Overdue detection — pending tasks past due date are highlighted
- ✅ Dashboard Widget with task summary and recent task list
- ✅ Transient-based notices (not exposed in URL)
- ✅ Responsive table for mobile screens
- ✅ Fully internationalised — translation-ready
- ✅ Clean uninstall — no data left behind

---

## AI tools used

Claude (Anthropic) was used to assist with code structure, security review,
feature planning, and documentation. All logic was reviewed and understood before inclusion.

---

## Requirements

- WordPress 6.0+
- PHP 8.0+

## License

GPL-2.0-or-later — see <https://www.gnu.org/licenses/gpl-2.0.html>

---

## Changelog

### 1.2.0
- Added Priority field (High / Medium / Low) with colour-coded badges
- Added Due Date field with overdue detection and highlighting
- Added Dashboard Widget showing task counts and recent tasks
- Notices now use per-user transients (no longer exposed in URL)
- Fixed i18n: text domain is now a literal string in all translation functions
- Optimised: all tasks fetched in one query; counts derived in PHP
- Added `uninstall.php` for clean data removal on plugin deletion
- Added responsive table styles for mobile screens

### 1.1.0
- Initial release with Add / Edit / Delete / Filter functionality
