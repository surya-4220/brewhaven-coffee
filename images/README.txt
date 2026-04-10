BrewHaven Coffee — Images & Videos
====================================

IMAGES EXPECTED (place in this images/ folder):
  hero-coffee.jpg          → Hero section background (1200x800px)
  about-barista.jpg        → About/story section (800x1000px)
  menu-flat-white.jpg      → Menu card (600x400px)
  menu-cold-brew.jpg       → Menu card (600x400px)
  menu-croissant.jpg       → Menu card (600x400px)
  menu-matcha.jpg          → Menu card (600x400px)
  og-image.jpg             → Social share (1200x630px)
  favicon.ico              → Browser tab (32x32px)

PHOTO GALLERY IMAGES (place in images/ folder):
  photo-gallery-1.jpg      → Gallery shot 1
  photo-gallery-2.jpg      → Gallery shot 2
  photo-gallery-3.jpg      → Gallery shot 3
  photo-gallery-4.jpg      → Gallery shot 4
  photo-gallery-5.jpg      → Gallery shot 5
  photo-gallery-6.jpg      → Gallery shot 6
  photo-gallery-7.jpg      → Gallery shot 7
  photo-gallery-8.jpg      → Gallery shot 8

VIDEOS (upload to S3 → serve via CloudFront):
  Upload path in S3:   s3://your-bucket/brewhaven/videos/
  CloudFront URL:      https://YOUR_CDN.cloudfront.net/brewhaven/videos/

  video-espresso.mp4       → Pulling espresso shots
  video-latte-art.mp4      → Latte art technique
  video-cold-brew.mp4      → Cold brew preparation
  video-pour-over.mp4      → V60 pour over method
  video-roasting.mp4       → Coffee roasting process

After uploading to S3 + CloudFront, update CDN_DOMAIN in config.php.
