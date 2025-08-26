# Adult API Crawler - VideoClub Theme Setup Guide

**Version:** 2.0.0

## Overview

This plugin is specifically designed for **VideoClub Theme** with complete integration support including metabox fields, WordPress tags, SEO optimization, and template compatibility.

## Prerequisites

### Required
- ✅ **WordPress**: 5.0 or higher
- ✅ **PHP**: 7.4 or higher  
- ✅ **VideoClub Theme**: Must be active
- ✅ **cURL Extension**: For API communication
- ✅ **JSON Extension**: For data processing

### Recommended
- 🔧 **Memory Limit**: 128MB+ for image processing
- 🔧 **Execution Time**: 300s+ for large crawls
- 🔧 **Debug Mode**: Enabled during setup for troubleshooting

## Installation Steps

### 1. Plugin Installation
1. Download `adult-api-crawler-for-videoclub-theme.zip`
2. Upload to `/wp-content/plugins/` directory
3. Extract the archive
4. Activate via WordPress Admin → Plugins

### 2. Theme Verification
1. Ensure **VideoClub Theme** is active
2. Verify metabox functionality is loaded
3. Check that template parts are working

### 3. Plugin Configuration
1. Go to **WordPress Admin** → **VideoClub API Crawler**
2. Configure API settings
3. Set crawling preferences
4. Test with manual crawl

## Configuration Guide

### API Settings

#### Provider Configuration
```
API URL: https://avdbapi.com/api.php/provide/vod/?ac=detail
Provider: AVDBAPI (default)
Format: JSON
Authentication: None required
```

#### Crawling Methods
- **Recent**: Latest 5 pages (recommended for regular updates)
- **Selected**: Custom page range (e.g., pages 1-10)
- **All**: Complete catalog (use with caution)

### VideoClub Integration

#### Metabox Fields
The plugin automatically populates these VideoClub metabox fields:

| API Field | VideoClub Field | Description |
|-----------|----------------|-------------|
| `actor` | `videoclub_pornstars` | Pornstar names (comma-separated) |
| `duration` | `videoclub_duration` | Video duration in seconds |
| `link_embed` | `videoclub_video_embed` | Iframe embed code |
| `original_name` | `videoclub_original_name` | Original video title |
| `description` | `videoclub_description` | Video description |
| `download_url` | `videoclub_download_link` | Download URL |
| `movie_code` | `videoclub_movie_code_1/2/3` | Movie codes |
| `trailer_url` | `videoclub_video_trailer` | Trailer video URL |
| `poster_url` | `videoclub_image_url` | Poster image URL |

#### WordPress Tags Integration
- **Auto-tagging**: Pornstars automatically become WordPress tags
- **Archive Pages**: `/tag/pornstar-name/` URLs work out of the box
- **No 404 Errors**: Uses WordPress native tag system
- **SEO Benefits**: Tag-based internal linking

### SEO Configuration

#### Meta Tags (Automatic)
```html
<!-- Generated automatically -->
<meta name="description" content="Video description (160 chars max)">
<meta name="keywords" content="pornstar1, pornstar2, category">
<meta property="og:title" content="Original Video Title">
<meta property="og:description" content="Video description (200 chars max)">
<meta property="og:image" content="https://example.com/poster.jpg">
<meta property="og:type" content="video.movie">
<meta property="video:duration" content="7200">
```

#### Structured Data (JSON-LD)
```json
{
  "@context": "https://schema.org",
  "@type": "VideoObject",
  "actor": [
    {"@type": "Person", "name": "Pornstar Name"}
  ]
}
```

## Cronjob Setup

### Automated Crawling
1. **Enable Cronjob**: Check the "Enable Cronjob" option
2. **Set Schedule**: Choose frequency (30 minutes to daily)
3. **Configure Method**: Select crawling method
4. **Test First**: Use "Test Cronjob" before enabling

### Schedule Options
- **Every 30 Minutes**: High-frequency updates
- **Hourly**: Regular updates
- **Every 2 Hours**: Moderate frequency
- **Every 6 Hours**: Low frequency
- **Twice Daily**: Minimal updates
- **Daily**: Archive maintenance

### Safety Features
- **Rate Limiting**: Built-in delays between requests
- **Localhost Protection**: Limited pages on development
- **Hard Stop**: Emergency stop functionality
- **Lock System**: Prevents overlapping crawls

## Frontend Integration

### Template Display

#### Single Post View
```php
<?php
// VideoClub automatically displays:
// - Video player (iframe embed)
// - Metadata sidebar (duration, pornstars, etc.)
// - Description section
// - Pornstar tags (clickable)
?>
```

#### Sidebar Information
- ⏱️ **Duration**: Formatted time display
- 📝 **Original Name**: Alternative title
- ⬇️ **Download**: Direct download link
- 🎬 **Movie Codes**: Identification codes
- ⭐ **Pornstars**: Clickable tag links

### CSS Integration
VideoClub theme includes styling for:
```css
.videoclub-video-container { /* Main container */ }
.video-player { /* Video iframe wrapper */ }
.video-metadata { /* Metadata display */ }
.pornstar-tag { /* Pornstar tag styling */ }
.video-description { /* Description box */ }
```

## Troubleshooting

### Common Issues

#### 1. Metabox Not Showing
**Problem**: VideoClub metabox fields not visible
**Solution**: 
- Verify VideoClub theme is active
- Check `inc/metabox.php` is loaded
- Ensure no plugin conflicts

#### 2. Pornstar Links 404
**Problem**: Clicking pornstar leads to 404
**Solution**:
- Go to **Settings** → **Permalinks** → **Save Changes**
- Verify WordPress tags are enabled
- Check tag creation in **Posts** → **Tags**

#### 3. No SEO Meta Tags
**Problem**: Meta description not appearing
**Solution**:
- Check if VideoClub description field has content
- Verify no other SEO plugin conflicts
- Test with different browser/incognito mode

#### 4. Cronjob Not Running
**Problem**: Scheduled crawls not working
**Solution**:
- Test manual crawl first
- Check WordPress cron system
- Verify server cron setup
- Use "Test Cronjob" feature

### Debug Mode

#### Enable Debug Logging
```php
// wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
```

#### Check Log Files
- **WordPress**: `/wp-content/debug.log`
- **Plugin**: Look for "Adult API Crawler" entries
- **Cron**: Check cron execution logs

### Performance Optimization

#### Server Requirements
- **Memory**: Increase to 256MB+ for large crawls
- **Execution Time**: Set to 300s+ for batch processing
- **cURL Timeout**: Configure for slow APIs

#### Database Optimization
- **Regular Cleanup**: Remove unused tags
- **Index Optimization**: Ensure meta_key indexes exist
- **Cache Clearing**: Clear object cache after crawls

## Advanced Configuration

### Custom API Integration

#### Adding New API Provider
1. Update `manifest.json` with new provider
2. Configure field mappings
3. Test with small dataset
4. Deploy to production

#### Field Mapping Customization
```php
// Customize in public-crawler.php
$field_mappings = array(
    'custom_field' => 'videoclub_custom_field',
    // Add custom mappings
);
```

### Template Customization

#### Override VideoClub Templates
1. Copy template files to child theme
2. Modify as needed
3. Maintain compatibility with plugin fields

#### Custom CSS
```css
/* Add to VideoClub theme */
.custom-video-styles {
    /* Your custom styles */
}
```

## Best Practices

### Content Management
- **Quality Control**: Review crawled content before publishing
- **Category Organization**: Use WordPress categories effectively
- **Tag Management**: Regular tag cleanup and organization
- **Image Optimization**: Consider local storage for critical images

### SEO Optimization
- **Meta Descriptions**: Ensure descriptions are unique and descriptive
- **Title Optimization**: Use original names when available
- **Internal Linking**: Leverage pornstar tag links
- **Schema Markup**: Verify structured data with Google tools

### Performance
- **Batch Processing**: Use reasonable page limits
- **Rate Limiting**: Respect API rate limits
- **Caching**: Implement caching for better performance
- **Database Maintenance**: Regular optimization

## Support

### Getting Help
1. **Check Documentation**: Review this guide first
2. **Enable Debug Mode**: Enable WordPress debug logging
3. **Test Manually**: Use manual crawl to isolate issues
4. **Check Compatibility**: Verify VideoClub theme version

### Common Support Requests
- VideoClub theme integration issues
- SEO meta tag problems
- Pornstar tag 404 errors
- Cronjob configuration
- API connection problems

---

*This setup guide is specifically for VideoClub theme integration. For other themes, different configuration may be required.*
