<?php

declare(strict_types=1);

namespace EugeneErg\LaravelGoogleInformalIcuI18nTranslate\Providers;

use EugeneErg\GoogleInformalIcuI18nTranslator\Client\Client;
use EugeneErg\GoogleInformalIcuI18nTranslator\Client\PsrClient;
use EugeneErg\GoogleInformalIcuI18nTranslator\GoogleInformalTranslator;
use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use EugeneErg\ICUMessageFormatParser\Parser;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider as BaseServiceProvider;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\SimpleCache\CacheInterface;

use function is_string;

/**
 * Adds the free Google Translate provider to the translators of laravel-icu-i18n-translate.
 *
 * HTTP goes through Guzzle and the list of Google languages is cached in the default Laravel
 * cache, unless the application binds its own PSR-18 client, PSR-17 factories or PSR-16 cache.
 * The endpoint is config('services.google_informal_translate.url').
 */
final class ServiceProvider extends BaseServiceProvider
{
    public const DEFAULT_URL = 'https://translate.googleapis.com';

    public function register(): void
    {
        $this->app->bindIf(ClientInterface::class, GuzzleClient::class);
        $this->app->bindIf(RequestFactoryInterface::class, HttpFactory::class);
        $this->app->bindIf(StreamFactoryInterface::class, HttpFactory::class);
        $this->app->bindIf(CacheInterface::class, static fn (Container $app): Repository => $app->make(Repository::class));
        $this->app->singleton(GoogleInformalTranslator::class, static function (Container $app): GoogleInformalTranslator {
            $url = $app->make(Config::class)->get('services.google_informal_translate.url');

            return new GoogleInformalTranslator(
                client: new Client(
                    psrClient: new PsrClient(
                        client: $app->make(ClientInterface::class),
                        requestFactory: $app->make(RequestFactoryInterface::class),
                        streamFactory: $app->make(StreamFactoryInterface::class),
                    ),
                    apiUrl: is_string($url) && $url !== '' ? rtrim($url, '/') : self::DEFAULT_URL,
                ),
                parser: $app->make(Parser::class),
                cache: $app->make(CacheInterface::class),
            );
        });
        $this->app->extend(TranslatorInterface::class . '[]', static function (array $translators, Container $app): array {
            $translators[] = $app->make(GoogleInformalTranslator::class);

            return $translators;
        });
    }
}
