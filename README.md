# THKK static site for RackForest shared hosting

## Stack
- HTML + CSS + JavaScript
- PHP contact form endpoint: send.php
- Apache routing via .htaccess

## Upload steps to RackForest
1. In cPanel or FTP, upload all files to public_html.
2. Ensure .htaccess is uploaded (hidden files must be visible in your FTP tool).
3. In cPanel PHP settings, use PHP 8.1+.
4. Test these pages:
   - /
   - /about
   - /blog
   - /kapcsolat
   - /kozos-kepviselo-pecs
5. Submit a test form on /kapcsolat.

## Contact form
- Incoming messages are sent to: info@thkk.hu
- Edit send.php and update this line if needed:
  $to = 'info@thkk.hu';
- The script uses the local mail() function from the hosting provider.

## Domain and aliases
- Canonical domain is set to thkk.hu in .htaccess.
- Any alias domain hosted in the same document root will 301 redirect to thkk.hu.

## Important DNS / hosting notes
- Keep all alias domains pointed to the same hosting account.
- Ensure SSL is active for each domain before forcing HTTPS.
- If you need temporary bypass before SSL is ready, comment out the HTTPS rule in .htaccess.

## SEO notes
- Canonical tags are set on every page.
- robots.txt and sitemap.xml are included.
- Replace placeholder blog content with real posts.

## Kapcsolódó repók

- `thkk` – a weboldal korábbi Next.js kísérlete, nem ez valósult meg.
- `thkk_szavazas` – társasházi közgyűlési jelenlét- és szavazáskezelő alkalmazás.
