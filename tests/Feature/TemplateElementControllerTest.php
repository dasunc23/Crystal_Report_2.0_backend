<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\StudentRecord;
use App\Models\Template;
use App\Models\User;
use App\Services\CardRenderingService;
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

    public function test_back_eclass_logo_uses_default_layout_and_renders_from_public_asset(): void
    {
        $user = User::factory()->create();
        $template = $this->createTemplate();

        $response = $this->actingAs($user)->postJson(
            "/api/templates/{$template->id}/elements",
            [
                'side' => 'back',
                'type' => 'eclass_logo',
            ]
        );

        $response->assertCreated()
            ->assertJsonPath('element.field_name', 'eclass_logo')
            ->assertJsonPath('element.x_mm', '66.00')
            ->assertJsonPath('element.y_mm', '42.00')
            ->assertJsonPath('element.width_mm', '26.00')
            ->assertJsonPath('element.height_mm', '10.00');

        $elementId = $response->json('element.id');

        $this->assertDatabaseHas('ecls_template_elements', [
            'id' => $elementId,
            'side' => 'back',
            'field_name' => 'eclass_logo',
            'x_mm' => 66,
            'y_mm' => 42,
            'width_mm' => 26,
            'height_mm' => 10,
        ]);

        $pdf = app(CardRenderingService::class)->render(
            $template->fresh(),
            new StudentRecord,
            'back'
        );

        $this->assertStringContainsString('/Subtype /Image', $pdf);
    }

    public function test_eclass_logo_cannot_be_created_or_moved_to_the_front(): void
    {
        $user = User::factory()->create();
        $template = $this->createTemplate();
        $endpoint = "/api/templates/{$template->id}/elements";

        $this->actingAs($user)->postJson($endpoint, [
            'side' => 'front',
            'type' => 'eclass_logo',
        ])->assertUnprocessable()
            ->assertJsonPath('errors.side.0', 'The selected side is invalid.');

        $createdElement = $this->actingAs($user)->postJson($endpoint, [
            'side' => 'back',
            'type' => 'eclass_logo',
        ])->assertCreated();

        $elementId = $createdElement->json('element.id');

        $this->actingAs($user)->putJson("{$endpoint}/{$elementId}", [
            'side' => 'front',
            'type' => 'eclass_logo',
            'field_name' => 'custom_field',
            'x_mm' => 66,
            'y_mm' => 42,
            'width_mm' => 26,
            'height_mm' => 10,
            'visible' => true,
            'properties' => [],
            'z_index' => 0,
        ])->assertUnprocessable()
            ->assertJsonPath('errors.side.0', 'The selected side is invalid.');

        $this->assertDatabaseHas('ecls_template_elements', [
            'id' => $elementId,
            'side' => 'back',
            'field_name' => 'eclass_logo',
        ]);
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
