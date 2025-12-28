# Image Processing API

The Image Processing API provides on-the-fly image processing, WebP conversion, and intelligent caching.

## Endpoint

`GET /api/images.php` or `POST /api/images.php`

## Query Parameters

- `url` (required for GET): Image URL to process (must be local path)
- `w`: Target width in pixels
- `h`: Target height in pixels
- `mode`: Resize mode (`fit`, `fill`, `stretch`, `crop`) - default: `fit`
- `q`: WebP quality (1-100) - default: 85
- `bg`: Background color for padding (hex without #) - default: `ffffff`
- `pos`: Position for cropping/fitting - default: `center`

## Resize Modes

- **fit**: Fit within dimensions maintaining aspect ratio
- **fill**: Fill dimensions with padding/background
- **stretch**: Stretch to exact dimensions (may distort)
- **crop**: Crop to exact dimensions

## Examples

### Basic WebP Conversion

```
GET /api/images.php?url=/images/photo.jpg
```

### Resize and Crop

```
GET /api/images.php?url=/images/photo.jpg&w=400&h=300&mode=crop
```

### High Quality with Background

```
GET /api/images.php?url=/images/photo.jpg&w=600&h=400&mode=fill&bg=ffffff&q=95
```

## Configuration

Edit `api/image-config.php` to customize:

- Quality settings
- Maximum dimensions
- Cache duration
- Rate limiting
- Supported formats

## Caching

Images are cached for 90 days by default. Cache is stored in `api/cache/images/`.

## Rate Limiting

Default rate limit: 60 requests per minute per IP address.

## Supported Formats

Input: JPG, JPEG, PNG, GIF, WebP, BMP, TIFF
Output: WebP (always)

## Security

- Only local image paths are allowed (no external URLs)
- Path traversal protection
- File size limits (10MB default)
- Dimension limits (2048x2048 default)

## Logging

Image processing activities are logged to `api/logs/image-processing.log`.
