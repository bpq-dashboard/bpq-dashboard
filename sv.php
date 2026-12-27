<?php
/**
 * sv.php - visit counter for a web site hosted elsewhere (v1.6.1-p61).
 *
 * Each page of the other site loads
 *     https://YOUR-DASHBOARD/sv.php?s=www&p=/page.html&r=<referrer>
 * nginx's access log records the request, and scripts/visitor-stats.py counts
 * it as a view of site "www". This file does nothing else: no cookies, nothing
 * stored, nothing sent back.
 */
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex');
header('Content-Type: text/plain');
http_response_code(204);
