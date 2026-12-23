<?php

namespace App\Support;

/** Turns what a freelancer types (a username or a full address) into the one correct address of their account on another site. */
class LinkedAccount
{
    /** site => [host, folder the username is in, what a username looks like] */
    private const SITES = [
        'github' => ['github.com', '', '/^[a-z\d](?:[a-z\d]|-(?=[a-z\d])){0,38}$/i'],
        'stackoverflow' => ['stackoverflow.com', 'users', '/^\d{1,12}(\/[\w-]{1,60})?$/'],
        'linkedin' => ['linkedin.com', 'in', '/^[\p{L}\p{N}_-]{3,100}$/u'],
        'behance' => ['behance.net', '', '/^[\w-]{2,50}$/'],
        'dribbble' => ['dribbble.com', '', '/^[\w-]{2,50}$/'],
    ];

    /** The address to save, or null when this is not an account on that site. */
    public static function address(string $site, string $value): ?string
    {
        [$host, $folder, $pattern] = self::SITES[$site];
        $name = ltrim(trim($value), '@');

        if (preg_match('#^(?:https?://)?((?:[a-z\d-]+\.)+[a-z]{2,})(/[^?\#]*)?(?:[?\#].*)?$#i', $name, $m)) {
            // An address: the right site (pk.linkedin.com is fine), then the right folder
            if (! preg_match('/(^|\.)'.preg_quote($host, '/').'$/i', $m[1])) {
                return null;
            }
            $path = array_values(array_filter(explode('/', rawurldecode($m[2] ?? '')), 'strlen'));
            if ($folder !== '' && strtolower((string) array_shift($path)) !== $folder) {
                return null;
            }
            $name = implode('/', array_slice($path, 0, $site === 'stackoverflow' ? 2 : 1));
        }

        return preg_match($pattern, $name)
            ? config("marketplace.linked_accounts.{$site}.2").implode('/', array_map(rawurlencode(...), explode('/', $name)))
            : null;
    }

    /** The part of a saved address that tells accounts apart: "ali-khan". */
    public static function name(string $site, string $address): string
    {
        $name = rawurldecode(substr($address, strlen(config("marketplace.linked_accounts.{$site}.2"))));

        return $site === 'stackoverflow' ? (explode('/', $name)[1] ?? $name) : $name;
    }
}
