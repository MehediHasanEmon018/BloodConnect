<?php
// Outgoing e-mail (SMTP) settings for the password reset flow.
// Fill in MAIL_USERNAME and MAIL_PASSWORD. Do NOT commit real values to GitHub.
//
// Gmail setup: use a Gmail account with 2-Step Verification ON, then create an
// "App password" at https://myaccount.google.com/apppasswords and paste the
// 16 characters below (spaces are ignored). Your normal Gmail password will NOT work.

define('MAIL_HOST',     'smtp.gmail.com');
define('MAIL_PORT',     587);
define('MAIL_SECURE',   'tls');                  // 'tls' (port 587), 'ssl' (port 465) or '' (none, local test servers only)
define('MAIL_USERNAME', '');   // project Gmail
define('MAIL_PASSWORD', '');                     // 16-character Gmail App Password
define('MAIL_FROM',     MAIL_USERNAME);          // Gmail only sends from the account itself
define('MAIL_FROM_NAME','BloodConnect');

// Public address of the site, used inside the reset link. Leave '' to auto-detect,
// or set it explicitly for production, e.g. 'https://bloodconnect.infinityfreeapp.com'
// (or 'http://localhost/bloodconnect' on XAMPP). Setting it is safer.
define('MAIL_APP_URL',  'https://blooodconnect.rf.gd');

// How long a reset link stays valid.
define('PASSWORD_RESET_MINUTES', 30);

// true  = Forgot Password shows the real SMTP error on screen (use while testing).
// false = always show the same generic message (use on the live site).
define('MAIL_DEBUG', false);