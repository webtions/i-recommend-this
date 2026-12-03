# I Recommend This - Overview

## Purpose and Key Features

"I Recommend This" is a WordPress plugin that adds a recommendation/like system to posts. It allows visitors to like content without commenting, tracks recommendation counts, and provides tools to display popular posts.

### Key Features

- Like/recommend buttons for posts with a simple click interaction
- Recommendation counter with customizable display options
- Most recommended posts widget for displaying popular content
- Shortcodes for displaying recommendation buttons and top posts
- Gutenberg block integration for modern WordPress sites
- GDPR compliance options including IP anonymization
- Extensive developer hooks for customization

## File Structure

```
i-recommend-this/
├── admin/                                # Admin functionality
│   ├── class-themeist-irecommendthis-admin.php               # Admin class, settings menu
│   ├── class-themeist-irecommendthis-admin-settings.php      # Settings handler
│   ├── class-themeist-irecommendthis-admin-db-tools.php      # DB tools
│   ├── class-themeist-irecommendthis-admin-ui.php            # Settings page and tabs
│   ├── class-themeist-irecommendthis-admin-post-columns.php  # "Likes" column in the posts list
│   ├── class-themeist-irecommendthis-admin-plugin-links.php  # Plugin row links
│   ├── index.php                         # Directory guard file
├── assets/                               # Frontend and admin assets (hand-written, not built)
│   ├── css/
│   │   ├── irecommendthis.css            # Default style (thumb)
│   │   ├── irecommendthis-heart.css      # Heart style
│   │   ├── admin-settings.css            # Admin styles
│   ├── js/
│   │   ├── irecommendthis.js             # Main frontend JS
│   │   ├── admin-tabs.js                 # Admin tabs JS
│   │   ├── test/                         # Jest tests for irecommendthis.js (not shipped)
├── blocks/                               # Block editor components
│   ├── blocks.php                        # Block registration and editor assets
│   ├── recommend/                        # Recommendation block
│   │   ├── block.php                     # Block registration and render callback
│   │   ├── build/                        # Compiled block (output of npm run build)
│   │   │   ├── block.json                # Copied from src by the build
│   │   │   ├── index.asset.php           # Asset dependencies
│   │   │   ├── index.js                  # Compiled JavaScript
│   │   ├── src/                          # Block source files
│   │   │   ├── block.json                # Block configuration
│   │   │   ├── index.js                  # Block implementation
├── core/                                 # Core functionality
│   ├── class-themeist-irecommendthis.php              # Main plugin class
│   ├── class-themeist-irecommendthis-ajax.php         # AJAX processing
│   ├── class-themeist-irecommendthis-db-upgrader.php  # Database management
│   ├── class-themeist-irecommendthis-shortcodes.php   # Shortcodes and button HTML
│   ├── functions.php                                  # Template functions
├── public/                               # Public-facing functionality
│   ├── class-themeist-irecommendthis-public.php            # Public class
│   ├── class-themeist-irecommendthis-public-assets.php     # Asset loading
│   ├── class-themeist-irecommendthis-public-display.php    # Auto-append to content
│   ├── class-themeist-irecommendthis-public-processor.php  # Vote processing
│   ├── class-themeist-irecommendthis-widget-most-recommended.php # Widget
├── languages/
│   ├── i-recommend-this.pot              # Translation template
├── tests/php/                            # PHPUnit tests (not shipped)
├── bin/install-wp-tests.sh               # Installs the WordPress test suite (not shipped)
├── docs/                                 # These GitHub-only docs
├── .github/                              # Workflows and sync scripts
├── .wordpress-org/                       # WordPress.org banner, icon, screenshots
├── i-recommend-this.php                  # Main plugin file
├── readme.txt                            # WordPress.org readme
├── readme.md                             # GitHub readme
```

Each folder (`admin/`, `assets/`, `assets/css/`, `assets/js/`, `blocks/`, `blocks/recommend/`, `blocks/recommend/src/`, `core/`, `languages/`, `public/`) and the plugin root also contain an `index.php` guard file. The dev config files in the root (`package.json`, `composer.json`, `.nvmrc`, `phpcs.xml`, `phpstan.neon.dist`, `phpstan-baseline.neon`, `SECURITY.md`) are not part of the released plugin (see `.distignore`).

`blocks/recommend/build/index.php` is created by the `prebuild` script when you run `npm run build`. It is not committed.

## Core Architecture

The plugin uses a modern component-based architecture that separates responsibilities into distinct classes. The main plugin file (`i-recommend-this.php`) acts as the entry point that initializes the core class and all required components.

Each component focuses on a specific functionality:

1. **Core Plugin Class** (`Themeist_IRecommendThis`)
   - Initializes the plugin
   - Manages activation hooks
   - Loads translations
   - Sets up core hooks
   - Migrates settings from older versions

2. **Database Management** (`Themeist_IRecommendThis_DB_Upgrader`)
   - Creates and updates database tables
   - Handles schema changes
   - Manages IP anonymization
   - Performs database optimization

3. **Admin Components**
   - Settings management
   - UI rendering
   - Database tools
   - Post columns integration

4. **Public Components**
   - Frontend asset loading
   - Display handling
   - Recommendation processing
   - Widget functionality

5. **AJAX Processing** (`Themeist_IRecommendThis_Ajax`)
   - Processes recommendation requests
   - Validates security nonces
   - Returns updated recommendation counts

## Database Structure

### Custom Table

**Table**: `{prefix}irecommendthis_votes`

| Column  | Type          | Description                              |
|---------|---------------|------------------------------------------|
| id      | MEDIUMINT(9)  | Auto-increment primary key               |
| time    | TIMESTAMP     | When the vote was cast                   |
| post_id | BIGINT(20)    | The ID of the recommended post           |
| ip      | VARCHAR(255)  | Anonymized IP address of the voter       |

**Indexes**:
- Primary key on `id`
- Index on `post_id`
- Index on `time`

### WordPress Data

**Post Meta**:
- `_recommended` - Recommendation count for each post

**Options**:
- `irecommendthis_settings` - Plugin settings
- `irecommendthis_db_version` - Database version for schema updates (current value `3.0.0`)
- `dot_irecommendthis_db_version` - Legacy database version option, read if the new one is not set
- `dot_irecommendthis_settings` - Legacy settings option, copied to `irecommendthis_settings` if the new one is empty
- `irecommendthis-version` - Plugin version
- `irecommendthis_ip_migration_complete` - Flag for IP anonymization completion
- `irecommendthis_ip_migration_progress` - Number of rows processed while anonymizing IPs
- `irecommendthis_ip_migration_error` - Error message if the IP anonymization stalls
- `irecommendthis_db_error` - Set when the votes table could not be created
- `irecommendthis_db_update_success` / `irecommendthis_db_update_error` - Time of the last DB update result

**Cookie**:
- `irecommendthis_{post_id}` - Set per post when a visitor recommends it (one year, `HttpOnly`, `SameSite=Strict`). Removed on unrecommend

**AJAX**:
- Action `irecommendthis` (`wp_ajax_irecommendthis` and `wp_ajax_nopriv_irecommendthis`), nonce action `irecommendthis-nonce`

## Recommendation Process Flow

The recommendation process follows this workflow:

1. **User Interaction**:
   - User clicks recommendation button
   - JavaScript intercepts click

2. **AJAX Request**:
   - JS sends AJAX request with post ID, nonce, and state information
   - Includes unrecommend flag if already recommended

3. **Server Processing**:
   - AJAX handler validates request
   - Checks for existing recommendation (cookie/IP)
   - Updates recommendation count
   - Stores anonymized IP (if enabled) and sets cookie
   - Generates updated HTML

4. **UI Update**:
   - JS updates button state and count
   - Changes active state and appearance
   - Updates aria-label and title attributes for accessibility

5. **Cache Clearing**:
   - `irecommendthis_after_process_recommendation` action fires
   - Cache clearing functions can be triggered for the specific post
   - Ensures visitors see updated recommendation counts even with caching