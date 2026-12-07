# Crystal Lattice Media · installation and editorial handover

## Review the application

The frontend uses React, TypeScript, Vite and Tailwind. The shared host serves PHP and the Vite build. All public photography, fonts and the logo are local assets. The local review site uses a separate MySQL database. The source WordPress site continues to serve its own traffic.

| Review task | Where to go |
|---|---|
| Enquire about a course | Open /courses, choose IELTS Coaching and follow the enquiry button. The confirmation appears after PHP saves the message. |
| Read the enquiry | Sign in at /site-admin/login and open Contact Inquiries. Open a message to see its programme or service subject and mark it read. Mailbox delivery is separate from inbox storage. |
| Edit an article | Open News in the dashboard, search for “6-Day Intensive”, edit the rich text or byline and publish. Visit /the-6-day-intensive-public-speaking-course/. Imported permalinks stay attached to the record even when its internal CMS slug changes. |
| Maintain courses | Use Courses for the title, summary, rich text, featured image, audience, delivery format, confirmed availability and SEO. Blank structured fields stay off the public page. Use body links for related services or dated announcements. |
| Maintain the website | Services controls the service directory. Site content owns the homepage headline, introduction and photograph, company and trainer profiles, contact channels, resources and gallery. Change the gallery through image blocks in its editor. The homepage also draws from published programme, service, trainer, news and testimonial records. |
| Publish proof | Use Testimonials for client-supplied feedback with permission. Put the identifying attribution in the title and approved copy in the body. The homepage only shows this section when published entries exist. |
| Manage media and metadata | Use Media Library for alt text and assets. Use each content editor for its SEO and featured image. SEO Metadata controls site-wide defaults and listing metadata. Keep platform domain and staging indexing in private PHP configuration. |

The confirmed public contact address is crystallatticemedia@gmail.com. Host mail for password resets and optional email 2FA requires its own approved sender. No current programme price or date was inferred from a historical announcement.

### Gallery photos

New CMS uploads are processed with Imagick to remove embedded metadata, including GPS coordinates. The CMS stores the processed image in the database, so the normal database backup includes private photos. Admins and Managers can preview an upload immediately. Visitors can retrieve it once published content uses it. Removing its last published use makes its URL private again. Previously distributed copies and legacy static uploads keep their existing availability.

If the editor reports that the Gallery changed while you were working, keep your tab open. Open the Gallery editor in a second tab, compare the latest saved version, and apply your intended changes there.

## Prepare a separate staging host

1. Provision a staging hostname with HTTPS, its own document root and an empty MySQL database. Confirm Apache rewrite support, PHP 8.3+, PHP CLI access, PDO MySQL, mbstring, sessions, fileinfo and Imagick. For native backup and restore also verify ZIP and the MySQL client utilities. Keep the WordPress document root and database separate.
2. Build on the development machine from the lockfile. Run the following in the checkout.

   ```sh
   npm ci
   npm run lint
   node --experimental-strip-types --test scripts/*.test.ts
   npm run build
   ```

3. Copy the contents of dist, including hidden rewrite files, into the staging document root. Copy php to a private sibling directory named php, as required by the public entry points. The import bundle under php/import contains the optimised images, media manifest and editable content snapshot. For a fresh install, ensure the public uploads directory exists with its .htaccess. For updates, preserve uploads, private config and php/storage. Host paths and shell availability vary by account.
4. Run the native installer from the private checkout. Supply the staging URL, actual document root and staging database. Provision the owner account there. Set allow_indexing to false in php/seo.config.local.php or the equivalent host setting. Use the actual HTTPS staging URL in auth.config.local.php. Configure mail separately and test delivery before enabling email 2FA.

   ```sh
   php php/commands/install.php
   php php/migrate.php status
   php php/commands/import-crystal-lattice.php
   php php/commands/health-check.php --production
   ```

5. Verify the snapshot on a fresh import before editorial changes. Run `php scripts/verify-migration.php` from a private checkout with the installed configuration, public directory and import bundle available. It compares content, canonical URLs, bylines, supplied metadata, legacy media redirects and image checksums. Subsequent editorial changes intentionally cause snapshot comparisons to differ. The importer takes the CMS write lock and records source IDs. A rerun skips existing imported content and retains dashboard edits. It does not synchronise subsequent WordPress edits.
6. Check the enquiry journey, admin sign-in, article editing and legacy URLs over HTTPS. Confirm private PHP, configuration and backups sit outside the document root. Check generated robots and sitemap responses. For local development, use the built PHP preview command below. For Vite development, set PHP_API_URL in .env.local to the local PHP API address.

   ```sh
   APP_URL=http://127.0.0.1:8137 SITE_URL=http://127.0.0.1:8137 SEO_INDEXING=0 php -S 127.0.0.1:8137 -t dist php/preview-router.php
   ```

## Reconcile and release

The bundled snapshot covers 263 articles, ten programmes, six services, six site-content records and 366 local media files. One image was recovered from a published resized JPEG. News section, tag and author memberships are preserved in archive mappings. Programme category feeds remain available as taxonomy archives. The programme landing pages now describe the enquiry path. Source media paths resolve to registered local WebP files. The source inventory records the observed public records and sitemap membership. Drafts, private material, original-resolution backups and rights documentation still require an owner export.

Before a future cutover, compare a fresh export with the snapshot by WordPress ID and modification time. Review additions, revisions, deletions, shortcodes, media originals, approved credits and historical redirect rules. Import additions into staging and reconcile revisions with any newer CMS edits. Review pending times, prices, credentials and asset permissions with the owner. Keep historical announcements dated. Validate the release using a production-like hostname and the intended indexing policy, check direct 200s and single-hop redirects, and export a fresh database and upload backup.

For releases after first installation, enable Total maintenance mode on the new application, take and verify an offline backup, deploy private PHP, run pending migrations, publish the matching frontend build and route manifest, preserve uploaded files and private configuration, then run the health and smoke checks before reopening. The original WordPress deployment remains the rollback target for a future authorised switch. Preserve enquiries and editorial changes made after any switch before reverting traffic. Domain changes, production deployment and live email tests are separate operator actions.

See the framework [installation](../INSTALLATION.md), [deployment](../DEPLOYMENT.md), [mail](../MAIL.md) and [recovery](../BACKUP-AND-RESTORE.md) guides for command options. Use the project's own remote for any future release.
