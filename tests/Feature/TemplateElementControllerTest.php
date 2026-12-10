<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TemplateElementControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_front_element_creation_applies_sample_layout_presets(): void
    {
        $user = User::factory()->create();
        $template = $this->createTemplate();
        $endpoint = "/api/templates/{$template->id}/elements";

        $barcodeResponse = $this->actingAs($user)->postJson($endpoint, [
            'side' => 'front',
            'type' => 'barcode',
            'x_mm' => 10,
            'y_mm' => 10,
            'width_mm' => 10,
            'height_mm' => 10,
        ]);

        $barcodeResponse->assertCreated()
            ->assertJsonPath('element.x_mm', '2.00')
            ->assertJsonPath('element.y_mm', '40.00')
            ->assertJsonPath('element.width_mm', '44.00')
            ->assertJsonPath('element.height_mm', '15.00');

        $photoResponse = $this->actingAs($user)->postJson($endpoint, [
            'side' => 'front',
            'type' => 'photo',
        ]);

        $photoResponse->assertCreated()
            ->assertJsonPath('element.x_mm', '63.00')
            ->assertJsonPath('element.y_mm', '3.00')
            ->assertJsonPath('element.width_mm', '24.00')
            ->assertJsonPath('element.height_mm', '30.00');

        $studentIdResponse = $this->actingAs($user)->postJson($endpoint, [
            'side' => 'front',
            'type' => 'student_id',
        ]);

        $studentIdResponse->assertCreated()
            ->assertJsonPath('element.x_mm', '49.00')
            ->assertJsonPath('element.y_mm', '46.50')
            ->assertJsonPath('element.width_mm', '35.00')
            ->assertJsonPath('element.height_mm', '5.00')
            ->assertJsonPath('element.properties.border_width_mm', 0.2)
            ->assertJsonPath('element.properties.border_radius_mm', 1);

        $this->assertDatabaseHas('ecls_template_elements', [
            'id' => $studentIdResponse->json('element.id'),
            'x_mm' => 49,
            'y_mm' => 46.5,
            'width_mm' => 35,
            'height_mm' => 5,
        ]);
    }

    public function test_front_element_layout_can_be_customized_after_creation(): void
    {
        $user = User::factory()->create();
        $template = $this->createTemplate();
        $endpoint = "/api/templates/{$template->id}/elements";

        $createResponse = $this->actingAs($user)->postJson($endpoint, [
            'side' => 'front',
            'type' => 'barcode',
        ]);
        $createResponse->assertCreated();

        $elementId = $createResponse->json('element.id');

        $this->actingAs($user)->putJson("{$endpoint}/{$elementId}", [
            'side' => 'front',
            'type' => 'barcode',
            'name' => 'Custom barcode',
            'field_name' => 'barcode',
            'x_mm' => 7.25,
            'y_mm' => 8.5,
            'width_mm' => 50,
            'height_mm' => 16,
            'visible' => true,
            'properties' => [],
            'z_index' => 1,
        ])->assertOk()
            ->assertJsonPath('element.x_mm', '7.25')
            ->assertJsonPath('element.y_mm', '8.50')
            ->assertJsonPath('element.width_mm', '50.00')
            ->assertJsonPath('element.height_mm', '16.00');

        $this->assertDatabaseHas('ecls_template_elements', [
            'id' => $elementId,
            'x_mm' => 7.25,
            'y_mm' => 8.5,
            'width_mm' => 50,
            'height_mm' => 16,
        ]);
    }

    public function test_back_element_creation_keeps_requested_layout(): void
    {
        $user = User::factory()->create();
        $template = $this->createTemplate();

        $this->actingAs($user)->postJson(
            "/api/templates/{$template->id}/elements",
            [
                'side' => 'back',
                'type' => 'barcode',
                'x_mm' => 10,
                'y_mm' => 12,
                'width_mm' => 30,
                'height_mm' => 8,
            ]
        )->assertCreated()
            ->assertJsonPath('element.x_mm', '10.00')
            ->assertJsonPath('element.y_mm', '12.00')
            ->assertJsonPath('element.width_mm', '30.00')
            ->assertJsonPath('element.height_mm', '8.00');
    }

    private function createTemplate(): Template
    {
        $project = Project::create([
            'name' => 'Layout Test Project',
            'status' => 'draft',
        ]);

        return $project->templates()->create([
            'name' => 'Sample Card',
            'width_mm' => 92,
            'height_mm' => 57,
        ]);
    }
}
