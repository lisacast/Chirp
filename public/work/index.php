<?php
// playchirp.com/work : Chirp programs page (programs-site.php, drawn through api/pro.php like /clinicians).
$_GET['page'] = 'audience';
$_GET['a'] = 'work';
require dirname(__DIR__) . '/api/pro.php';
