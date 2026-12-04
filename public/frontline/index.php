<?php
// playchirp.com/frontline : Chirp programs page (programs-site.php, drawn through api/pro.php like /clinicians).
$_GET['page'] = 'audience';
$_GET['a'] = 'frontline';
require dirname(__DIR__) . '/api/pro.php';
