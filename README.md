# zend-php

PHP client for the [Zend](https://tryzend.dev) messaging platform. Send SMS, WhatsApp, email, and voice messages, and read message templates, from a single client.

📚 **[Read the docs →](https://tryzend.com/docs)**

## Installation

```bash
composer require usezend/zend-php
```

Requires PHP 8.1 or later with the `curl` and `json` extensions. No other dependencies.

## Usage

```php
use UseZend\Zend;

$zend = new Zend('sent_live_...');
```

The API key falls back to the `ZEND_API_KEY` environment variable:

```php
$zend = new Zend();
```

Override the base URL (e.g. staging) or the request timeout, or set `ZEND_BASE_URL`:

```php
$zend = new Zend('sent_live_...', [
    'baseUrl' => 'https://staging.api.tryzend.com',
    'timeout' => 30, // seconds
    'headers' => ['X-Request-Id' => 'abc123'],
]);
```

`baseUrl` defaults to `https://api.tryzend.com`, and `timeout` defaults to 30 seconds.

Parameters are plain arrays with camelCase keys, matching the other Zend SDKs. Every method returns the response as an associative array (camelCase keys) and throws a `ZendException` on failure. See [Errors](#errors).

## Send SMS / WhatsApp

```php
$sms = $zend->messages->send([
    'to' => '+233201234567',
    'body' => 'Hello from Zend!',
    'preferredChannels' => ['sms'],
    'senderId' => 'MyBrand',
    'fallbackEnabled' => true,
    'priority' => 'high',
    'deliveryPriority' => 'speed',
    'webhookUrl' => 'https://your-app.com/webhooks/zend',
]);

echo "Message {$sms['id']} ({$sms['status']})";
```

WhatsApp with a template, falling back to SMS:

```php
$zend->messages->send([
    'to' => '+233201234567',
    'templateId' => 'welcome',
    'templateParams' => ['first_name' => 'John'],
    'preferredChannels' => ['whatsapp', 'sms'],
    'fallbackEnabled' => true,
    'senderId' => 'MyBrand',
]);
```

`templateParams` keys are sent exactly as you write them, since they're your template's variable names.

> Media (images, documents) on WhatsApp is defined in the approved template itself, not passed at send time.

Send to many recipients in one call:

```php
$zend->messages->sendBulk([
    'messages' => [
        ['to' => '+233201234567', 'body' => 'Hi Ama!'],
        ['to' => '+233207654321', 'body' => 'Your code is 123456', 'templateParams' => ['code' => '123456']],
    ],
    'preferredChannels' => ['sms'],
    'senderId' => 'MyBrand',
    'fallbackEnabled' => true,
    'webhookUrl' => 'https://your-app.com/webhooks/zend',
]);
```

Other `messages` methods: `get($id)`, `list(['limit' => ..., 'offset' => ...])`, `cancel($id)`, `retry($id)`.

## Send Email

```php
$email = $zend->emails->send([
    'from' => 'you@example.com',
    'to' => 'user@gmail.com',
    'subject' => 'Hello world',
    'html' => '<p>It works!</p>',
    'text' => 'It works!',
]);

echo "Email {$email['id']} sent";
```

Attach files with `attachments`. Pass either `content` (the raw file bytes) or `path` (a local file); the SDK base64-encodes it for you:

```php
$zend->emails->send([
    'from' => 'you@example.com',
    'to' => 'user@gmail.com',
    'subject' => 'Your invoice',
    'html' => '<p>Invoice attached.</p>',
    'attachments' => [
        ['filename' => 'invoice.pdf', 'path' => '/tmp/invoice.pdf', 'contentType' => 'application/pdf'],
        ['filename' => 'notes.txt', 'content' => $notes],
    ],
]);
```

Limits: at most 10 attachments, 7 MB total.

Copy other people with `cc` and `bcc` (at most 50 recipients per email):

```php
$zend->emails->send([
    'from' => 'you@example.com',
    'to' => 'user@gmail.com',
    'cc' => ['manager@example.com', 'accounts@example.com'],
    'bcc' => 'records@example.com',
    'subject' => 'Your invoice',
    'html' => '<p>Your invoice is ready.</p>',
]);
```

Other `emails` methods: `get($id)`, `list(['limit' => ..., 'offset' => ...])`.

## Send Voice

Text-to-speech, falling back to SMS if the call isn't answered:

```php
$zend->voice->send([
    'recipients' => ['+233201234567'],
    'text' => 'Your order has shipped.',
    'voice' => 'female',
    'retry' => true,
    'callbackUrl' => 'https://your-app.com/webhooks/voice',
    'fallback' => [
        'sms' => true,
        'smsText' => 'Your order has shipped.',
        'senderId' => 'MyBrand',
    ],
]);
```

Or play a hosted audio file (MP3/WAV):

```php
$zend->voice->send([
    'recipients' => ['+233201234567'],
    'voiceUrl' => 'https://cdn.example.com/message.mp3',
    'fallback' => ['sms' => true, 'smsText' => 'You have a new message.'],
]);
```

To send a local audio file, upload it first and pass the returned `url` as `voiceUrl`:

```php
$upload = $zend->voice->upload('/path/to/message.mp3');
$zend->voice->send(['recipients' => ['+233201234567'], 'voiceUrl' => $upload['url']]);
```

Other `voice` methods: `get($batchId)`, `list(['limit' => ..., 'offset' => ...])`.

## Templates

Templates are read-only from this SDK:

```php
$templates = $zend->templates->list([
    'category' => 'transactional',
    'status' => 'active',
    'limit' => 20,
    'offset' => 0,
]);

echo "You have {$templates['total']} templates";

$template = $zend->templates->get('welcome');
echo $template['name'];
```

## Errors

Every method throws `UseZend\ZendException` on failure: API errors, timeouts and network failures alike.

```php
use UseZend\ZendException;

try {
    $zend->messages->send(['to' => '+233201234567', 'body' => 'Hello!']);
} catch (ZendException $e) {
    $e->getMessage();    // human-readable description
    $e->getName();       // "api_error", "timeout", "application_error", or a server value such as "validation_error"
    $e->getStatusCode(); // HTTP status code, or null for timeouts/network failures
    $e->getErrorCode();  // provider error code, when available
}
```

> Coming from `@usezend/node`? Its `{ data, error }` result becomes a return value plus `try`/`catch`.

## Custom HTTP transport

Requests go through `ext-curl` by default. To route them through your own HTTP stack (a proxy, custom TLS, or a fake in tests), implement `UseZend\Http\Transport` and pass it in:

```php
$zend = new Zend('sent_live_...', ['transport' => new MyTransport()]);
```

## Full example

See [`examples/quickstart.php`](./examples/quickstart.php) for a complete walkthrough of SMS, WhatsApp, email, voice, and templates.

## Development

```bash
composer install
composer test      # PHPUnit
composer analyse   # PHPStan (level 8)
```

## License

MIT
