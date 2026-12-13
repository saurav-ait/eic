<?php

namespace Tests\Feature;

use App\Http\Controllers\LeadController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LeadPaginationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('leads');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('activity_types');

        Schema::create('countries', function ($table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('activity_types', function ($table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('leads', function ($table) {
            $table->id();
            $table->unsignedBigInteger('country_id');
            $table->unsignedBigInteger('activity_type_id');
            $table->string('company_name');
            $table->string('director')->nullable();
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('status')->default('New');
            $table->timestamps();
        });

        DB::table('countries')->insert([
            'name' => 'France',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('activity_types')->insert([
            'name' => 'Consulting',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leads = [];
        for ($i = 1; $i <= 105; $i++) {
            $leads[] = [
                'country_id' => 1,
                'activity_type_id' => 1,
                'company_name' => 'Company '.$i,
                'phone' => '123456789',
                'status' => 'New',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        DB::table('leads')->insert($leads);
    }

    public function test_it_paginates_leads_using_the_supported_page_sizes(): void
    {
        foreach ([10, 50, 100] as $pageSize) {
            $request = Request::create('/leads', 'GET', ['per_page' => $pageSize]);
            $this->app->instance('request', $request);
            $view = app(LeadController::class)->index($request);
            $leads = $view->getData()['leads'];

            $this->assertSame($pageSize, $leads->perPage());
            $this->assertSame($pageSize, $leads->count());
            $this->assertStringContainsString('per_page='.$pageSize, $leads->url(2));
        }
    }

    public function test_it_rejects_unsupported_page_sizes(): void
    {
        $this->expectException(ValidationException::class);

        app(LeadController::class)->index(
            Request::create('/leads', 'GET', ['per_page' => 25])
        );
    }
}
