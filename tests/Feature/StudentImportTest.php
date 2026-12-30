<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentImportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::where('username', 'MIS DARUSSALAM')->firstOrFail())
            ->withSession(['otp_verified' => true]);
    }

    private function upload(array $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1', true);
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        $this->post(route('students.import'), ['file' => new UploadedFile($path, 'siswa.xlsx', null, null, true)])
            ->assertSessionHas('success');
    }

    public function test_columns_are_found_by_heading_below_a_title_and_a_number_column(): void
    {
        $this->upload([
            ['DATA SISWA'],
            [],
            ['No', 'NIS', 'NISN', 'Nama Siswa', 'JK', 'TTL', 'Alamat', 'Orang Tua', 'No HP', 'Kelas'],
            [1, '242501001', '0170000001', 'Siti Nur', 'P', 'Subang, 02-03-2017', 'Ciasem', 'Budi', '0812', '3'],
        ]);

        $student = Student::where('nis', '242501001')->firstOrFail();
        $this->assertSame('Siti Nur', $student->full_name);
        $this->assertSame('0170000001', $student->nisn);
        $this->assertSame('P', $student->gender);
        $this->assertSame('2017-03-02', $student->birth_date->format('Y-m-d'));
        $this->assertSame('Kelas III', $student->activeClassAssignment->classroom->name);
    }

    public function test_an_existing_nis_is_updated_and_empty_cells_keep_their_value(): void
    {
        $before = Student::where('nis', '20260101')->firstOrFail();
        $count = Student::count();

        $this->upload([['NIS', 'NAMA_LENGKAP', 'ALAMAT'], ['20260101', 'Nama Asli', '']]);

        $after = $before->fresh();
        $this->assertSame('Nama Asli', $after->full_name);
        $this->assertSame($before->address, $after->address);
        $this->assertSame($count, Student::count());
    }

    public function test_an_edited_export_can_be_imported_again(): void
    {
        $count = Student::count();
        $path = tempnam(sys_get_temp_dir(), 'exp').'.xlsx';
        file_put_contents($path, $this->get(route('students.export'))->streamedContent());
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path);
        $sheet->getActiveSheet()->setCellValue('D5', 'Nama Diubah');
        $nis = (string) $sheet->getActiveSheet()->getCell('B5')->getValue();
        (new Xlsx($sheet))->save($path);

        $this->post(route('students.import'), ['file' => new UploadedFile($path, 'export.xlsx', null, null, true)]);

        $this->assertSame('Nama Diubah', Student::where('nis', $nis)->value('full_name'));
        $this->assertSame($count, Student::count());
    }
}
