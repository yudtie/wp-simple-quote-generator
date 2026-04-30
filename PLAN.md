# Simple Quote Generator - Development Plan

## Plugin Overview

**Name:** Simple Quote Generator
**Version:** 1.0.0
**Purpose:** Display random inspirational quotes from an external API with AJAX-powered quote generation.

**Core Features:**
- Fetch quotes from quotable.io API
- Display quotes with author attribution
- AJAX-based quote generation (no page reload)
- Admin customization options (colors, button text)
- Shortcode: `[quote_generator]`

---

## Architecture & File Structure

```
quote-generator/
├── quote-generator.php                       # Main plugin file
├── includes/
│   ├── class-quote-generator-admin.php       # Admin settings page
│   └── class-quote-generator-shortcode.php   # Shortcode rendering
├── assets/
│   ├── js/
│   │   └── quote-generator.js                # Frontend AJAX handler
│   └── css/
│       └── quote-generator.css               # Frontend styles
├── PLAN.md                                   # This file
└── README.md                                 # User documentation
```

---

## Component Breakdown

### 1. Main Plugin File (`quote-generator.php`)

**Purpose:** Bootstrap the plugin and manage core functionality.

**Key Features:**
- Singleton pattern for single instance
- Constants definition (paths, URLs, version)
- Auto-loading of required classes
- AJAX handler registration
- API integration with quotable.io

**WordPress APIs Used:**
- `plugin_dir_path()`, `plugin_dir_url()` - Path/URL helpers
- `wp_remote_get()` - HTTP API for external requests
- `wp_send_json_success()`, `wp_send_json_error()` - AJAX responses
- `add_action()` - Hook system

**Security Measures:**
- Nonce verification in AJAX handler (`check_ajax_referer()`)
- Data sanitization (`sanitize_text_field()`)
- WP_Error handling for API failures

---

### 2. Admin Class (`class-quote-generator-admin.php`)

**Purpose:** Provide settings page for customization.

**Settings Available:**
- Quote text color
- Author text color
- Button text (customizable label)
- Button background color
- Button text color

**WordPress APIs Used:**
- Settings API (`register_setting()`, `add_settings_section()`, `add_settings_field()`)
- Options API (`get_option()`, `update_option()`)
- Admin Menu API (`add_options_page()`)

**Security Measures:**
- Capability checks (`current_user_can('manage_options')`)
- Settings sanitization callback (`sanitize_hex_color()`, `sanitize_text_field()`)
- Nonce verification (handled automatically by Settings API)

**Location:** Settings → Quote Generator

---

### 3. Shortcode Class (`class-quote-generator-shortcode.php`)

**Purpose:** Register and render the `[quote_generator]` shortcode.

**Key Features:**
- Conditional asset loading (only when shortcode is present)
- Fetch initial quote on page load
- Pass data to JavaScript via `wp_localize_script()`
- Apply custom styles based on admin settings

**WordPress APIs Used:**
- Shortcode API (`add_shortcode()`)
- Script/Style API (`wp_enqueue_script()`, `wp_enqueue_style()`, `wp_add_inline_style()`)
- `has_shortcode()` - Check if shortcode exists on page
- `wp_create_nonce()` - Generate AJAX nonce

**Security Measures:**
- Output escaping (`esc_html()`, `esc_attr()`)
- Nonce creation for AJAX requests

---

### 4. Frontend JavaScript (`quote-generator.js`)

**Purpose:** Handle user interactions and AJAX requests.

**Functionality:**
- Listen for button clicks
- Make AJAX request to fetch new quote
- Update DOM with new quote/author
- Show loading states
- Handle errors gracefully

**Structure:**
- Object-oriented approach
- jQuery-based (leverages WordPress's included jQuery)
- DOM element caching for performance
- Smooth fade animations

**Data from WordPress:**
- `qgData.ajaxUrl` - WordPress AJAX endpoint
- `qgData.nonce` - Security nonce
- `qgData.strings` - Translatable strings

---

### 5. Frontend CSS (`quote-generator.css`)

**Purpose:** Style the quote display.

**Design Features:**
- Modern card-based layout
- Responsive design (mobile-friendly)
- Smooth transitions and hover effects
- Accessibility (focus states)
- Loading states

**Customization:**
- Inline styles injected based on admin settings
- Color scheme fully customizable
- Works with any WordPress theme

---

## Data Flow

### Initial Page Load

1. User adds `[quote_generator]` to page/post
2. WordPress processes shortcode
3. Shortcode class fetches initial quote from API
4. Shortcode renders HTML with quote/author
5. CSS/JS assets enqueued
6. Custom colors applied via inline CSS

### Quote Generation (AJAX)

1. User clicks "Get New Quote" button
2. JavaScript sends AJAX request with nonce
3. WordPress routes to `ajax_fetch_quote()` handler
4. Handler verifies nonce
5. Handler calls API (`fetch_quote_from_api()`)
6. API response validated and sanitized
7. JSON response sent back to JavaScript
8. JavaScript updates DOM with new quote
9. Fade animations applied

---

## API Integration

**External API:** [quotable.io](https://api.quotable.io)
**Endpoint:** `https://api.quotable.io/random`
**Method:** GET
**Response Format:** JSON

**Sample Response:**
```json
{
  "content": "The only way to do great work is to love what you do.",
  "author": "Steve Jobs",
  "tags": ["inspirational"],
  "length": 52
}
```

**Error Handling:**
- Network errors (timeout, connection failure)
- Invalid response codes (non-200)
- Invalid/missing data in response
- Fallback error messages for users

---

## Security Implementation

### 1. Nonce Verification
- All AJAX requests include nonce
- Server validates nonce before processing

### 2. Data Sanitization
- All API data sanitized (`sanitize_text_field()`)
- Settings sanitized (`sanitize_hex_color()`)

### 3. Output Escaping
- All output escaped (`esc_html()`, `esc_attr()`, `esc_url()`)

### 4. Capability Checks
- Admin pages require `manage_options` capability

### 5. Direct Access Prevention
- All PHP files check for `ABSPATH` constant

---

## WordPress Coding Standards

✅ **Naming Conventions:**
- Classes: `Quote_Generator_Admin`
- Functions: `fetch_quote_from_api()`
- Variables: `$quote_data`

✅ **File Organization:**
- One class per file
- Logical file naming
- Modular structure

✅ **Documentation:**
- PHPDoc blocks for all classes/methods
- Inline comments for complex logic

✅ **Hooks:**
- Use WordPress hooks instead of direct calls
- Proper hook priorities

---

## Performance Considerations

✅ **Asset Loading:**
- Only load CSS/JS when shortcode is present
- Minimize HTTP requests

✅ **API Caching:**
- Could add transient caching (future enhancement)
- Current: Fresh quote on each request

✅ **DOM Operations:**
- Cache jQuery selectors
- Minimize reflows/repaints

---

## Extensibility & Future Enhancements

**Possible Additions:**
1. **Quote Categories** - Filter by topic (motivation, humor, wisdom)
2. **Local Quote Library** - Fallback when API unavailable
3. **Share Buttons** - Social media sharing
4. **Quote Cache** - Store quotes in transients
5. **Multiple APIs** - Support different quote sources
6. **Custom Quote Collection** - Admin can add own quotes
7. **Shortcode Attributes** - `[quote_generator category="motivation"]`
8. **Widget** - Display in sidebars
9. **Gutenberg Block** - Native block editor support

---

## Testing Checklist

### Functionality
- [ ] Quote displays on initial page load
- [ ] AJAX button generates new quote without reload
- [ ] Error messages display if API fails
- [ ] Admin settings save correctly
- [ ] Custom colors apply to frontend

### Security
- [ ] AJAX requests verify nonce
- [ ] Admin page checks capabilities
- [ ] All output is escaped
- [ ] All input is sanitized

### Compatibility
- [ ] Works with default WordPress theme
- [ ] Mobile responsive
- [ ] Works with jQuery 3.x
- [ ] No JavaScript errors in console

### Performance
- [ ] Assets only load when needed
- [ ] No layout shift on quote change
- [ ] Fast API response times

---

## Deployment Steps

1. **Development:**
   - Test on local WordPress installation
   - Verify all features work
   - Check browser console for errors

2. **Activation:**
   - Navigate to Plugins → Installed Plugins
   - Activate "Simple Quote Generator"

3. **Configuration:**
   - Go to Settings → Quote Generator
   - Customize colors and button text
   - Save changes

4. **Usage:**
   - Add `[quote_generator]` to any page/post
   - View on frontend
   - Test quote generation

---

## Support & Maintenance

**Browser Support:**
- Chrome, Firefox, Safari, Edge (latest 2 versions)
- Mobile browsers (iOS Safari, Chrome Mobile)

**WordPress Requirements:**
- WordPress 5.0+
- PHP 7.4+

**Dependencies:**
- jQuery (bundled with WordPress)
- WordPress HTTP API
- Internet connection (for API access)

---

## Changelog

### Version 1.0.0 (2026-01-08)
- Initial release
- Quote display via shortcode
- AJAX quote generation
- Admin customization settings
- quotable.io API integration
