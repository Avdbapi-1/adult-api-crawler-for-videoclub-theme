# Adult API Crawler For VideoClub Theme

WordPress plugin specifically designed for VideoClub theme to crawl videos from adult API providers (AVDBAPI, XVIDAPI, etc.) with full integration support.

**Version:** 2.0.0

## Features

- **VideoClub Theme Integration**: Full compatibility with VideoClub metabox system
- **WordPress Tags Support**: Auto-create tags for pornstars and categories
- **SEO Optimization**: Auto-generate meta descriptions, keywords, and Open Graph tags
- **Advanced Metabox Fields**: Duration, video embed, original name, description, download links, movie codes, trailer, and image URL
- **Automatic Image Handling**: Download and save images or use direct URLs
- **Cronjob Support**: Schedule automatic crawling with customizable intervals
- **User-friendly Admin Interface**: Easy configuration and monitoring

## VideoClub Theme Compatibility

### Meta Fields Mapping:
- `actor` → `videoclub_pornstars` (+ WordPress tags)
- `duration` → `videoclub_duration`
- `link_embed` → `videoclub_video_embed` (iframe format)
- `original_name` → `videoclub_original_name`
- `description` → `videoclub_description` (+ meta description)
- `download_url` → `videoclub_download_link`
- `movie_code` → `videoclub_movie_code_1/2/3`
- `trailer_url` → `videoclub_video_trailer`
- `poster_url` → `videoclub_image_url`

### SEO Features:
- **Meta Description**: Auto-generated from video description (160 chars)
- **Meta Keywords**: Includes pornstar names and focus keywords
- **Open Graph Tags**: og:title, og:description, og:image, og:type
- **Structured Data**: JSON-LD for video actors and duration
- **Enhanced Titles**: Include original name, duration, and pornstars

### Tag System:
- **Auto-tagging**: Pornstars automatically added as WordPress tags
- **SEO-friendly URLs**: `/tag/pornstar-name/`
- **Archive Pages**: Built-in WordPress tag archives
- **Tag Cloud Support**: Compatible with WordPress tag widgets

## Installation

1. Upload the plugin to `/wp-content/plugins/` directory
2. Activate the plugin in WordPress Admin
3. Go to **VideoClub API Crawler** in admin menu to configure
4. Make sure VideoClub theme is active for full compatibility

## Configuration
## Requirements

- **WordPress**: 5.0+
- **PHP**: 7.4+
- **Theme**: VideoClub theme (required for full functionality)
- **Memory**: 128MB+ recommended for image processing
- **cURL**: Required for API communication

## Version History

### 2.0.0 (VideoClub Edition)
- Complete rewrite for VideoClub theme compatibility
- Added WordPress tags integration
- Enhanced SEO features
- Improved metabox system
- Better error handling and logging

### 1.x.x (Legacy Eroz Support)
- Previous versions designed for Eroz theme

## Support

For VideoClub theme integration issues:
1. Ensure VideoClub theme is active
2. Check WordPress debug logs
3. Verify API response format
4. Test with manual crawl first

## License

This plugin is designed specifically for VideoClub theme and includes advanced integration features not available in generic versions.