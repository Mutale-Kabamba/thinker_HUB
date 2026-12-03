<?php

namespace Tests\Feature;

use App\Ai\Agents\PublicCourseAdvisor;
use App\Services\QuizAutoGradingService;
use Illuminate\Support\Facades\Config;
use Laravel\Ai\Enums\Lab;
use Tests\TestCase;

class CloudflareAiProviderTest extends TestCase
{
    public function test_cloudflare_provider_uses_openai_compatible_driver_and_account_endpoint(): void
    {
        $cloudflare = config('ai.providers.cloudflare');

        $this->assertIsArray($cloudflare);
        $this->assertSame('openai-compatible', $cloudflare['driver']);
        $this->assertSame('@cf/meta/llama-3.3-70b-instruct-fp8-fast', $cloudflare['models']['text']['default']);
        $this->assertSame('@cf/meta/llama-3.1-8b-instruct', $cloudflare['models']['text']['cheapest']);
    }

    public function test_candice_puts_cloudflare_first_when_default_is_cloudflare_and_configured(): void
    {
        Config::set('ai.default', 'cloudflare');
        Config::set('ai.providers.cloudflare.key', 'cf-test-token');
        Config::set('ai.providers.cloudflare.url', 'https://api.cloudflare.com/client/v4/accounts/test-acct/ai/v1');
        Config::set('ai.providers.gemini.key', 'gem-test-key');
        Config::set('ai.providers.openai.key', 'openai-test-key');

        $providers = (new PublicCourseAdvisor)->provider();

        $this->assertSame('cloudflare', $providers[0]);
        $this->assertContains('gemini', $providers);
        $this->assertContains(Lab::OpenAI, $providers);
    }

    public function test_candice_uses_cloudflare_as_failover_when_default_is_gemini(): void
    {
        Config::set('ai.default', 'gemini');
        Config::set('ai.providers.cloudflare.key', 'cf-test-token');
        Config::set('ai.providers.cloudflare.url', 'https://api.cloudflare.com/client/v4/accounts/test-acct/ai/v1');
        Config::set('ai.providers.gemini.key', 'gem-test-key');
        Config::set('ai.providers.openai.key', 'openai-test-key');

        $providers = (new PublicCourseAdvisor)->provider();

        $this->assertSame('gemini', $providers[0]);
        $cfIndex = array_search('cloudflare', $providers, true);
        $openAiIndex = array_search(Lab::OpenAI, $providers, true);

        $this->assertIsInt($cfIndex);
        $this->assertIsInt($openAiIndex);
        $this->assertLessThan($openAiIndex, $cfIndex);
    }

    public function test_candice_and_grading_ignore_cloudflare_when_token_is_missing(): void
    {
        Config::set('ai.default', 'cloudflare');
        Config::set('ai.providers.cloudflare.key', null);
        Config::set('ai.providers.cloudflare.url', 'https://api.cloudflare.com/client/v4/accounts/test-acct/ai/v1');
        Config::set('services.gemini.api_key', null);
        Config::set('ai.providers.gemini.key', null);
        Config::set('ai.providers.openai.key', null);
        Config::set('ai.providers.anthropic.key', null);
        Config::set('ai.providers.groq.key', null);

        $providers = (new PublicCourseAdvisor)->provider();

        $this->assertNotContains('cloudflare', $providers);
        $this->assertFalse((new QuizAutoGradingService)->isConfigured());
    }
}
