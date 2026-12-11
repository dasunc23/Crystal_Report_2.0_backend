<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Template;
use App\Models\TemplateElement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TemplateElementController extends Controller
{
    /**
     * Display all elements belonging to a template.
     */
    public function index(Template $template): JsonResponse
    {
        $elements = $template->elements()
            ->orderBy('z_index')
            ->get();

        return response()->json([
            'elements' => $elements,
        ]);
    }

    /**
     * Create a new element inside a template.
     */
    public function store(Request $request, Template $template): JsonResponse
    {
        // Validate the basic visual properties of the element.
        $sideRule = strtolower((string) $request->input('type')) === 'eclass_logo'
            ? 'in:back'
            : 'in:front,back';

        $validated = $request->validate([
            'side' => ['required', $sideRule],
            'type' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:255'],
            'field_name' => ['nullable', 'string', 'max:255'],

            // Element position in millimetres.
            'x_mm' => ['nullable', 'numeric', 'min:0'],
            'y_mm' => ['nullable', 'numeric', 'min:0'],

            // Element size in millimetres.
            'width_mm' => ['nullable', 'numeric', 'min:0.1'],
            'height_mm' => ['nullable', 'numeric', 'min:0.1'],

            'visible' => ['nullable', 'boolean'],
            'properties' => ['nullable', 'array'],
            'z_index' => ['nullable', 'integer'],
        ]);

        $layout = $this->initialElementLayout(
            $template,
            $validated['side'],
            $validated['type']
        );
        $properties = $validated['properties'] ?? null;

        if (isset($layout['properties'])) {
            $properties = array_merge(
                $layout['properties'],
                $properties ?? []
            );
        }

        $element = $template->elements()->create([
            'side' => $validated['side'],
            'type' => $validated['type'],
            'name' => $validated['name'] ?? null,
            'field_name' => strtolower($validated['type']) === 'eclass_logo'
                ? 'eclass_logo'
                : ($validated['field_name'] ?? null),

            'x_mm' => $layout['x_mm'] ?? $validated['x_mm'] ?? 0,
            'y_mm' => $layout['y_mm'] ?? $validated['y_mm'] ?? 0,

            'width_mm' => $layout['width_mm'] ?? $validated['width_mm'] ?? 10,
            'height_mm' => $layout['height_mm'] ?? $validated['height_mm'] ?? 10,

            'visible' => $validated['visible'] ?? true,
            'properties' => $properties,
            'z_index' => $validated['z_index'] ?? 0,
        ]);

        return response()->json([
            'message' => 'Template element created successfully.',
            'element' => $element,
        ], 201);
    }

    /**
     * Display one specific template element.
     */
    public function show(Template $template, TemplateElement $element): JsonResponse
    {
        // Make sure the element actually belongs to this template.
        $element = $template->elements()->findOrFail($element->id);

        return response()->json([
            'element' => $element,
        ]);
    }

    /**
     * Update an existing template element.
     */
    public function update(
        Request $request,
        Template $template,
        TemplateElement $element
    ): JsonResponse {
        // Make sure the element belongs to this template.
        $element = $template->elements()->findOrFail($element->id);

        $sideRule = strtolower((string) $request->input('type')) === 'eclass_logo'
            ? 'in:back'
            : 'in:front,back';

        $validated = $request->validate([
            'side' => ['required', $sideRule],
            'type' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:255'],
            'field_name' => ['nullable', 'string', 'max:255'],

            'x_mm' => ['required', 'numeric', 'min:0'],
            'y_mm' => ['required', 'numeric', 'min:0'],

            'width_mm' => ['required', 'numeric', 'min:0.1'],
            'height_mm' => ['required', 'numeric', 'min:0.1'],

            'visible' => ['required', 'boolean'],
            'properties' => ['nullable', 'array'],
            'z_index' => ['required', 'integer'],
        ]);

        if (strtolower($validated['type']) === 'eclass_logo') {
            $validated['field_name'] = 'eclass_logo';
        }

        $element->update($validated);

        return response()->json([
            'message' => 'Template element updated successfully.',
            'element' => $element->fresh(),
        ]);
    }

    /**
     * Delete a template element.
     */
    public function destroy(
        Template $template,
        TemplateElement $element
    ): JsonResponse {
        // Make sure the element belongs to this template.
        $element = $template->elements()->findOrFail($element->id);

        $element->delete();

        return response()->json([
            'message' => 'Template element deleted successfully.',
        ]);
    }

    /**
     * @return array{
     *     x_mm: float,
     *     y_mm: float,
     *     width_mm: float,
     *     height_mm: float,
     *     properties?: array<string, mixed>
     * }|null
     */
    private function initialElementLayout(
        Template $template,
        string $side,
        string $type
    ): ?array {
        if (strtolower($type) === 'eclass_logo') {
            if ($side !== 'back') {
                return null;
            }

            return [
                'x_mm' => max(0.0, (float) $template->width_mm - 26.0),
                'y_mm' => max(0.0, (float) $template->height_mm - 15.0),
                'width_mm' => 26.0,
                'height_mm' => 10.0,
            ];
        }

        if ($side !== 'front') {
            return null;
        }

        $templateWidth = (float) $template->width_mm;
        $templateHeight = (float) $template->height_mm;

        return match (strtolower($type)) {
            'barcode' => [
                'x_mm' => 2.0,
                'y_mm' => max(0.0, $templateHeight - 17.0),
                'width_mm' => 44.0,
                'height_mm' => 15.0,
            ],
            'photo', 'profile_photo' => [
                'x_mm' => max(0.0, $templateWidth - 29.0),
                'y_mm' => 3.0,
                'width_mm' => 24.0,
                'height_mm' => 30.0,
            ],
            'student_id', 'student_id_grid' => [
                'x_mm' => 49.0,
                'y_mm' => max(0.0, $templateHeight - 10.5),
                'width_mm' => 35.0,
                'height_mm' => 5.0,
                'properties' => [
                    'border_width_mm' => 0.2,
                    'border_color' => '#4b5563',
                    'border_radius_mm' => 1.0,
                    'box_spacing' => 0.0,
                    'show_background' => true,
                ],
            ],
            default => null,
        };
    }
}
