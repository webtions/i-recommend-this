# I Recommend This - Technical Reference

This document provides a technical reference for the functions, methods, and classes available for developers.

## Public Functions

### Template Tags

#### `irecommendthis()`

Displays or returns the recommendation button for a post.

```php
irecommendthis( $id = null, $should_echo = true, $wrapper = true )
```

**Parameters:**
- `$id` (int|null): The post ID. If null, the current post ID is used.
- `$should_echo` (bool): Whether to echo the output (true) or return it (false).
- `$wrapper` (bool): Whether to wrap the output in a container div.

**Returns:**
- (string|void): The recommendation button HTML if `$should_echo` is false.

**Example:**
```php
// Display recommendation button for current post
irecommendthis();

// Get HTML for a specific post without wrapper
$button = irecommendthis( 123, false, false );
```

#### `dot_irecommendthis()`

Backward compatibility function for the old function name. Deprecated as of version 4.0.0.

```php
dot_irecommendthis( $id = null, $should_echo = true, $wrapper = true )
```

Same parameters and return values as `irecommendthis()`. It logs a deprecation message only when `WP_DEBUG` and `WP_DEBUG_LOG` are on.

## Shortcodes

### `[irecommendthis]`

Displays a recommendation button.

**Attributes:**
- `id` (int): Post ID. Default: current post ID
- `use_current_post` (bool): Whether to use the current post in loops. Default: false
- `wrapper` (bool): Whether to add a wrapper div. Default: true

**Example:**
```
[irecommendthis id="123" wrapper="true"]
```

The legacy shortcode `[dot_recommends]` is registered to the same handler and takes the same attributes.

### `[irecommendthis_top_posts]`

Displays a list of the most recommended posts.

**Attributes:**
- `container` (string): HTML element to use for each item. Default: "li"
- `number` (int): Number of posts to display. Default: 10
- `post_type` (string): Post type to display. Default: "post"
- `year` (int): Filter by year. Default: empty
- `monthnum` (int): Filter by month. Default: empty
- `show_count` (bool): Whether to show the count. Default: 1
- `wrapper` (string): Wrapper element around the list. Default: empty
- `wrapper_class` (string): Class for the wrapper. Default: "irecommendthis-top-posts". Only used when `wrapper` is set

**Example:**
```
[irecommendthis_top_posts number="5" container="div" show_count="1" year="2023"]
```

The legacy shortcode `[dot_recommended_top_posts]` is registered to the same handler and takes the same attributes.

## Classes and Methods

### Core Classes

#### `Themeist_IRecommendThis`

The main plugin class responsible for initialization and core functionality.

**Key Methods:**
- `add_hooks()`: Registers core hooks
- `activate( $network_wide )`: Handles plugin activation
- `migrate_plugin_settings()`: Manages settings migration
- `load_localisation()`: Loads translations
- `check_db_table()`: Verifies database tables
- `get_version()`: Returns the plugin version
- `get_db_upgrader()`: Returns the database upgrader instance

#### `Themeist_IRecommendThis_Public_Processor`

Handles the processing of recommendations.

**Key Methods:**
- `process_recommendation( $post_id, $text_zero_suffix, $text_one_suffix, $text_more_suffix, $action, $unrecommend )`: Processes a recommendation action
- `anonymize_ip( $ip )`: Securely anonymizes an IP address

Both methods are static. The other methods of this class are private.

#### `Themeist_IRecommendThis_Shortcodes`

Manages the shortcodes provided by the plugin. All methods are static.

**Key Methods:**
- `register_shortcodes()`: Registers all shortcodes
- `shortcode_recommends( $atts )`: Handles the recommendation button shortcode
- `recommend( $id, $action, $wrapper )`: Generates the recommendation button HTML
- `shortcode_recommended_top_posts( $atts )`: Handles the top posts shortcode
- `recommended_top_posts_output( $atts )`: Generates the top posts HTML

#### `Themeist_IRecommendThis_Ajax`

Handles AJAX processing for the plugin.

**Key Methods:**
- `add_ajax_hooks()`: Registers AJAX hooks
- `ajax_callback()`: Processes AJAX recommendation requests

**AJAX request:** action `irecommendthis`, POST fields `nonce` (nonce action `irecommendthis-nonce`), `recommend_id` (or `post_id`), `unrecommend` (`true` or `false`). A POST with `cookie_check=true` returns `{"success":true,"data":{"cookie_check":"complete"}}` and does nothing else.

**Success:** the count HTML (not JSON).

**Error codes** (JSON, `success: false`, `data.code`):

| Code | Message | When |
|------|---------|------|
| `invalid_nonce` | Security check failed. | Nonce missing or invalid |
| `missing_post_id` | No valid post ID provided. | Neither `recommend_id` nor `post_id` sent |
| `invalid_post_id` | Invalid post ID. | No post exists for the ID (after the `irecommendthis_ajax_post_id` filter) |

### Admin Classes

#### `Themeist_IRecommendThis_Admin`

Coordinates all admin functionality.

**Key Methods:**
- `add_admin_hooks()`: Registers admin hooks
- `add_settings_menu()`: Adds the settings menu
- `setup_recommends( $post_id )`: Sets up recommendations for a new post

#### `Themeist_IRecommendThis_Admin_Settings`

Manages plugin settings.

**Key Methods:**
- `initialize()`: Initializes the settings component
- `register_settings()`: Registers settings fields
- `validate_settings( $input )`: Validates settings before saving
- `render_settings_intro()`: Renders the intro text
- `render_{field}_field()`: One render method per field (`show_on`, `hide_zero`, `enable_unique_ip`, `disable_css`, `text_zero_suffix`, `text_one_suffix`, `text_more_suffix`, `link_title_new`, `link_title_active`, `recommend_style`)

The settings are stored in the `irecommendthis_settings` option. See [Settings](#settings).

#### `Themeist_IRecommendThis_Admin_UI`

Renders the settings page and its tabs. The page is under Settings > I Recommend This, slug `irecommendthis-settings`, with two tabs: `general` (default) and `dbtools`.

**Key Methods:**
- `initialize()`: Hooks the admin script loader
- `enqueue_admin_scripts( $hook )`: Loads `admin-settings.css` and `admin-tabs.js` on the settings page only
- `render_settings_page()`: Renders the page and the active tab
- `display_plugin_review_notice()`: Prints the review request text

#### `Themeist_IRecommendThis_Admin_Post_Columns`

Adds a sortable "Likes" column to the posts list. Sorting uses the `_recommended` meta key.

**Key Methods:**
- `initialize()`: Registers the column hooks
- `add_column( $columns )`: Adds the `likes` column
- `display_column_content( $column_name, $post_id )`: Prints the count
- `make_column_sortable( $columns )`: Marks the column sortable
- `handle_column_sorting( $vars )`: Orders by `_recommended` as a number

#### `Themeist_IRecommendThis_Admin_Plugin_Links`

Adds links on the Plugins screen.

**Key Methods:**
- `initialize()`: Registers the link filters
- `add_settings_link( $links, $file )`: Adds a "Settings" action link
- `add_meta_links( $links, $file )`: Adds "Donate" and "Documentation" row links

#### `Themeist_IRecommendThis_Admin_DB_Tools`

Provides database tools for the admin area.

**Key Methods:**
- `initialize()`: Initializes the DB tools component
- `handle_database_update_request()`: Handles database update requests
- `display_database_info()`: Displays database table information

### Public Classes

#### `Themeist_IRecommendThis_Public`

Manages public-facing functionality.

**Key Methods:**
- `add_public_hooks()`: Registers public hooks
- `process_recommendation( $post_id, $text_zero_suffix, $text_one_suffix, $text_more_suffix, $action )`: Static method for recommendation processing

#### `Themeist_IRecommendThis_Public_Assets`

Handles assets for the public-facing side.

**Key Methods:**
- `initialize()`: Initializes the assets component
- `enqueue_scripts()`: Enqueues scripts and styles

#### `Themeist_IRecommendThis_Public_Display`

Manages display aspects of the plugin.

**Key Methods:**
- `initialize()`: Initializes the display component
- `modify_content( $content )`: Modifies post content to add recommendation buttons

### Widget Class

#### `Themeist_IRecommendThis_Widget_Most_Recommended`

Widget for displaying the most recommended posts. ID base: `irecommendthis_widget_most_recommended`. The old class name `Themeist_Most_Recommended_Posts_Widget` is an alias. The widget registers itself on `widgets_init`.

**Fields:** `title`, `number_of_posts` (default 5), `show_count` (default on), `show_empty` (default off). Only posts of type `post` are listed.

**Key Methods:**
- `__construct()`: Constructor setting up the widget
- `form( $instance )`: Renders the widget admin form
- `update( $new_instance, $old_instance )`: Updates widget settings
- `widget( $args, $instance )`: Renders the widget on the front end
- `register_widget()`: Static method to register the widget

## Block Functions

The block is `irecommendthis/recommend`. These are plain functions, not class methods.

In `blocks/blocks.php`:
- `irecommendthis_register_blocks()`: Registers all blocks (runs on `init`)
- `irecommendthis_enqueue_editor_assets()`: Loads the button CSS in the editor

In `blocks/recommend/block.php`:
- `irecommendthis_register_recommend_block()`: Registers the block from `blocks/recommend/build`
- `irecommendthis_block_render_callback( $attributes, $_content, $block )`: Render callback
- `irecommendthis_determine_post_id( $attributes, $block )`: Resolves the post ID from attributes, block context or the current post
- `irecommendthis_get_block_classes( $attributes, $block, $is_editor_preview )`: Builds the wrapper classes
- `irecommendthis_generate_button( $post_id, $is_editor )`: Builds the button, forcing a zero count in the editor
- `irecommendthis_render_button( $post_id, $wrapper )`: Calls `Themeist_IRecommendThis_Shortcodes::recommend()`
- `irecommendthis_force_zero_count_in_editor( $value, $object_id, $meta_key, $_single )`: `get_post_metadata` filter callback for `_recommended`
- `irecommendthis_is_editor_context()`: Whether the request is a block editor REST request

Attributes are listed in the [Developers Guide](developers.md#block-editor).

## Settings

Stored in the `irecommendthis_settings` option. The defaults below are written on a new install. Sites upgraded from the old plugin keep their old values.

| Key | Default | Description |
|-----|---------|-------------|
| `add_to_posts` | `0` | Append the button to single posts |
| `add_to_other` | `0` | Append the button on home, category, tag, author, date and search pages |
| `text_zero_suffix` | `Like this` | Text next to a count of 0 |
| `text_one_suffix` | `Like` | Text next to a count of 1 |
| `text_more_suffix` | `Likes` | Text next to a count above 1 |
| `link_title_new` | `Like this` | Button title before a vote |
| `link_title_active` | `Unlike this` | Button title after a vote |
| `disable_css` | `0` | Do not load the plugin stylesheet |
| `hide_zero` | `1` | Hide the count when it is 0 |
| `enable_unique_ip` | `0` | "Enable IP tracking": store an anonymized IP per vote |
| `recommend_style` | `1` | `0` = thumb (`irecommendthis.css`), `1` = heart (`irecommendthis-heart.css`) |

The auto-append options do not apply to pages.

## Database Methods

### `Themeist_IRecommendThis_DB_Upgrader`

Handles database operations and upgrades. Current DB version: `3.0.0`.

**Public Methods:**
- `init()`: Initializes hooks
- `new_site_created( $blog_id )`: Creates the table on a new multisite site
- `check_for_updates()`: Checks if database needs an update
- `create_table()`: Creates the database table
- `update()`: Runs the schema update (IP column size, indexes, IP anonymization)
- `table_exists()`: Checks if the database table exists
- `get_table_info()`: Gets database table information
- `get_db_version()`: Gets the current database version

`update_ip_column_size()`, `ensure_indexes()`, `maybe_anonymize_ips()`, `db_supports_transactions()` and `anonymize_ip()` are private. They run inside `update()` and cannot be called from outside the class.

## Constants

- `THEMEIST_IRT_VERSION`: The current plugin version
- `THEMEIST_IRT_DB_VERSION`: The current database schema version

## Filter and Action Reference

See the [Developers Guide](developers.md) for a complete list of filters and actions available for customization.
