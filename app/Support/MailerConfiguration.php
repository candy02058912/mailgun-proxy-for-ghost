<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;
use JsonException;

final class MailerConfiguration
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function extraMailers(?string $json = null): array
    {
        if (func_num_args() === 0) {
            $json = env('MAIL_EXTRA_MAILERS');
        }

        if (blank($json)) {
            return [];
        }

        try {
            $mailers = json_decode((string) $json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new InvalidArgumentException(
                'MAIL_EXTRA_MAILERS must be valid JSON object of named mailer configurations.',
                previous: $exception,
            );
        }

        if (! is_array($mailers) || array_is_list($mailers)) {
            throw new InvalidArgumentException(
                'MAIL_EXTRA_MAILERS must be a JSON object of named mailer configurations.',
            );
        }

        return $mailers;
    }

    /**
     * @return list<string>
     */
    public static function mailerNames(?string $mailers = null): array
    {
        if (blank($mailers)) {
            return [];
        }

        return array_values(array_filter(
            array_map(
                static fn (string $mailer): string => trim($mailer),
                explode(',', $mailers),
            ),
            static fn (string $mailer): bool => $mailer !== '',
        ));
    }

    /**
     * @param  array<string, array<string, mixed>>  $builtInMailers
     * @return array<string, array<string, mixed>>
     */
    public static function mergeMailers(array $builtInMailers, ?array $extraMailers = null): array
    {
        if (func_num_args() === 1) {
            $extraMailers = self::extraMailers();
        }

        return $builtInMailers + $extraMailers;
    }
}
