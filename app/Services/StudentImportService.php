<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentClassAssignment;
use DomainException;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Imports students from a spreadsheet. Columns are found by their heading, not their position,
 * and a row whose NIS (or NISN) already exists updates that student.
 */
class StudentImportService
{
    /** Headings are compared uppercased with everything but letters and digits removed. */
    private const HEADINGS = [
        'nis' => ['NIS', 'NOMORINDUK', 'NOINDUK', 'NIPD'],
        'nisn' => ['NISN'],
        'full_name' => ['NAMALENGKAP', 'NAMA', 'NAMASISWA', 'NAMAPESERTADIDIK', 'NAMAMURID'],
        'gender' => ['JKLP', 'JK', 'LP', 'JENISKELAMIN'],
        'birth_place' => ['TEMPATLAHIR'],
        'birth_date' => ['TANGGALLAHIRYYYYMMDD', 'TANGGALLAHIR', 'TGLLAHIR'],
        'birth_place_date' => ['TEMPATTGLLAHIR', 'TEMPATTANGGALLAHIR', 'TTL'],
        'address' => ['ALAMAT'],
        'parent_name' => ['NAMAORANGTUA', 'ORANGTUAWALI', 'ORANGTUA', 'NAMAORANGTUAWALI', 'NAMAWALI'],
        'parent_phone' => ['TELEPONORANGTUA', 'NOTELEPON', 'TELEPON', 'NOHP', 'NOTELP'],
        'classroom' => ['NAMAKELAS', 'KELAS', 'ROMBEL', 'KELASROMBEL'],
        'status' => ['STATUS'],
    ];

    private const MAX_LENGTHS = [
        'nis' => 40, 'nisn' => 40, 'full_name' => 120, 'birth_place' => 80,
        'address' => 500, 'parent_name' => 120, 'parent_phone' => 30,
    ];

    public function __construct(private readonly QrCodeService $qrCodeService)
    {
    }

    /**
     * @return array{created: int, updated: int, skipped: list<string>}
     *
     * @throws DomainException when the file has no NIS and name headings
     */
    public function import(string $path, SchoolYear $year, ?int $userId): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        // Formatted values keep leading zeros; raw values keep real Excel dates unambiguous.
        $formatted = $sheet->toArray(null, true, true, false);
        $raw = $sheet->toArray(null, true, false, false);

        [$headingRow, $columns] = $this->findHeadings($formatted);

        $classrooms = Classroom::where('school_year_id', $year->id)->orderBy('grade_level')->orderBy('name')->get();
        $classroomsByName = $classrooms->keyBy(fn (Classroom $c) => $this->classKey($c->name));

        $result = ['created' => 0, 'updated' => 0, 'skipped' => []];

        DB::transaction(function () use ($formatted, $raw, $headingRow, $columns, $classrooms, $classroomsByName, $year, $userId, &$result) {
            foreach ($formatted as $index => $row) {
                if ($index <= $headingRow) {
                    continue;
                }

                $cells = [];
                foreach ($columns as $field => $column) {
                    $value = trim((string) ($row[$column] ?? ''));
                    $cells[$field] = $value === '-' ? '' : $value;
                }

                if (implode('', $cells) === '') {
                    continue;
                }

                $line = 'Baris '.($index + 1);
                $nis = $cells['nis'];
                $nisn = $cells['nisn'] ?? '';

                if ($nis === '' || $cells['full_name'] === '') {
                    $result['skipped'][] = "{$line}: NIS atau nama kosong";

                    continue;
                }

                $data = $this->attributes($cells, isset($columns['birth_date']) ? ($raw[$index][$columns['birth_date']] ?? null) : null);

                foreach (self::MAX_LENGTHS as $field => $max) {
                    if (mb_strlen((string) ($data[$field] ?? '')) > $max) {
                        $result['skipped'][] = "{$line}: isian terlalu panjang";

                        continue 2;
                    }
                }

                $student = Student::withTrashed()->where('nis', $nis)->first();
                $nisnOwner = $nisn !== '' ? Student::withTrashed()->where('nisn', $nisn)->first() : null;
                $student ??= $nisnOwner;

                if ($student && $nisnOwner && ! $student->is($nisnOwner)) {
                    $result['skipped'][] = "{$line}: NISN {$nisn} sudah dipakai siswa lain";

                    continue;
                }

                $classroom = $classroomsByName->get($this->classKey($cells['classroom'] ?? ''));

                if ($student) {
                    if ($student->trashed()) {
                        $student->restore();
                    }
                    $student->update($data);
                    $result['updated']++;
                } else {
                    $student = Student::create($data + ['gender' => 'L', 'is_active' => true]);
                    $classroom ??= $classrooms->first();
                    $this->qrCodeService->issueForStudent($student, false, $userId);
                    $result['created']++;
                }

                if ($classroom) {
                    StudentClassAssignment::updateOrCreate(
                        ['student_id' => $student->id, 'school_year_id' => $year->id],
                        ['classroom_id' => $classroom->id, 'is_active' => true, 'assigned_at' => now()]
                    );
                }
            }
        });

        return $result;
    }

    /** @return array{0: int, 1: array<string, int>} heading row index and field => column index */
    private function findHeadings(array $rows): array
    {
        foreach (array_slice($rows, 0, 15) as $index => $row) {
            $columns = [];
            foreach ($row as $column => $heading) {
                $heading = preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $heading));
                foreach (self::HEADINGS as $field => $aliases) {
                    if (! isset($columns[$field]) && in_array($heading, $aliases, true)) {
                        $columns[$field] = $column;
                    }
                }
            }

            if (isset($columns['nis'], $columns['full_name'])) {
                return [$index, $columns];
            }
        }

        throw new DomainException('Kolom "NIS" dan "Nama Lengkap" tidak ditemukan. Gunakan template atau hasil Export Excel.');
    }

    /** Only filled cells are returned, so an empty cell never erases stored data. */
    private function attributes(array $cells, mixed $rawBirthDate): array
    {
        $data = [];
        foreach (['nis', 'nisn', 'full_name', 'birth_place', 'address', 'parent_name', 'parent_phone'] as $field) {
            if (($cells[$field] ?? '') !== '') {
                $data[$field] = $cells[$field];
            }
        }

        $birthDate = $this->parseDate($rawBirthDate);

        if (($cells['birth_place_date'] ?? '') !== '') {
            [$place, $date] = array_pad(explode(',', $cells['birth_place_date'], 2), 2, null);
            if (trim($place) !== '') {
                $data['birth_place'] ??= trim($place);
            }
            $birthDate ??= $this->parseDate($date);
        }

        if ($birthDate) {
            $data['birth_date'] = $birthDate;
        }

        $gender = strtoupper(substr($cells['gender'] ?? '', 0, 1));
        if ($gender === 'L' || $gender === 'P') {
            $data['gender'] = $gender;
        }

        $status = strtolower($cells['status'] ?? '');
        if ($status === 'aktif' || $status === 'nonaktif') {
            $data['is_active'] = $status === 'aktif';
        }

        return $data;
    }

    /** Accepts an Excel date number, YYYY-MM-DD, or DD-MM-YYYY with "-" or "/". */
    private function parseDate(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            return Date::excelToDateTimeObject($value)->format('Y-m-d');
        }

        $value = trim((string) $value);

        if (preg_match('#^(\d{4})[-/](\d{1,2})[-/](\d{1,2})$#', $value, $m)) {
            [, $year, $month, $day] = $m;
        } elseif (preg_match('#^(\d{1,2})[-/](\d{1,2})[-/](\d{4})$#', $value, $m)) {
            [, $day, $month, $year] = $m;
        } else {
            return null;
        }

        return checkdate((int) $month, (int) $day, (int) $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : null;
    }

    /** "Kelas III", "III" and "3" all name the same class. */
    private function classKey(string $name): string
    {
        $key = preg_replace('/KELAS|[^A-Z0-9]/', '', strtoupper($name));
        $numbers = ['I' => '1', 'II' => '2', 'III' => '3', 'IV' => '4', 'V' => '5', 'VI' => '6'];

        return preg_replace_callback('/^(VI|IV|V|III|II|I)(?=[A-H]?$)/', fn ($m) => $numbers[$m[1]], $key);
    }
}
