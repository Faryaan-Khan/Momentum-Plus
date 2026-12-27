<?php
// For the pages that answer a form with JSON
header('Content-Type: application/json');

function answer($values) {
    exit(json_encode($values));
}

function refuse($error) {
    answer(['success' => false, 'error' => $error]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !onlyText($_POST) || !fromHere()) {
    refuse('Not allowed!');
}
