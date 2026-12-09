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

namespace WSC\WSCPluginSWMatomo\Tests\Unit\Detector;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use WSC\WSCPluginSWMatomo\Detector\AiBotDetector;

final class AiBotDetectorTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function aiBots(): iterable
    {
        yield 'chatgpt' => ['Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; ChatGPT-User/1.0; +https://openai.com/bot', 'chatgpt-user'];
        yield 'chatgpt simple' => ['ChatGPT-User/1.0', 'chatgpt-user'];
        yield 'claude' => ['Mozilla/5.0 (compatible; Claude-User/1.0; +Claude-User@anthropic.com)', 'claude-user'];
        yield 'perplexity' => ['Mozilla/5.0 (compatible; Perplexity-User/1.0; +https://perplexity.ai/perplexity-user)', 'perplexity-user'];
        yield 'mistral' => ['MistralAI-User/1.0', 'mistralai-user'];
        yield 'gemini research' => ['Gemini-Deep-Research', 'gemini-deep-research'];
        yield 'notebooklm' => ['Google-NotebookLM', 'google-notebooklm'];
        yield 'gemini notebook' => ['Google-GeminiNotebook', 'google-gemininotebook'];
        yield 'lower case' => ['chatgpt-user/2', 'chatgpt-user'];
    }

    #[DataProvider('aiBots')]
    public function testDetectsAiChatbots(string $userAgent, string $expected): void
    {
        $detector = new AiBotDetector();

        self::assertTrue($detector->isAiBot($userAgent));
        self::assertSame($expected, $detector->match($userAgent));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function nonBots(): iterable
    {
        yield 'browser' => ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Safari/537.36'];
        yield 'googlebot' => ['Mozilla/5.0 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)'];
        yield 'gptbot crawler' => ['Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko); compatible; GPTBot/1.2; +https://openai.com/gptbot'];
        yield 'claudebot crawler' => ['Mozilla/5.0 (compatible; ClaudeBot/1.0; +claudebot@anthropic.com)'];
        yield 'perplexitybot crawler' => ['Mozilla/5.0 (compatible; PerplexityBot/1.0)'];
        yield 'empty' => [''];
        yield 'blank' => ['   '];
        yield 'suffix glued' => ['xchatgpt-userx'];
    }

    #[DataProvider('nonBots')]
    public function testIgnoresOtherAgents(string $userAgent): void
    {
        $detector = new AiBotDetector();

        self::assertFalse($detector->isAiBot($userAgent));
        self::assertNull($detector->match($userAgent));
    }

    public function testAdditionalUserAgentsExtendTheList(): void
    {
        $detector = new AiBotDetector(['MyAssistant-Fetcher']);

        self::assertTrue($detector->isAiBot('Mozilla/5.0 (compatible; MyAssistant-Fetcher/2.0)'));
        self::assertTrue($detector->isAiBot('ChatGPT-User/1.0'));
    }

    public function testIgnoredUserAgentsWinOverTheDefaultList(): void
    {
        $detector = new AiBotDetector([], ['ChatGPT-User']);

        self::assertFalse($detector->isAiBot('ChatGPT-User/1.0'));
        self::assertTrue($detector->isAiBot('Claude-User/1.0'));
    }

    public function testShortIdentifierRespectsWordBoundaries(): void
    {
        $detector = new AiBotDetector(['code']);

        self::assertFalse($detector->isAiBot('Mozilla/5.0 VSCode/1.90'));
        self::assertTrue($detector->isAiBot('Mozilla/5.0 (compatible; code/1.0)'));
    }

    public function testRegexCharactersInIdentifiersAreEscaped(): void
    {
        $detector = new AiBotDetector(['my.bot+1'], [], []);

        self::assertTrue($detector->isAiBot('x my.bot+1 y'));
        self::assertFalse($detector->isAiBot('x myXbot+1 y'));
    }

    public function testEmptyListNeverMatches(): void
    {
        $detector = new AiBotDetector([], [], []);

        self::assertFalse($detector->isAiBot('ChatGPT-User/1.0'));
    }

    public function testDefaultListContainsExactlyTheMatomoChatbots(): void
    {
        $list = AiBotDetector::defaultUserAgents();
        sort($list);

        self::assertSame([
            'chatgpt-user',
            'claude-user',
            'gemini-deep-research',
            'google-gemininotebook',
            'google-notebooklm',
            'mistralai-user',
            'perplexity-user',
        ], $list);
    }
}
