<?php

namespace UrbanoDev\AvisoNoSite\Tests;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Orchestra\Testbench\TestCase as Orchestra;
use UrbanoDev\AvisoNoSite\Acoes\GravarAviso;
use UrbanoDev\AvisoNoSite\AvisoNoSiteServiceProvider;
use UrbanoDev\AvisoNoSite\Models\AvisoNoSite;
use UrbanoDev\AvisoNoSite\Origem;
use UrbanoDev\AvisoNoSite\Tests\Fixtures\KitLiberado;
use UrbanoDev\Midia\Escopo;
use UrbanoDev\Midia\MidiaServiceProvider;

abstract class TestCase extends Orchestra
{
    /** @var list<string> */
    private array $temporarios = [];

    protected function setUp(): void
    {
        parent::setUp();
        Escopo::resolverCom(null);
        Storage::fake('local');
        Storage::fake('public');
        KitLiberado::$clientes = [];
    }

    protected function tearDown(): void
    {
        Escopo::resolverCom(null);
        array_map(fn ($f) => @unlink($f), $this->temporarios);
        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [MidiaServiceProvider::class, AvisoNoSiteServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('midia.escopo.obrigatorio', true);
        $app['config']->set('aviso-no-site.pode_usar_kit', KitLiberado::class);

        // `phpunit -c tests/phpunit.pgsql.xml` roda a mesma suíte num Postgres.
        if (getenv('AVISO_TESTE_PGSQL')) {
            $app['config']->set('database.default', 'pgsql');
            $app['config']->set('database.connections.pgsql', [
                'driver' => 'pgsql',
                'host' => getenv('DB_HOST') ?: '127.0.0.1',
                'port' => getenv('DB_PORT') ?: '5432',
                'database' => getenv('DB_DATABASE') ?: 'aviso',
                'username' => getenv('DB_USERNAME') ?: 'postgres',
                'password' => getenv('DB_PASSWORD') ?: '',
                'charset' => 'utf8',
                'prefix' => '',
                'search_path' => 'public',
                'sslmode' => 'prefer',
            ]);
        }
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../vendor/urbanodev/midia/database/migrations');
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    /** PNG de verdade (o `midia` confere o tipo pelo conteúdo). */
    protected function pngUpload(int $largura = 800, int $altura = 600): UploadedFile
    {
        $caminho = tempnam(sys_get_temp_dir(), 'av').'.png';
        $img = imagecreatetruecolor($largura, $altura);
        imagefill($img, 0, 0, imagecolorallocate($img, 200, 30, 30));
        imagepng($img, $caminho);
        $this->temporarios[] = $caminho;

        return new UploadedFile($caminho, 'natal.png', null, null, true);
    }

    /** @param array<string, mixed> $dados */
    protected function aviso(?string $cliente, array $dados = [], ?UploadedFile $imagem = null, Origem $origem = Origem::Cliente): AvisoNoSite
    {
        return app(GravarAviso::class)(null, $dados + [
            'titulo' => 'Recesso',
            'texto' => 'Fechados de 20/12 a 05/01.',
            'ativo' => true,
            'frequencia' => 'intervalo',
        ], $cliente, $imagem, $origem, 7);
    }
}
