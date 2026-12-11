<?php

namespace Tests\Unit;

use App\Models\DataMapping;
use App\Models\StudentRecord;
use App\Models\TemplateElement;
use App\Services\CardRenderingService;
use App\Services\RotatableFpdi;
use Illuminate\Support\Facades\Storage;
use ReflectionMethod;
use Tests\TestCase;

class CardRenderingServiceTest extends TestCase
{
    public function test_unconfigured_barcode_does_not_fall_back_to_student_barcode(): void
    {
        $student = new StudentRecord([
            'barcode' => '00000123',
        ]);
        $element = new TemplateElement([
            'type' => 'barcode',
            'field_name' => null,
        ]);

        self::assertNull($this->resolveValue($student, $element));
    }

    public function test_configured_barcode_field_is_resolved(): void
    {
        $student = new StudentRecord([
            'barcode' => '00000123',
        ]);
        $element = new TemplateElement([
            'type' => 'barcode',
            'field_name' => 'barcode',
        ]);

        self::assertSame('00000123', $this->resolveValue($student, $element));
    }

    public function test_mapping_resolves_an_extra_student_field(): void
    {
        $student = new StudentRecord([
            'data' => ['course' => 'Science'],
        ]);
        $element = new TemplateElement([
            'type' => 'text',
            'field_name' => null,
        ]);
        $element->setRelation('dataMapping', new DataMapping([
            'source_field' => 'course',
        ]));

        self::assertSame('Science', $this->resolveValue($student, $element));
    }

    public function test_static_text_comes_from_element_properties(): void
    {
        $student = new StudentRecord;
        $element = new TemplateElement([
            'type' => 'static_text',
            'properties' => ['text' => 'Issued by ECLS'],
        ]);

        self::assertSame('Issued by ECLS', $this->resolveValue($student, $element));
    }

    public function test_manufacture_date_is_generated_without_student_data(): void
    {
        $student = new StudentRecord;
        $element = new TemplateElement([
            'type' => 'manufacture_date',
            'side' => 'back',
            'field_name' => 'manufacture_date',
        ]);

        self::assertSame(now()->toDateString(), $this->resolveValue($student, $element));
    }

    public function test_eclass_logo_is_drawn_from_the_public_asset_at_its_saved_size(): void
    {
        $element = new TemplateElement([
            'type' => 'eclass_logo',
            'x_mm' => 66,
            'y_mm' => 42,
            'width_mm' => 26,
            'height_mm' => 10,
        ]);
        $pdf = new RotatableFpdi('L', 'mm', [92, 57]);
        $pdf->AddPage('L', [92, 57]);
        $pdf->SetCompression(false);
        $method = new ReflectionMethod(CardRenderingService::class, 'drawEclassLogo');
        $method->setAccessible(true);

        $method->invoke(new CardRenderingService, $pdf, $element);

        $output = $pdf->Output('S');

        self::assertStringContainsString('/Subtype /Image', $output);
        self::assertStringContainsString(
            '73.70 0 0 28.35 187.09 14.17 cm',
            $output
        );
    }

    public function test_barcode_renders_order_number_rotated_along_its_left_side(): void
    {
        Storage::fake('local');

        $student = new StudentRecord([
            'project_id' => 1,
            'barcode' => '00001234',
            'data' => ['order_number' => '123'],
        ]);
        $student->setAttribute('id', 1);

        $element = new TemplateElement([
            'type' => 'barcode',
            'field_name' => 'barcode',
            'x_mm' => 10,
            'y_mm' => 10,
            'width_mm' => 70,
            'height_mm' => 25,
            'properties' => ['show_value' => true],
        ]);

        $pdf = new RotatableFpdi('P', 'mm', [100, 100]);
        $pdf->AddPage('P', [100, 100]);
        $pdf->SetCompression(false);
        $method = new ReflectionMethod(CardRenderingService::class, 'drawBarcode');
        $method->setAccessible(true);
        $method->invoke(new CardRenderingService, $pdf, $student, $element);

        $output = $pdf->Output('S');

        self::assertStringContainsString(
            '0.00000 1.00000 -1.00000 0.00000',
            $output
        );
        self::assertStringContainsString('/BaseFont /OCR-B', $output);
        self::assertStringContainsString('(123) Tj', $output);
        self::assertStringContainsString('(00001234) Tj', $output);
    }

    public function test_student_id_renders_with_a_thin_rounded_outer_border(): void
    {
        $student = new StudentRecord([
            'student_id' => 'M61579720',
        ]);
        $element = new TemplateElement([
            'type' => 'student_id',
            'field_name' => 'student_id',
            'x_mm' => 49,
            'y_mm' => 46.5,
            'width_mm' => 35,
            'height_mm' => 5,
        ]);

        $pdf = new RotatableFpdi('L', 'mm', [92, 57]);
        $pdf->AddPage('L', [92, 57]);
        $pdf->SetCompression(false);
        $method = new ReflectionMethod(CardRenderingService::class, 'drawStudentIdGrid');
        $method->setAccessible(true);
        $method->invoke(new CardRenderingService, $pdf, $student, $element);

        $output = $pdf->Output('S');

        self::assertStringContainsString('0.57 w', $output);
        self::assertStringContainsString(' c', $output);
        self::assertStringContainsString('(M) Tj', $output);
    }

    private function resolveValue(StudentRecord $student, TemplateElement $element): ?string
    {
        $method = new ReflectionMethod(CardRenderingService::class, 'resolveElementValue');
        $method->setAccessible(true);

        return $method->invoke(new CardRenderingService, $student, $element);
    }
}
