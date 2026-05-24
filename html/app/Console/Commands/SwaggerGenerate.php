<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use OpenApi\Generator;

#[Signature('app:swagger-generate')]
#[Description('Generate Swagger documentation')]
class SwaggerGenerate extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        // $openapi = Generator::scan([app_path(), base_path('routes')]);
        $openapi = (new Generator)->generate([app_path('Http/Controllers')]);
        // $openapi = (new Generator())->generate([app_path(), base_path('routes'), app_path('Swagger')]);

        $jsonPath = public_path('swagger.json');
        file_put_contents($jsonPath, $openapi->toJson());
        $this->info("Swagger documentation generated: {$jsonPath}");

    }
}
