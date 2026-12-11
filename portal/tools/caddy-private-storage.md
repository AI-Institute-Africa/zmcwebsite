# Private uploads: web server rule

Applicant uploads (documents, payment proofs and waivers, appeal and complaint
attachments, walk-in intake photos, draft uploads) live under
`storage/app/public/`, which `public/storage` links to. Served as static files,
anyone with the link could open them.

`PrivateStorageController` (route `storage.private`, `GET /storage/{path}`) checks
that the viewer is staff or owns the file. For it to run, the web server must pass
these paths to Laravel instead of serving the file. On production (Caddy, `:8080`
site in `/etc/caddy/Caddyfile`), add inside the site block, before `php_fastcgi`:

```
	@private_storage path_regexp ^/storage/(documents|payment_proofs|renewal_payment_proofs|appeals|complaints|intake-photos|temp|tmp-fileinfo-test)/
	rewrite @private_storage /index.php
```

Caddy keeps the original URL in `REQUEST_URI`, so Laravel still routes on
`/storage/...`. Then `sudo caddy validate --config /etc/caddy/Caddyfile` and
`sudo systemctl reload caddy`.

Keep the folder list in step with `PrivateStorageController::PRIVATE_DIRS`.

Check (should be 404 when logged out):

```
curl -s -o /dev/null -w '%{http_code}\n' https://portal.zmc.org.zw/storage/payment_proofs/does-not-exist.pdf
```

On a server without the rule the same URL also gives 404, so test with a real
file path taken from the server; logged out it must be 404, not 200.
