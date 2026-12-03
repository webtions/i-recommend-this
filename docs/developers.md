# I Recommend This - Developer's Guide

This guide covers implementation methods, hooks, filters, and theme integration for developers working with the "I Recommend This" plugin.

## Implementation Methods

There are several ways to integrate the recommendation functionality into your themes and plugins:

### Template Tags

The template tag approach is the most direct way to add recommendation functionality to your theme templates:

```php
<?php
if ( function_exists( 'irecommendthis' ) ) {
    irecommendthis();
}
?>
```

Advanced usage with options:

```php
<?php
if ( function_exists( 'irecommendthis' ) ) {
    // Parameters:
    // 1. Post ID (null = current post)
    // 2. Echo output (true) or return it (false)
    // 3. Add wrapper div (true) or not (false)
    irecommendthis( get_the_ID(), true, true );
}
?>
```

Returning the HTML for custom placement:

```php
<?php
if ( function_exists( 'irecommendthis' ) ) {
    $button = irecommendthis( get_the_ID(), false );
    echo '<div class="my-custom-wrapper">' . $button . '</div>';
}
?>
```

### Shortcodes

To add recommendation functionality within post content or using page builders:

```
[irecommendthis]
```

Shortcode with parameters:

```
[irecommendthis id="123" wrapper="true"]
```

Attributes for `[irecommendthis]`:

| Attribute | Default | Description |
|-----------|---------|-------------|
| `id` | current post | Post ID to show the button for |
| `use_current_post` | `false` | Use the current post even if `id` is set. Inside a loop with no `id`, the current post is used anyway |
| `wrapper` | `true` | Wrap the button in a `div` |

For displaying the most recommended posts:

```
[irecommendthis_top_posts number="5" container="div" show_count="1"]
```

The old shortcode names `[dot_recommends]` and `[dot_recommended_top_posts]` still work. They are registered to the same handlers as `[irecommendthis]` and `[irecommendthis_top_posts]`. The old template function `dot_irecommendthis()` also still works.

### Block Editor

The plugin includes a Gutenberg block, `irecommendthis/recommend`, that can be added through the block editor. Look for the "I Recommend This" block in the widget category of the block inserter.

Block attributes (from `blocks/recommend/src/block.json`):

| Attribute | Type | Default | Description |
|-----------|------|---------|-------------|
| `postId` | number | `null` | Post ID to use when `useCurrentPost` is off |
| `alignText` | string | `left` | Text alignment (adds `has-text-align-{value}`) |
| `useCurrentPost` | boolean | `true` | Use the current post. Inside a query loop the loop's post is used |
| `isEditorPreview` | boolean | `false` | Set by the editor preview |

The block also supports block alignment and a custom class name. Filter the resolved post ID with `irecommendthis_block_post_id`.

### Widget

The "Most Recommended Posts" widget lists the top recommended posts. Add it from Appearance > Widgets. It has its own `irecommendthis_widget_*` hooks, listed below. It does not use the top posts shortcode hooks.

Widget fields:

| Field | Default | Description |
|-------|---------|-------------|
| `title` | Most Recommended Posts | Widget title |
| `number_of_posts` | 5 | Number of posts to list |
| `show_count` | on | Show the recommendation count after each title |
| `show_empty` | off | Show "No recommended posts found." when there are no posts |

The widget only lists posts of type `post`.

## Hook and Filter Reference

The plugin provides extensive hooks and filters for customization.

### Core Hooks

**Initialization**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_init` | Fired when the plugin has finished initializing | `$this` (Plugin instance) |
| `irecommendthis_before_activation` | Fired before plugin activation process begins | `$network_wide` (bool) |
| `irecommendthis_after_activation` | Fired after plugin activation is complete | `$network_wide` (bool) |

**Settings**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_settings_migrated` | Fired after settings are copied from the old `dot_irecommendthis_settings` option. Both arguments hold the same array, because the new settings are a copy of the old ones | `$old_settings`, `$new_settings` |
| `irecommendthis_default_settings_created` | Fired after default settings are created on a new install | `$default_settings` |
| `irecommendthis_pre_validate_settings` | Filter the submitted settings before they are sanitized | `$input` |
| `irecommendthis_validate_settings` | Filter the settings after they are sanitized, before saving | `$input` |

**Database**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_before_db_update` | Fired before database update | `$current_version`, `$new_version` |
| `irecommendthis_after_db_update` | Fired after database update | `$current_version`, `$new_version` |
| `irecommendthis_after_table_creation` | Fired after the votes table creation attempt | `$success` (bool), `$table_name` |
| `irecommendthis_after_db_operations` | Fired after the database update steps (IP column, indexes, IP anonymization) | `$success` (bool), `$table_name` |

### Recommendation Process Hooks

**Processing**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_process_post_id` | Filter the post ID before processing recommendation | `$post_id` |
| `irecommendthis_pre_process_count` | Filter the current recommendation count before processing | `$recommended`, `$post_id`, `$action` |
| `irecommendthis_before_get_recommendation` | Fired before getting the recommendation count | `$post_id`, `$recommended` |
| `irecommendthis_before_update_recommendation` | Fired before updating the recommendation count | `$post_id`, `$recommended` |
| `irecommendthis_after_process_recommendation` | Fired after a post's recommendation count is updated | `$post_id`, `$recommended`, `$action` |

**Cookie and IP**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_cookie_parameters` | Filter the options of the `irecommendthis_{post_id}` cookie set on a new recommendation (`expires`, `path`, `domain`, `secure`, `httponly`, `samesite`) | `$cookie_params`, `$post_id` |
| `irecommendthis_anonymized_ip` | Filter the hashed IP that is stored and compared | `$hashed_ip`, `$ip` |

**Output**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_count_output` | Filter the recommendation count HTML output | `$output`, `$recommended`, `$post_id`, `$suffix` |

**Events**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_count_incremented` | Fired after incrementing recommendation count | `$post_id`, `$recommended`, `$cookie_exists` |
| `irecommendthis_count_decremented` | Fired after decrementing recommendation count | `$post_id`, `$recommended`, `$cookie_exists` |
| `irecommendthis_ip_record_added` | Fired after adding an IP record. Only fires when "Enable IP tracking" is on | `$post_id`, `$anonymized_ip` |
| `irecommendthis_ip_record_deleted` | Fired after deleting an IP record. Only fires when "Enable IP tracking" is on | `$post_id`, `$anonymized_ip` |

### AJAX Hooks

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_ajax_hooks_registered` | Fired after AJAX hooks are registered | None |
| `irecommendthis_ajax_post_id` | Filter the post ID before the AJAX request is processed. Return `0` to reject the request (the handler replies with the `invalid_post_id` error) | `$post_id` |

The AJAX action is `irecommendthis`. Error replies are JSON with a `code`: `invalid_nonce`, `missing_post_id`, `invalid_post_id`. A successful reply is the count HTML, not JSON.

### Shortcode Hooks

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_shortcodes_registered` | Fired after shortcodes are registered | None |
| `irecommendthis_before_recommend` | Fired before the button HTML is generated | `$id`, `$action`, `$wrapper` |
| `irecommendthis_shortcode_atts` | Filter the shortcode attributes before processing | `$atts` |
| `irecommendthis_button_html` | Filter the recommendation HTML before wrapping | `$irt_html`, `$post_id`, `$wrapper` |
| `irecommendthis_wrapper_class` | Filter the wrapper class name. Only runs when the wrapper is on | `$wrapper_class`, `$post_id` |
| `irecommendthis_after_recommend` | Fired after recommendation link is generated | `$irt_html`, `$post_id`, `$action` |

### Block Hooks

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_block_post_id` | Filter the post ID the block renders for | `$post_id`, `$attributes`, `$block` |

### Top Posts Shortcode Hooks

These apply to `[irecommendthis_top_posts]` only. The widget has its own hooks (see Widget Hooks).

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_top_posts_atts` | Filter the top posts shortcode attributes | `$atts` |
| `irecommendthis_top_posts_sql` | Filter the SQL query for top posts | `$sql`, `$params`, `$atts` |
| `irecommendthis_before_top_posts_query` | Fired before the query runs | `$atts` |
| `irecommendthis_before_top_posts_output` | Fired before the list is built | `$posts`, `$atts` |
| `irecommendthis_top_post_open_tag` | Filter the opening tag of each item | `$open_tag`, `$container`, `$item` |
| `irecommendthis_top_post_link` | Filter the post link HTML | `$link_html`, `$item`, `$permalink`, `$post_title` |
| `irecommendthis_top_post_count` | Filter the count display HTML | `$count_html`, `$post_count`, `$item` |
| `irecommendthis_top_post_close_tag` | Filter the closing tag of each item | `$close_tag`, `$container`, `$item` |
| `irecommendthis_top_posts_html` | Filter the final top posts HTML | `$return`, `$posts`, `$atts` |
| `irecommendthis_after_top_posts_output` | Fired after the list HTML is built | `$return`, `$posts`, `$atts` |

### Widget Hooks

These apply to the "Most Recommended Posts" widget only.

**Filters**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_widget_defaults` | Filter the defaults used in the widget form | `$defaults` |
| `irecommendthis_widget_update` | Filter the widget settings before saving | `$instance`, `$new_instance`, `$old_instance` |
| `irecommendthis_widget_args` | Filter the sidebar display arguments | `$args`, `$instance` |
| `irecommendthis_widget_title` | Filter the title | `$title`, `$instance`, `$args` |
| `irecommendthis_widget_list_tag` | Filter the list tag (default `ul`) | `$list_tag` |
| `irecommendthis_widget_list_class` | Filter the list class (default `irecommendthis-most-recommended-posts`) | `$list_class` |
| `irecommendthis_widget_query` | Filter the SQL query | `$sql`, `$number_of_posts` |
| `irecommendthis_widget_posts` | Filter the query results | `$posts`, `$instance` |
| `irecommendthis_widget_item_tag` | Filter the item tag (default `li`) | `$item_tag` |
| `irecommendthis_widget_item_link` | Filter the item link HTML | `$link_html`, `$item` |
| `irecommendthis_widget_item_count` | Filter the item count HTML | `$count_html`, `$post_count`, `$item` |

**Actions**

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_widget_constructed` | Fired after the widget is constructed | `$widget` |
| `irecommendthis_widget_registered` | Fired after the widget is registered | None |
| `irecommendthis_before_widget_form` | Before the admin form is rendered | `$instance` |
| `irecommendthis_widget_form` | Inside the admin form, for extra fields | `$instance`, `$widget` |
| `irecommendthis_after_widget_form` | After the admin form is rendered | `$instance` |
| `irecommendthis_before_widget_update` | Before settings are saved | `$new_instance`, `$old_instance` |
| `irecommendthis_after_widget_update` | After settings are saved | `$instance`, `$old_instance` |
| `irecommendthis_before_widget` | Before the widget output | `$args`, `$instance` |
| `irecommendthis_after_widget` | After the widget output | `$args`, `$instance` |
| `irecommendthis_before_widget_list` | Before the list | `$instance` |
| `irecommendthis_after_widget_list` | After the list | `$instance` |
| `irecommendthis_before_widget_item` | Before each item | `$item` |
| `irecommendthis_after_widget_item` | After each item | `$item` |

### Settings Page Hooks

| Hook | Description | Parameters |
|------|-------------|------------|
| `irecommendthis_settings_initialized` | Fired when the settings component is initialized | None |
| `irecommendthis_before_register_fields` | Before the built-in fields are registered | None |
| `irecommendthis_register_fields` | Register your own settings fields | `$page` (`irecommendthis_settings`), `$section` (`irecommendthis`) |
| `irecommendthis_before_settings_intro` | Before the settings intro text | None |
| `irecommendthis_after_settings_intro` | After the settings intro text | None |
| `irecommendthis_after_all_fields` | After the last field is rendered | None |
| `irecommendthis_before_{field}_field` | Before a field is rendered | `$options` (current settings) |
| `irecommendthis_after_{field}_field` | After a field is rendered | `$options` (current settings) |

`{field}` is one of: `show_on`, `hide_zero`, `enable_unique_ip`, `disable_css`, `text_zero_suffix`, `text_one_suffix`, `text_more_suffix`, `link_title_new`, `link_title_active`, `recommend_style`.

## Theme Integration Examples

### Adding Custom CSS Classes

You can add custom CSS classes to the recommendation wrapper:

```php
add_filter( 'irecommendthis_wrapper_class', function( $class, $post_id ) {
    // Add additional classes based on post ID or type
    if ( has_category( 'featured', $post_id ) ) {
        $class .= ' featured-recommendation';
    }
    return $class;
}, 10, 2 );
```

### Customizing the Count Display

```php
add_filter( 'irecommendthis_count_output', function( $output, $count, $post_id, $suffix ) {
    // Add an icon before the count
    $icon_html = '<i class="fas fa-heart"></i> ';
    return $icon_html . $output;
}, 10, 4 );
```

### Adding Thumbnails to Top Posts List

```php
add_filter( 'irecommendthis_top_post_link', function( $link_html, $item, $permalink, $post_title ) {
    $thumbnail = '';
    if ( has_post_thumbnail( $item->ID ) ) {
        $thumbnail = get_the_post_thumbnail( $item->ID, 'thumbnail' );
    }

    return '<a href="' . esc_url( $permalink ) . '" title="' . esc_attr( $post_title ) . '">' .
           $thumbnail . '<span class="title">' . esc_html( $post_title ) . '</span></a>';
}, 10, 4 );
```

### Changing the Button Text

The easiest way is the settings page (Settings > I Recommend This):

- "Text for new recommendations" is the title and aria-label of the button before a vote. Default on new installs: `Like this`.
- "Text for removing recommendations" is the title and aria-label once voted. Default on new installs: `Unlike this`.
- "Text after 0 / 1 / more than 1 Count" is the text shown next to the count. Defaults: `Like this`, `Like`, `Likes`.

If a title setting is empty, the plugin falls back to `Recommend this` and `Unrecommend this`.

To set the text from code, filter the saved option. The PHP output and the JavaScript both read it:

```php
add_filter( 'option_irecommendthis_settings', function( $options ) {
    if ( is_array( $options ) ) {
        $options['link_title_new']    = 'I like this article';
        $options['link_title_active'] = 'Unlike this article';
    }
    return $options;
} );
```

## Widget Implementation

The widget class `Themeist_IRecommendThis_Widget_Most_Recommended` registers itself on `widgets_init`. You do not need to call `register_widget()`. Add it from the widgets screen, or render it in a template:

```php
the_widget(
    'Themeist_IRecommendThis_Widget_Most_Recommended',
    array(
        'title'           => 'Top posts',
        'number_of_posts' => 5,
        'show_count'      => true,
        'show_empty'      => false,
    )
);
```

Example using a widget hook to change the item count text:

```php
add_filter( 'irecommendthis_widget_item_count', function( $count_html, $post_count, $item ) {
    return ' <span class="irecommendthis-count">' . esc_html( $post_count ) . ' likes</span>';
}, 10, 3 );
```
