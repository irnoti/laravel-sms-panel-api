<?php

namespace Irnoti\SmsPanelApi\Tests\Unit;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Irnoti\SmsPanelApi\Exceptions\IrnotiApiException;
use Irnoti\SmsPanelApi\IrnotiClient;
use Irnoti\SmsPanelApi\Tests\TestCase;

class RetryTest extends TestCase
{
    private int $calls = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Sleep::fake();
    }

    /** Answers each call with the next entry (the last one repeats). */
    private function fakeSequence(array ...$answers): void
    {
        Http::fake(function () use ($answers) {
            [$status, $headers] = $answers[min($this->calls++, count($answers) - 1)] + [1 => []];
            if ($status === 0) {
                throw new ConnectionException('down');
            }

            return Http::response([], $status, $headers);
        });
    }

    private function attempts(callable $call): int
    {
        try {
            $call(app(IrnotiClient::class));
        } catch (IrnotiApiException|ConnectionException) {
        }

        return $this->calls;
    }

    public function test_get_is_retried_once_on_5xx(): void
    {
        $this->fakeSequence([503]);
        $this->assertSame(2, $this->attempts(fn ($c) => $c->request('get', '/wallet')));
    }

    public function test_send_without_key_is_never_repeated(): void
    {
        $this->fakeSequence([503]);
        $this->assertSame(1, $this->attempts(fn ($c) => $c->sms()->send(text: 'x', to: '09121234567')));
    }

    public function test_send_with_key_is_retried_after_network_error(): void
    {
        $this->fakeSequence([0]);
        $this->assertSame(2, $this->attempts(fn ($c) => $c->sms()->send(text: 'x', to: '09121234567', idempotencyKey: 'k1')));
    }

    public function test_key_on_an_endpoint_that_ignores_it_is_not_retried(): void
    {
        $this->fakeSequence([503]);
        $this->assertSame(1, $this->attempts(fn ($c) => $c->request('post', '/phonebook/groups', [], ['Idempotency-Key' => 'k1'])));
    }

    public function test_client_errors_are_not_retried(): void
    {
        $this->fakeSequence([422]);
        $this->assertSame(1, $this->attempts(fn ($c) => $c->request('get', '/wallet')));
    }

    public function test_429_is_retried_when_retry_after_is_short_even_for_a_post(): void
    {
        $this->fakeSequence([429, ['Retry-After' => '2']], [201]);
        $this->assertSame(2, $this->attempts(fn ($c) => $c->sms()->send(text: 'x', to: '09121234567')));
    }

    public function test_429_with_a_long_retry_after_is_returned_at_once(): void
    {
        $this->fakeSequence([429, ['Retry-After' => '3600']]);
        $this->assertSame(1, $this->attempts(fn ($c) => $c->request('get', '/wallet')));
    }

    public function test_raising_times_still_never_repeats_an_unsafe_send(): void
    {
        config()->set('sms-panel-api.retry.times', 5);
        $this->fakeSequence([503]);
        $this->assertSame(1, $this->attempts(fn () => IrnotiClient::withKey('irn_test_key', 'https://irnoti.test/api')->sms()->send(text: 'x', to: '09121234567')));
    }
}
