<?php
// playchirp.com/review-feedback/?t=<token>&f=<1-3> : monthly feedback form for the Mental Health
// Professional Review Program. Not linked anywhere; each reviewer gets their own link by email.
declare(strict_types=1);
require_once __DIR__ . '/../api/auth-lib.php';
require_once __DIR__ . '/../api/review-lib.php';
reviewFormPage();
