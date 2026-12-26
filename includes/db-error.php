<?php
/** Shown only when the database cannot be reached. No stack traces or credentials. */
declare(strict_types=1);
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Setup needed — SOUND</title>
    <style>
        :root { color-scheme: dark; }
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #090B0E; color: #F5F5F5; font-family: "Segoe UI", Arial, sans-serif; padding: 24px; }
        main { max-width: 620px; border: 1px solid #282E35; background: #11151A; padding: 40px; }
        .label { margin: 0 0 18px; font-size: 11px; letter-spacing: .22em; text-transform: uppercase; color: #A3AAB3; }
        h1 { margin: 0 0 14px; font-size: 34px; font-weight: 600; letter-spacing: -.02em; }
        p { margin: 0 0 16px; color: #A3AAB3; line-height: 1.7; font-size: 15px; }
        ol { margin: 22px 0 0; padding-left: 20px; color: #D5D9DE; line-height: 1.9; font-size: 14px; }
        code { background: #171C22; border: 1px solid #282E35; padding: 2px 6px; font-size: 13px; color: #F5F5F5; }
    </style>
</head>
<body>
<main>
    <p class="label">SOUND — Setup</p>
    <h1>The catalogue is offline.</h1>
    <p>SOUND could not connect to its MySQL database. The website will work as soon as the database is running.</p>
    <ol>
        <li>Start <strong>MySQL</strong> in the XAMPP Control Panel (or run <code>mysql_start.bat</code>).</li>
        <li>Import <code>database/sound_db.sql</code> in phpMyAdmin, or run <code>mysql -u root &lt; database/sound_db.sql</code>.</li>
        <li>If your MySQL user or password is different, update <code>config/config.php</code>.</li>
        <li>Reload this page.</li>
    </ol>
</main>
</body>
</html>
