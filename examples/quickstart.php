<?php

// Run with: ZEND_API_KEY=sent_test_... php examples/quickstart.php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use UseZend\Zend;
use UseZend\ZendException;

$zend = new Zend(); // reads ZEND_API_KEY

try {
    // SMS
    $sms = $zend->messages->send([
        'to' => '+233201234567',
        'body' => 'Hello from Zend!',
        'preferredChannels' => ['sms'],
        'senderId' => 'MyBrand',
    ]);
    echo "SMS {$sms['id']} ({$sms['status']})\n";

    // WhatsApp template, falling back to SMS
    $wa = $zend->messages->send([
        'to' => '+233201234567',
        'templateId' => 'welcome',
        'templateParams' => ['first_name' => 'Ama'],
        'preferredChannels' => ['whatsapp', 'sms'],
        'fallbackEnabled' => true,
        'senderId' => 'MyBrand',
    ]);
    echo "WhatsApp {$wa['id']} ({$wa['status']})\n";

    // Email
    $email = $zend->emails->send([
        'from' => 'you@example.com',
        'to' => 'user@example.com',
        'subject' => 'Hello world',
        'html' => '<p>It works!</p>',
        'text' => 'It works!',
    ]);
    echo "Email {$email['id']} sent\n";

    // Voice (text-to-speech) with SMS fallback
    $call = $zend->voice->send([
        'recipients' => ['+233201234567'],
        'text' => 'Your order has shipped.',
        'fallback' => ['sms' => true, 'smsText' => 'Your order has shipped.'],
    ]);
    echo "Voice batch {$call['batchId']} ({$call['status']})\n";

    // Templates
    $templates = $zend->templates->list(['limit' => 5]);
    echo "You have {$templates['total']} templates\n";
} catch (ZendException $e) {
    fwrite(STDERR, sprintf("Zend error [%s %s]: %s\n", $e->getName(), $e->getStatusCode() ?? '-', $e->getMessage()));
    exit(1);
}
