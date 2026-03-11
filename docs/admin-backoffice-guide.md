# Admin Backoffice Guide

This guide explains how to use the admin panel at `/admin`.

## 1. Access And Roles

1. Open `http://<your-host>/admin`.
2. Login with an account that has admin/editor permissions.
3. Main navigation:
   - `Dashboard`
   - `Contents`
   - `Comments`
   - `Media Assets`
   - `Profile Sections`
   - `Site Settings`
   - `Users`

## 2. Dashboard (Website Data Board)

The dashboard contains three data widgets:

1. `Site Overview`
   - Total content count
   - Post / Portfolio split
   - User count
   - Approved / pending comments
   - Media assets
   - Total views and likes
2. `Publishing Activity (Last 14 Days)`
   - Published posts trend
   - Published portfolio trend
   - New comments trend
3. `Top Content by Views`
   - Top viewed posts/portfolio items
   - Quick open links

Use the dashboard first to check platform health before editing content.

## 3. Create A New Blog Post / Portfolio Item

Path: `Contents` -> `Create`

1. In `General` tab:
   - Choose `Type`:
     - `Blog Post` for blog
     - `Portfolio` for portfolio
   - Set `Visibility` (`Public`, `Login Required`, `Private`)
   - Optionally enable `Pinned` / `Featured`
   - Confirm `Author`
2. Fill language tabs:
   - `Simplified Chinese`
   - `Traditional Chinese`
   - `English`
   - Recommended minimum fields:
     - `Title`
     - `Slug`
     - `Status` (`Published` when ready)
     - `Excerpt`
     - `Content`
3. In `Categories & Tags`:
   - Select categories/tags/series
   - You can create a new tag directly (3-language names supported)
4. Save record.
5. Open record -> `Media` relation tab:
   - Upload cover images, gallery images, video, PDF/PPT attachments.
   - Set collection (`featured`, `gallery`, `attachments`) and order.

## 4. Edit Existing Post / Portfolio

Path: `Contents` -> choose record -> `Edit`

1. Update fields in `General` and language tabs.
2. Update categories/tags/series in `Categories & Tags`.
3. Save.
4. Adjust media in relation tab if required.

Notes:
- Markdown is supported. Use `Content format = Markdown`.
- For portfolio details:
  - Attach PDF/PPT in `attachments`.
  - Attach video files for video showcase.

## 5. About Page Management

Two places control About content:

1. `Site Settings` -> `About Profile`
   - Avatar URL
   - Name / headline / education / statement (3 languages)
   - Contact and social links
2. `Site Settings` -> `Site Info`
   - `Home Hero Background URL` for single-image fallback
   - `Home Hero Background Albums`:
     - `Light Theme Gallery`
     - `Dark Theme Gallery`
   - Homepage hero picks gallery based on current theme
3. `Profile Sections`
   - Structured sections (education, experience, publications, awards, etc.)
   - Reorder sections/items
   - Toggle visibility
   - Edit translations for each item

## 6. Resume Export

Path: `Site Settings`

Use:
- `Export Resume (Simplified Chinese)`
- `Export Resume (Traditional Chinese)`
- `Export Resume (English)`

The export endpoint generates a Markdown resume snapshot from current profile data.

## 7. Comment Moderation

Path: `Comments`

1. Filter by status (`pending`, `approved`, `rejected`, `spam`).
2. Review and approve/reject as needed.
3. Use `Site Settings` -> `Comments` to configure:
   - Moderation mode
   - Rate limit

## 8. Media Library Best Practices

Path: `Media Assets`

1. Keep file naming clear and consistent.
2. Upload optimized images where possible.
3. For cover images, use a single featured image per content.
4. Use gallery collection for image sets, attachments for documents.

## 9. Performance Tips For Admin Users

1. Avoid uploading very large files in one batch.
2. Publish with complete metadata once (title/slug/excerpt) to reduce rework.
3. Use search/filter in list pages instead of loading very large pages manually.
4. Review pending comments regularly to keep moderation queue short.

## 10. Common Issues

1. `Slug already exists`
   - Change slug to a unique value in the same locale.
2. `Content not visible on frontend`
   - Check translation `Status` is `Published`.
   - Check publish time and visibility.
3. `Media preview unavailable`
   - Wait until processing finishes.
   - Verify media status is not failed.

---

If you need onboarding for new admins, start with:
1. Dashboard overview
2. Creating one blog post
3. Editing one profile section
4. Media upload workflow
