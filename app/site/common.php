<?php
/** Who the site belongs to: used by the home, links and cards pages. */
$name = setting('name');
$roles = lines(setting('roles'));
$phones = array_filter([[setting('phone1'), setting('phone1_label')], [setting('phone2'), setting('phone2_label')]], fn($x) => $x[0] !== '');
$hello = "Hello $name, I found your website and would like to talk about a project.";
$main = $phones ? wa(reset($phones)[0], $hello) : '';
$social = [];
foreach (['facebook', 'instagram', 'linkedin', 'github', 'x', 'youtube', 'tiktok', 'behance', 'dribbble'] as $s) if ($u = safe_url(setting($s))) $social[$s] = $u;
$mark = '<svg class="logo" viewBox="90 22 120 136" aria-hidden="true"><path d="M150 34 198 62V118L150 146 102 118V62Z"/><path d="M172 74 150 61 128 74V87L172 100V113L150 126 128 113"/></svg>';

/** Records shown on the website. Empty when the table is still to be made by the next visit to the office. */
function live_rows(string $t): array { try { return rows("SELECT * FROM {{$t}} WHERE live=1 ORDER BY sort, id"); } catch (PDOException) { return []; } }
