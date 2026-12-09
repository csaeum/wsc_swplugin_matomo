<?php

declare(strict_types=1);

/*
 * This file is part of WSC Shopware Matomo AI Tracking Plugin.
 *
 * (c) Christian Säum <Christian.Saeum@Web-SEO-Consulting.eu> - Web-SEO-Consulting.eu
 *
 * This source file is subject to the GNU Affero General Public License v3
 * that is bundled with this source code in the file LICENSE.
 */

// Mock Matomo endpoint for tests/integration/run.sh (php -S). Every request is appended as one
// JSON line to MOCK_LOG. MOCK_DELAY (seconds) simulates a slow Matomo.
$log = getenv('MOCK_LOG') ?: '/tmp/wsc-matomo-mock.log';
$delay = (int) (getenv('MOCK_DELAY') ?: 0);

file_put_contents($log, json_encode([
    'method' => $_SERVER['REQUEST_METHOD'] ?? '',
    'path' => parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH),
    'post' => $_POST,
    'get' => $_GET,
], JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);

if ($delay > 0) {
    sleep($delay);
}

http_response_code(204);
