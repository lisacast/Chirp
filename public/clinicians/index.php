<?php
// playchirp.com/clinicians : the Chirp Pro Clinician Program page (free year for vetted clinicians).
// The page and its application form live in api/pro.php (pro-program-site.php); the form posts to /pro.
$_GET['page'] = 'program';
require dirname(__DIR__) . '/api/pro.php';
