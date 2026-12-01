<?php

function redirect($path) {
    $url = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    header("Location: " . $url);
    exit;
}