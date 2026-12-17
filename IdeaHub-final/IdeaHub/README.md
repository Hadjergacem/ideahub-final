# IdeaHub

A platform for sharing ideas. Members submit ideas, and the admin reviews them. Once approved, ideas are visible to everyone, and members can like and comment on them.

Built with PHP and MySQL, without a framework.

## Features

| Visitor | Member | Admin |
|---|---|---|
| Browse published ideas | All visitor features, plus likes and comments | Approve or reject ideas, with a reason for rejection |
| Create an account and log in | Submit ideas and track their status | Unpublish or delete ideas |
| | Edit rejected ideas and resubmit them | Change user roles or delete users |
| | Update profile details and password | Delete any comment |

## Requirements

- WAMP or XAMPP (Apache 2.4)
- PHP 8.0 or later with the `mbstring` and `fileinfo` extensions
- MySQL 5.7 or later, or MariaDB 10.3 or later

## Getting Started

1. Copy the `IdeaHub` folder to `C:\wamp64\www\` (or `htdocs` if you use XAMPP).
2. Start Apache and MySQL.
3. Open phpMyAdmin. Go to the **Import** tab and import `database/schema.sql`.
4. Optionally, import `database/demo-data.sql` to load sample data.
5. If your MySQL user has a password, update `config/config.php`.
6. Open <http://localhost/IdeaHub/>.

## Demo Accounts

| Role | Email | Password |
|---|---|---|
| Admin | `admin@ideahub.local` | `Admin@12345` |
| Member | `member@ideahub.local` | `Member@12345` |

Change both passwords or delete the demo accounts before using the site for real.

If you are not using the demo data, create an account on the registration page, then run this query in phpMyAdmin:

```sql
UPDATE users SET role = 'admin' WHERE email = 'your@email.com';
```

## Upgrading from an Older Version

1. Back up the database and the `uploads` folder.
2. Delete the old project files. Do not copy the new files over them.
3. Import `database/schema.sql`. It leaves existing tables unchanged and adds the missing `login_attempts` table.
4. **Do not** import `demo-data.sql`.
5. Copy your existing images to `uploads/avatars/`.
6. Recommended: Check for duplicate usernames. If there are none, add a unique constraint:

```sql
ALTER TABLE users ADD UNIQUE (username);
```

## Project Structure

```text
IdeaHub/
├── index.php  login.php  register.php  logout.php
├── explore.php            Browse ideas
├── profile.php            Account and password settings for members and admins
├── member/                Member dashboard and ideas
├── admin/                 Admin dashboard
├── actions/               Likes and comments
├── includes/              Shared code for sessions, permissions, security, and layout
├── config/config.php      Database settings
├── database/              SQL files
├── assets/                CSS and JavaScript
└── uploads/avatars/       User profile pictures
```

## Security

- Prepared statements help protect against SQL injection.
- Output encoding and Content Security Policy help protect against XSS.
- A CSRF token is checked on every POST request.
- Passwords are hashed using `password_hash`.
- Session cookies use `HttpOnly` and `SameSite`.
- Login is temporarily blocked for 15 minutes after 5 failed attempts.
- Uploaded images are checked, and script execution is blocked in the upload directory.
- Internal directories are protected by `.htaccess` files.

For deployment on a public server, use HTTPS and a dedicated database user with a strong password instead of `root`.