# Adding a new demo

1. Create a folder: `includes/demos/<your-demo>/` (or `kando-demos/<your-demo>/` in a child theme).
2. Put these files inside:
   - `demo.json`      (required, copy one of the existing ones and edit it)
   - `elementor.json` (optional) the home page template exported from Elementor
   - `footer.json`    (optional) the footer template exported from Elementor
   - `preview.webp`   (optional) 16:10 image, about 800x500 and under 80KB (jpg / png also work).
     Without it, the installer draws an SVG placeholder automatically.
3. That is all. The installer finds the folder by itself and shows a new card.

## demo.json fields
| field | meaning |
|---|---|
| name, description | shown on the card |
| locale, direction | `fa_IR` / `rtl`, `en_US` / `ltr` ... (direction shows the RTL/LTR badge) |
| order | smaller numbers come first |
| tags | filter chips (shown when there are more than 3 demos) |
| preview_url | optional live preview link |
| image | optional file name of the preview image (default: preview.webp/jpg/png) |
| files.home / files.footer | file names of the Elementor templates |
| menu_name, home_label | name of the created menu and the label of its first link |
| blog_title | new title if a page with the slug `blog` exists |
| pages | list of pages to create: title, content, template, slug (and `"menu": false` to keep one out of the menu) |
| typography_titles | 4 titles of the Elementor global typography (primary, secondary, text, accent) |
