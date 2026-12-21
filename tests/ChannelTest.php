<?php

namespace NotificationChannels\Webhook\Test;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Notifications\Notification;
use Mockery;
use NotificationChannels\Webhook\Exceptions\CouldNotSendNotification;
use NotificationChannels\Webhook\WebhookChannel;
use NotificationChannels\Webhook\WebhookMessage;
use Orchestra\Testbench\TestCase;

class ChannelTest extends TestCase
{
    /** @test */
    public function it_can_send_a_notification()
    {
        $response = new Response(200);
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')
            ->once()
            ->with(
                'https://notifiable-webhook-url.com',
                [
                    'query' => null,
                    'body' => '{"payload":{"webhook":"data"}}',
                    'verify' => false,
                    'headers' => [
                        'User-Agent' => 'WebhookAgent',
                        'X-Custom' => 'CustomHeader',
                    ],
                ]
            )
            ->andReturn($response);
        $channel = new WebhookChannel($client);
        $channel->send(new TestNotifiable(), new TestNotification());
    }

    /** @test */
    public function it_can_send_a_notification_with_2xx_status()
    {
        $response = new Response(201);
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')
            ->once()
            ->with(
                'https://notifiable-webhook-url.com',
                [
                    'query' => null,
                    'body' => '{"payload":{"webhook":"data"}}',
                    'verify' => false,
                    'headers' => [
                        'User-Agent' => 'WebhookAgent',
                        'X-Custom' => 'CustomHeader',
                    ],
                ]
            )
            ->andReturn($response);
        $channel = new WebhookChannel($client);
        $channel->send(new TestNotifiable(), new TestNotification());
    }

    /** @test */
    public function it_can_send_a_notification_with_query_string()
    {
        $response = new Response();
        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')
            ->once()
            ->with(
                'https://notifiable-webhook-url.com',
                [
                    'query' => [
                        'webhook' => 'data',
                    ],
                    'verify' => false,
                    'headers' => [
                        'User-Agent' => 'WebhookAgent',
                        'X-Custom' => 'CustomHeader',
                    ],
                ]
            )
            ->andReturn($response);

        $channel = new WebhookChannel($client);
        $channel->send(new TestNotifiable(), new QueryTestNotification());
    }

    /** @test */
    public function it_can_send_a_notification_as_form_urlencoded()
    {
        $response = new Response();
        $client = \Mockery::mock(Client::class);
        $client->shouldReceive('post')
            ->once()
            ->with(
                'https://notifiable-webhook-url.com',
                [
                    'query' => null,
                    'form_params' => [
                        'webhook' => 'data',
                    ],
                    'verify' => false,
                    'headers' => [
                        'User-Agent' => 'WebhookAgent',
                        'X-Custom' => 'CustomHeader',
                    ],
                ]
            )
            ->andReturn($response);

        $channel = new WebhookChannel($client);
        $channel->send(new TestNotifiable(), new FormTestNotification());
    }

    /** @test */
    public function it_sends_a_notification_through_a_real_guzzle_client_without_optional_options()
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200)]));
        $stack->push(Middleware::history($history));
        $channel = new WebhookChannel(new Client(['handler' => $stack]));

        $response = $channel->send(new TestNotifiable(), new PlainTestNotification());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertCount(1, $history);
        $this->assertSame('POST', $history[0]['request']->getMethod());
        $this->assertSame('{"webhook":"data"}', (string) $history[0]['request']->getBody());
    }

    /**
     * @test
     */
    public function it_throws_an_exception_when_it_could_not_send_the_notification()
    {
        $response = new Response(500);

        $this->expectException(CouldNotSendNotification::class);
        $this->expectExceptionMessage('Webhook responded with an error: ``');
        $this->expectExceptionCode(500);

        $client = Mockery::mock(Client::class);
        $client->shouldReceive('post')
            ->once()
            ->andReturn($response);
        $channel = new WebhookChannel($client);
        $channel->send(new TestNotifiable(), new TestNotification());
    }
}

class TestNotifiable
{
    use \Illuminate\Notifications\Notifiable;

    /**
     * @return int
     */
    public function routeNotificationForWebhook()
    {
        return 'https://notifiable-webhook-url.com';
    }
}

class TestNotification extends Notification
{
    public function toWebhook($notifiable)
    {
        return
            (new WebhookMessage(
                [
                    'payload' => [
                        'webhook' => 'data',
                    ],
                ]
            ))->userAgent('WebhookAgent')
                ->header('X-Custom', 'CustomHeader');
    }
}

class QueryTestNotification extends Notification
{
    public function toWebhook($notifiable)
    {
        return
            (new WebhookMessage())
            ->query(['webhook' => 'data'])
            ->userAgent('WebhookAgent')
            ->header('X-Custom', 'CustomHeader');
    }
}

class FormTestNotification extends Notification
{
    public function toWebhook($notifiable)
    {
        return (new WebhookMessage())
            ->form(['webhook' => 'data'])
            ->userAgent('WebhookAgent')
            ->header('X-Custom', 'CustomHeader');
    }
}

class PlainTestNotification extends Notification
{
    public function toWebhook($notifiable)
    {
        return (new WebhookMessage())->data(['webhook' => 'data']);
    }
}
