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

// AI chatbots that Matomo stores with recMode=1 (matomo.org FAQ "AI chatbot tracking with the
// HTTP Tracking API"; same list as the Contao reference bundle). Matomo silently discards
// every other bot, so crawlers such as GPTBot or Googlebot are deliberately not listed.
// Extend via plugin configuration (additional user agents) until this list is updated.
return [
    'chatgpt-user',
    'claude-user',
    'gemini-deep-research',
    'google-gemininotebook',
    'google-notebooklm',
    'mistralai-user',
    'perplexity-user',
];
