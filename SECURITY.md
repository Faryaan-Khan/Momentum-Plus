# Security

## What protects your account

- Passwords are stored as hashes, never as plain text.
- Five wrong passwords lock an account for 15 minutes, and many tries from one place are slowed down.
- The login gets a new ID each time, and only a hash of it is stored. A new password logs out every other device.
- Links in emails work once, for a short time, and are stored as hashes.
- Google login opens an existing password account only after its password was entered once.
- Everyone can only see and change their own data.

## What protects the site

- Every query that takes input is a prepared statement, and everything people type is escaped before it is shown.
- The browser is told to run only the site's own scripts, and other websites cannot put the site in a frame or save anything in your name.
- Pages with personal data are never kept by the browser.

`tests/security.sh` tries to break these rules on every pull request.
