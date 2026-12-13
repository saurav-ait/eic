<?php

namespace Tests\Feature;

use App\Imports\LeadsImport;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LeadsImportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('activity_types');
        Schema::dropIfExists('countries');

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
    }

    public function test_it_maps_worksheet_names_to_foreign_keys_and_preserves_status(): void
    {
        $lead = (new LeadsImport)->model([
            'company_name' => 'Acme Ltd',
            'director' => 'Jane Doe',
            'phone' => '+33 1 00 00 00 00',
            'email' => 'jane@example.com',
            'city' => 'Paris',
            'address' => '1 Rue de la Paix',
            'country' => 'France',
            'activity_type' => 'Consulting',
            'status' => 'Email Sent',
        ]);

        $this->assertInstanceOf(Lead::class, $lead);
        $this->assertSame(1, $lead->country_id);
        $this->assertSame(1, $lead->activity_type_id);
        $this->assertSame('Email Sent', $lead->status);
    }

    public function test_it_normalizes_status_variants_from_imported_data(): void
    {
        $lead = (new LeadsImport)->model([
            'company_name' => 'Acme Ltd',
            'director' => 'Jane Doe',
            'phone' => '+33 1 00 00 00 00',
            'email' => 'jane@example.com',
            'city' => 'Paris',
            'address' => '1 Rue de la Paix',
            'country' => 'france',
            'activity_type' => 'consulting',
            'status' => 'email_sent',
        ]);

        $this->assertSame('Email Sent', $lead->status);
        $this->assertSame(1, $lead->country_id);
        $this->assertSame(1, $lead->activity_type_id);
    }

    public function test_it_maps_common_alternate_headings_including_email_address(): void
    {
        $lead = (new LeadsImport)->model([
            'Business Name' => 'Acme Ltd',
            'Director Name' => 'Jane Doe',
            'Phone Number' => '+33 1 00 00 00 00',
            'Email Address' => 'jane@example.com',
            'Town' => 'Paris',
            'Address' => '1 Rue de la Paix',
            'Country Name' => 'France',
            'Activity Type' => 'Consulting',
            'Status' => 'New',
        ]);

        $this->assertSame('Acme Ltd', $lead->company_name);
        $this->assertSame('Jane Doe', $lead->director);
        $this->assertSame('+33 1 00 00 00 00', $lead->phone);
        $this->assertSame('jane@example.com', $lead->email);
        $this->assertSame('Paris', $lead->city);
        $this->assertSame(1, $lead->country_id);
        $this->assertSame(1, $lead->activity_type_id);
    }
}
