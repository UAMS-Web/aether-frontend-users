One entry per symptom, as you meet it: the message or behavior, its cause, and the fix. Setting up a site (a reset link that opens the Control Panel, a page's name in the header, a member who can reach the Control Panel) is covered in [Set up member accounts](Set-up-member-accounts.md#troubleshooting).

- [An account page address is not a site-relative path](#an-account-page-address-is-not-a-site-relative-path)
- [Fixed](#fixed)

## An account page address is not a site-relative path

A page that links to an account page fails, and the log holds:

```text
local.ERROR: The setting aether-frontend-users.urls.login is "https://example.com/login", which is not a site-relative path. Set it to a path that starts with a single "/", such as "/login", or remove it to use the default.
```

**Cause:** the named key in `config/aether-frontend-users.php` holds a value that is empty, absolute (`https://...`), protocol-relative (`//...`), missing its leading `/`, or holds whitespace or a `\`. The add-on refuses it so that a setting cannot send a visitor to another site.

**Fix:** set the key to the page's path on the site, such as `/members/sign-in`, or remove it to use the default. Rebuild the configuration cache if the site caches it.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted.
