<?php

declare(strict_types=1);

namespace Tests;

use ArrayObject;
use EugeneErg\GoogleInformalIcuI18nTranslator\GoogleInformalTranslator;
use EugeneErg\IcuI18nTranslator\Translator;
use EugeneErg\IcuI18nTranslator\TranslatorInterface;
use EugeneErg\LaravelGoogleInformalIcuI18nTranslate\Providers\ServiceProvider;
use EugeneErg\LaravelIcuI18nTranslate\Providers\ServiceProvider as LaravelIcuServiceProvider;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Response;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\SimpleCache\CacheInterface;

/**
 * @internal
 */
final class ServiceProviderTest extends TestCase
{
    /**
     * @var ArrayObject<int, string>
     */
    private ArrayObject $requests;

    protected function setUp(): void
    {
        parent::setUp();
        $this->requests = new ArrayObject();
    }

    #[Test]
    public function googleIsAddedToTheTranslatorsOfTheTranslator(): void
    {
        /** @var list<TranslatorInterface> $translators */
        $translators = $this->container()->make(TranslatorInterface::class . '[]');

        $this->assertCount(1, $translators);
        $this->assertInstanceOf(GoogleInformalTranslator::class, $translators[0]);
        $this->assertSame($translators[0], $this->container()->make(GoogleInformalTranslator::class));
        $this->container()->make(Translator::class); // the core translator is built with it
    }

    #[Test]
    public function defaultsAreGuzzleAndTheLaravelCache(): void
    {
        $this->assertInstanceOf(GuzzleClient::class, $this->container()->make(ClientInterface::class));
        $this->assertInstanceOf(HttpFactory::class, $this->container()->make(RequestFactoryInterface::class));
        $this->assertInstanceOf(HttpFactory::class, $this->container()->make(StreamFactoryInterface::class));
        $this->assertSame($this->container()->make(Repository::class), $this->container()->make(CacheInterface::class));
    }

    #[Test]
    public function theDefaultEndpoint(): void
    {
        $this->fakeHttp();

        $this->assertTrue($this->google()->canTranslate('ru', 'en'));
        $this->assertStringStartsWith(ServiceProvider::DEFAULT_URL . '/translate_a/l', $this->requests[0] ?? '');
    }

    #[Test]
    public function theEndpointComesFromConfig(): void
    {
        $this->fakeHttp();
        $this->container()->make('config')->set('services.google_informal_translate.url', 'https://proxy.example.com/');

        $this->google()->canTranslate('ru', 'en');

        $this->assertStringStartsWith('https://proxy.example.com/translate_a/l', $this->requests[0] ?? '');
    }

    /**
     * @param mixed $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [LaravelIcuServiceProvider::class, ServiceProvider::class];
    }

    private function container(): Application
    {
        return $this->app ?? self::fail('The application is not booted.');
    }

    private function google(): GoogleInformalTranslator
    {
        return $this->container()->make(GoogleInformalTranslator::class);
    }

    /**
     * An HTTP client of the application's own: the provider uses it instead of Guzzle.
     */
    private function fakeHttp(): void
    {
        $this->container()->instance(ClientInterface::class, new class($this->requests) implements ClientInterface {
            /**
             * @param ArrayObject<int, string> $requests
             */
            public function __construct(private readonly ArrayObject $requests)
            {
            }

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests->append((string) $request->getUri());

                return new Response(200, [], (string) json_encode(['sl' => ['en' => 'English'], 'tl' => ['ru' => 'Russian']]));
            }
        });
    }
}
