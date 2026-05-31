<?php

declare(strict_types=1);

use App\Support\MailerConfiguration;

test('blank extra mailers return an empty array', function () {
    expect(MailerConfiguration::extraMailers(''))->toBe([])
        ->and(MailerConfiguration::extraMailers('   '))->toBe([])
        ->and(MailerConfiguration::extraMailers(null))->toBe([]);
});

test('valid extra mailers json returns named mailer configuration', function () {
    expect(MailerConfiguration::extraMailers('{"emailit":{"transport":"emailit"}}'))
        ->toBe([
            'emailit' => [
                'transport' => 'emailit',
            ],
        ]);
});

test('invalid extra mailers json throws a clear exception', function () {
    MailerConfiguration::extraMailers('{invalid-json');
})->throws(InvalidArgumentException::class, 'MAIL_EXTRA_MAILERS must be valid JSON object of named mailer configurations.');

test('extra mailers json must be an object', function () {
    MailerConfiguration::extraMailers('[{"transport":"emailit"}]');
})->throws(InvalidArgumentException::class, 'MAIL_EXTRA_MAILERS must be a JSON object of named mailer configurations.');

test('mailer name lists trim whitespace and ignore blank entries', function () {
    expect(MailerConfiguration::mailerNames(' emailit, maileroo, , smtp ,, '))
        ->toBe(['emailit', 'maileroo', 'smtp']);
});

test('reserved built in mailer names are not overridden by extra mailers', function () {
    $builtInMailers = [
        'smtp' => [
            'transport' => 'smtp',
        ],
        'roundrobin' => [
            'transport' => 'roundrobin',
            'mailers' => ['smtp', 'log'],
        ],
    ];

    $extraMailers = [
        'smtp' => [
            'transport' => 'emailit',
        ],
        'emailit' => [
            'transport' => 'emailit',
        ],
    ];

    expect(MailerConfiguration::mergeMailers($builtInMailers, $extraMailers))
        ->toBe([
            'smtp' => [
                'transport' => 'smtp',
            ],
            'roundrobin' => [
                'transport' => 'roundrobin',
                'mailers' => ['smtp', 'log'],
            ],
            'emailit' => [
                'transport' => 'emailit',
            ],
        ]);
});
