<?php

namespace App\Services;

use App\Models\QrCode as QrCodeModel;
use App\Models\Student;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class QrCodeService
{
    /**
     * Generate a cryptographically random opaque token without any student PII.
     */
    public function generateOpaqueToken(): string
    {
        do {
            $token = 'MDS-' . strtoupper(bin2hex(random_bytes(16)));
        } while (QrCodeModel::where('token', $token)->exists());

        return $token;
    }

    /**
     * Ensure student has an active QR code, or regenerate a new one and revoke old ones.
     */
    public function issueForStudent(Student $student, bool $forceRegenerate = false, ?int $actorId = null): QrCodeModel
    {
        return DB::transaction(function () use ($student, $forceRegenerate, $actorId) {
            $existing = QrCodeModel::where('student_id', $student->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($existing && ! $forceRegenerate) {
                return $existing;
            }

            if ($existing) {
                QrCodeModel::where('student_id', $student->id)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'revoked_at' => now(),
                    ]);
            }

            $qr = QrCodeModel::create([
                'student_id' => $student->id,
                'token' => $this->generateOpaqueToken(),
                'is_active' => true,
                'generated_at' => now(),
                'generated_by' => $actorId ?? Auth::id(),
            ]);

            AuditLogService::record(
                $forceRegenerate ? 'qr.regenerated' : 'qr.generated',
                ($forceRegenerate ? 'Regenerasi' : 'Pembuatan') . " QR Code untuk peserta didik {$student->full_name} ({$student->nis})",
                $qr,
                $existing ? ['old_qr_id' => $existing->id] : null,
                ['new_qr_id' => $qr->id]
            );

            return $qr;
        });
    }

    /**
     * Render SVG string (inline safe, crisp at any print size, ideal for Blade & HTML cards).
     */
    public function renderSvg(string $token, int $scale = 6): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'eccLevel' => EccLevel::M,
            'scale' => $scale,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($token);
    }

    /**
     * Render PNG data URI or raw binary (used for PNG download & DomPDF print cards).
     */
    public function renderPngBinary(string $token, int $scale = 10): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::M,
            'scale' => $scale,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($token);
    }

    public function renderPngBase64(string $token, int $scale = 8): string
    {
        return 'data:image/png;base64,' . base64_encode($this->renderPngBinary($token, $scale));
    }
}
